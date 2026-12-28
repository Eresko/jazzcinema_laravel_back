<?php

namespace App\Console\Commands;

use App\Services\FileStorageService;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Storage;
use Throwable;

class MigrateFilesToS3 extends Command
{
    protected $signature = 'storage:migrate-to-s3
        {--disk=public : Исходный диск}
        {--dry-run : Только показать файлы без записи}
        {--force : Перезаписывать существующие файлы}';

    protected $description = 'Переносит файлы с локального диска в S3 потоками';

    public function handle(FileStorageService $fileStorage): int
    {
        $source = Storage::disk($this->option('disk'));
        $target = Storage::disk('s3');
        $files = array_values(array_filter($source->allFiles(), function ($file) {
            return basename($file) !== '' && strpos(basename($file), '.') !== 0;
        }));
        $stats = ['migrated' => 0, 'skipped' => 0, 'errors' => 0];
        $bar = $this->output->createProgressBar(count($files));
        $bar->start();

        foreach ($files as $file) {
            try {
                $path = $fileStorage->normalizePath($file);
                if (!$this->option('force') && $target->exists($path)) {
                    $stats['skipped']++;
                    $bar->advance();
                    continue;
                }
                if (!$this->option('dry-run')) {
                    $stream = $source->readStream($file);
                    if (!is_resource($stream)) {
                        throw new \RuntimeException('Не удалось открыть поток чтения');
                    }
                    try {
                        $target->writeStream($path, $stream, ['visibility' => 'public']);
                    } finally {
                        fclose($stream);
                    }
                }
                $stats['migrated']++;
            } catch (Throwable $exception) {
                $stats['errors']++;
                $this->newLine();
                $this->error($file.': '.$exception->getMessage());
            }
            $bar->advance();
        }

        $bar->finish();
        $this->newLine(2);
        $this->line('Перенесено: '.$stats['migrated']);
        $this->line('Пропущено: '.$stats['skipped']);
        $this->line('Ошибок: '.$stats['errors']);

        return $stats['errors'] > 0 ? self::FAILURE : self::SUCCESS;
    }
}
