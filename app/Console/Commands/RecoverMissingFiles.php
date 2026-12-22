<?php

namespace App\Console\Commands;

use App\Models\File;
use App\Services\FileStorageService;
use FilesystemIterator;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Storage;
use RecursiveDirectoryIterator;
use RecursiveIteratorIterator;
use Throwable;

class RecoverMissingFiles extends Command
{
    protected $signature = 'storage:recover-missing {--dry-run : Только отчёт без загрузки и изменений БД}
        {--limit= : Ограничить количество обрабатываемых записей}
        {--offset=0 : Пропустить указанное количество записей}';

    protected $description = 'Восстанавливает отсутствующие файлы в S3 jazz из public, storage/app и bucket poll';

    public function handle(FileStorageService $fileStorage): int
    {
        $jazz = Storage::disk('s3');
        $poll = Storage::disk('s3_poll');
        $local = $this->indexLocalFiles();
        $pollIndex = $this->indexPollFiles($poll);
        $stats = [
            'records' => 0,
            'already_in_jazz' => 0,
            'exact' => 0,
            'by_id' => 0,
            'poll' => 0,
            'uploaded' => 0,
            'updated' => 0,
            'missing' => 0,
            'errors' => 0,
        ];
        $missing = [];
        $query = File::query();
        if ((int) $this->option('offset') > 0) {
            $query->offset((int) $this->option('offset'));
        }
        if ($this->option('limit') !== null) {
            $query->limit((int) $this->option('limit'));
        }
        $records = $query->get();
        $bar = $this->output->createProgressBar($records->count());
        $bar->start();

        foreach ($records as $record) {
            $stats['records']++;
            try {
                $targetPath = $fileStorage->safePath($record->name, $record->type);
                if ($jazz->exists($targetPath)) {
                    $stats['already_in_jazz']++;
                    $bar->advance();
                    continue;
                }

                $category = $this->categoryForPath($targetPath);
                $basename = basename($targetPath);
                $id = $this->idFromBasename($basename);
                $source = $this->findSource($basename, $category, $id, $local, $pollIndex);

                if ($source === null) {
                    $stats['missing']++;
                    $missing[] = sprintf('#%s type=%s path=%s', $record->id, $record->type, $record->name);
                    $bar->advance();
                    continue;
                }

                if ($source['match'] === 'exact') {
                    $stats['exact']++;
                } else {
                    $stats['by_id']++;
                }
                if ($source['disk'] === 'poll') {
                    $stats['poll']++;
                }

                if (!$this->option('dry-run')) {
                    $stream = $this->openSourceStream($source);
                    if (!is_resource($stream)) {
                        throw new \RuntimeException('Не удалось открыть источник файла');
                    }
                    try {
                        if (!$jazz->writeStream($targetPath, $stream, ['visibility' => 'public'])) {
                            throw new \RuntimeException('writeStream вернул false');
                        }
                    } finally {
                        fclose($stream);
                    }
                    if (method_exists($jazz, 'setVisibility')) {
                        $jazz->setVisibility($targetPath, 'public');
                    }
                    $stats['uploaded']++;
                    if ($source['match'] === 'id' && $record->name !== $targetPath) {
                        $record->name = $targetPath;
                        $record->save();
                        $stats['updated']++;
                    }
                }
            } catch (Throwable $exception) {
                $stats['errors']++;
                $this->newLine();
                $this->error(sprintf('#%s %s: %s', $record->id, $record->name, $exception->getMessage()));
            }
            $bar->advance();
        }

        $bar->finish();
        $this->newLine(2);
        $this->line('Записей обработано: '.$stats['records']);
        $this->line('Уже есть в jazz: '.$stats['already_in_jazz']);
        $this->line('Найдено точно по имени: '.$stats['exact']);
        $this->line('Найдено по ID: '.$stats['by_id']);
        $this->line('Источников найдено в poll: '.$stats['poll']);
        $this->line('Залито в jazz: '.$stats['uploaded']);
        $this->line('Записей обновлено: '.$stats['updated']);
        $this->line('Не найдено нигде: '.$stats['missing']);
        $this->line('Ошибок: '.$stats['errors']);
        if ($missing) {
            $this->newLine();
            $this->warn('Список отсутствующих записей:');
            foreach ($missing as $item) {
                $this->line($item);
            }
        }

        return $stats['errors'] > 0 ? self::FAILURE : self::SUCCESS;
    }

    private function indexLocalFiles(): array
    {
        $index = ['exact' => [], 'by_category_id' => []];
        foreach (config('filesystems.recovery_roots', [public_path(), storage_path('app')]) as $root) {
            if (!is_dir($root)) {
                continue;
            }
            $iterator = new RecursiveIteratorIterator(
                new RecursiveDirectoryIterator($root, FilesystemIterator::SKIP_DOTS)
            );
            foreach ($iterator as $file) {
                if (!$file->isFile() || !$file->isReadable() || strpos($file->getFilename(), '.') === 0) {
                    continue;
                }
                $path = $file->getPathname();
                $basename = $file->getFilename();
                $category = $this->categoryForSourcePath($path);
                $id = $this->idFromBasename($basename);
                $index['exact'][$basename][] = ['disk' => 'local', 'path' => $path, 'category' => $category, 'id' => $id];
                if ($category && $id !== null) {
                    $index['by_category_id'][$category][$id][] = end($index['exact'][$basename]);
                }
            }
        }
        return $index;
    }

    private function indexPollFiles($poll): array
    {
        $index = ['exact' => [], 'by_category_id' => []];
        try {
            foreach ($poll->allFiles() as $path) {
                $basename = basename($path);
                if (strpos($basename, '.') === 0) {
                    continue;
                }
                $category = $this->categoryForSourcePath($path);
                $id = $this->idFromBasename($basename);
                $source = ['disk' => 'poll', 'path' => $path, 'category' => $category, 'id' => $id];
                $index['exact'][$basename][] = $source;
                if ($category && $id !== null) {
                    $index['by_category_id'][$category][$id][] = $source;
                }
            }
        } catch (Throwable $exception) {
            $this->warn('Не удалось проиндексировать bucket poll: '.$exception->getMessage());
        }
        return $index;
    }

    private function findSource(string $basename, ?string $category, ?string $id, array $local, array $poll): ?array
    {
        foreach ([$local, $poll] as $index) {
            foreach ($index['exact'][$basename] ?? [] as $source) {
                if (!$category || !$source['category'] || $source['category'] === $category) {
                    $source['match'] = 'exact';
                    return $source;
                }
            }
        }
        if ($category && $id !== null) {
            foreach ([$local, $poll] as $index) {
                foreach ($index['by_category_id'][$category][$id] ?? [] as $source) {
                    $source['match'] = 'id';
                    return $source;
                }
            }
        }
        return null;
    }

    private function openSourceStream(array $source)
    {
        if ($source['disk'] === 'poll') {
            return Storage::disk('s3_poll')->readStream($source['path']);
        }
        return fopen($source['path'], 'rb');
    }

    private function categoryForPath(string $path): ?string
    {
        if (strpos($path, 'uploads/slides/') === 0) return 'slides';
        if (strpos($path, 'uploads/posters/') === 0) return 'posters';
        if (strpos($path, 'uploads/videos/') === 0) return 'videos';
        return null;
    }

    private function categoryForSourcePath(string $path): ?string
    {
        $path = str_replace('\\', '/', $path);
        if (strpos($path, '/img/banner-film-copy/') !== false || strpos($path, '/uploads/posters/') !== false) return 'posters';
        if (strpos($path, '/img/banner/') !== false || strpos($path, '/uploads/slides/') !== false) return 'slides';
        if (strpos($path, '/img/video-film-copy/') !== false || strpos($path, '/uploads/videos/') !== false) return 'videos';
        return null;
    }

    private function idFromBasename(string $basename): ?string
    {
        if (preg_match('/^(\d+)-/', $basename, $matches)) {
            return $matches[1];
        }
        return null;
    }
}
