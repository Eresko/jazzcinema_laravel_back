<?php

namespace App\Console\Commands;

use App\Models\File;
use App\Services\FileStorageService;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Storage;
use Throwable;

class NormalizeStoragePaths extends Command
{
    protected $signature = 'storage:normalize-paths {--dry-run : Показать найденные локальные файлы без записи в S3 и БД}';

    protected $description = 'Синхронизирует файлы из public_path() с S3 и нормализует пути uploads';

    public function handle(FileStorageService $fileStorage): int
    {
        $s3 = Storage::disk('s3');
        $stats = [
            'records' => 0,
            's3_exists' => 0,
            'local_found' => 0,
            'uploaded' => 0,
            'updated' => 0,
            'missing' => 0,
            'errors' => 0,
        ];
        $records = File::query()->get();
        $bar = $this->output->createProgressBar($records->count());
        $bar->start();

        foreach ($records as $record) {
            try {
                $currentPath = $fileStorage->normalizePath($record->name);
                $targetPath = $fileStorage->safePath($record->name, $record->type);

                if ($s3->exists($targetPath)) {
                    $stats['s3_exists']++;
                    if (!$this->option('dry-run') && $record->name !== $targetPath) {
                        $record->name = $targetPath;
                        $record->save();
                        $stats['updated']++;
                    }
                    $bar->advance();
                    continue;
                }

                if ($currentPath !== $targetPath && $s3->exists($currentPath)) {
                    $stats['s3_exists']++;
                    if (!$this->option('dry-run')) {
                        if (!$s3->copy($currentPath, $targetPath)) {
                            throw new \RuntimeException('Не удалось скопировать старый объект внутри S3');
                        }
                        if (method_exists($s3, 'setVisibility')) {
                            $s3->setVisibility($targetPath, 'public');
                        }
                        $stats['uploaded']++;
                        $record->name = $targetPath;
                        $record->save();
                        $stats['updated']++;
                    }
                    $bar->advance();
                    continue;
                }

                $localPath = $this->findPublicFile($record->name, $record->type, $fileStorage);
                if ($localPath === null) {
                    $stats['missing']++;
                    $bar->advance();
                    continue;
                }

                $stats['local_found']++;
                if (!$this->option('dry-run')) {
                    $stream = fopen($localPath, 'rb');
                    if (!is_resource($stream)) {
                        throw new \RuntimeException('Не удалось открыть локальный файл');
                    }
                    try {
                        if (!$s3->writeStream($targetPath, $stream)) {
                            throw new \RuntimeException('Не удалось записать файл в S3');
                        }
                    } finally {
                        fclose($stream);
                    }
                    if (method_exists($s3, 'setVisibility')) {
                        $s3->setVisibility($targetPath, 'public');
                    }
                    $stats['uploaded']++;
                    if ($record->name !== $targetPath) {
                        $record->name = $targetPath;
                        $record->save();
                        $stats['updated']++;
                    }
                }
            } catch (Throwable $exception) {
                $stats['errors']++;
                $this->newLine();
                $this->error($record->name.': '.$exception->getMessage());
            }
            $bar->advance();
        }

        $bar->finish();
        $this->newLine(2);
        $this->line('Записей обработано: '.$records->count());
        $this->line('Уже есть в S3: '.$stats['s3_exists']);
        $this->line('Найдено локально: '.$stats['local_found']);
        $this->line('Загружено в S3: '.$stats['uploaded']);
        $this->line('Записей обновлено: '.$stats['updated']);
        $this->line('Локальный файл не найден: '.$stats['missing']);
        $this->line('Ошибок: '.$stats['errors']);

        return $stats['errors'] ? self::FAILURE : self::SUCCESS;
    }

    private function findPublicFile(string $name, string $type, FileStorageService $fileStorage): ?string
    {
        $name = $fileStorage->normalizePath($name);
        $basename = basename($name);
        $directories = array_filter([
            'img/banner',
            'img/banner-film-copy',
            'img/video-film-copy',
            $fileStorage->directoryForType($type),
        ]);

        foreach (array_unique($directories) as $directory) {
            $candidate = public_path($directory.'/'.$basename);
            if (is_file($candidate) && is_readable($candidate)) {
                return $candidate;
            }
        }

        return null;
    }
}
