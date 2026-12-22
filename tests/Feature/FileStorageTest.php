<?php

use App\Models\File;
use App\Services\FileStorageService;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\Storage;

class FileStorageTest extends TestCase
{
    public function test_it_stores_new_files_under_uploads_and_generates_a_url(): void
    {
        Storage::fake('s3');
        $service = app(FileStorageService::class);

        $path = $service->put('uploads/slides/file.txt', 'content', 's3');

        $this->assertSame('uploads/slides/file.txt', $path);
        $this->assertStringNotContainsString('banner', $path);
        Storage::disk('s3')->assertExists($path);
        $this->assertStringContainsString('/uploads/slides/file.txt', $service->url($path, 's3'));
    }

    public function test_it_keeps_legacy_paths_readable_and_maps_them_to_safe_paths(): void
    {
        $service = app(FileStorageService::class);

        $this->assertSame('img/banner/file.jpg', $service->normalizePath('/storage/img/banner/file.jpg'));
        $this->assertSame('uploads/slides/file.jpg', $service->safePath('img/banner/file.jpg', 'banner'));
        $this->assertSame('uploads/posters/file.jpg', $service->safePath('file.jpg', 'banner-film-copy'));
        $this->assertSame('uploads/videos/file.mp4', $service->safePath('file.mp4', 'video-film-copy'));
    }

    public function test_migration_command_streams_files_and_ignores_hidden_files(): void
    {
        Storage::fake('public');
        Storage::fake('s3');
        Storage::disk('public')->put('img/a.txt', 'a');
        Storage::disk('public')->put('img/.gitignore', 'ignore');

        $this->artisan('storage:migrate-to-s3 --disk=public')->assertExitCode(0);

        Storage::disk('s3')->assertExists('img/a.txt');
        Storage::disk('s3')->assertMissing('img/.gitignore');
    }

    public function test_normalize_paths_dry_run_finds_file_in_public_path_when_db_has_uploads_path(): void
    {
        config(['database.default' => 'sqlite', 'database.connections.sqlite.database' => ':memory:']);
        DB::purge('sqlite');
        DB::reconnect('sqlite');
        Schema::create('files', function (Blueprint $table) {
            $table->id();
            $table->string('name');
            $table->string('type');
            $table->integer('type_id');
            $table->timestamps();
        });

        $directory = storage_path('framework/testing/recovery/img/banner');
        config(['filesystems.recovery_roots' => [storage_path('framework/testing/recovery')]]);
        if (!is_dir($directory)) {
            mkdir($directory, 0777, true);
        }
        $localPath = $directory.'/dry-run-slide.jpg';
        file_put_contents($localPath, 'slide');
        File::query()->create(['name' => 'uploads/slides/dry-run-slide.jpg', 'type' => 'banner', 'type_id' => 2]);
        Storage::fake('s3');

        try {
            $this->artisan('storage:normalize-paths --dry-run')->assertExitCode(0);
            Storage::disk('s3')->assertMissing('uploads/slides/dry-run-slide.jpg');
            $this->assertSame('uploads/slides/dry-run-slide.jpg', File::query()->first()->name);
        } finally {
            @unlink($localPath);
        }
    }

    public function test_normalize_paths_command_moves_s3_objects_and_updates_database(): void
    {
        config(['database.default' => 'sqlite', 'database.connections.sqlite.database' => ':memory:']);
        DB::purge('sqlite');
        DB::reconnect('sqlite');
        Schema::create('files', function (Blueprint $table) {
            $table->id();
            $table->string('name');
            $table->string('type');
            $table->integer('type_id');
            $table->timestamps();
        });

        Storage::fake('s3');
        Storage::disk('s3')->put('img/banner/slide.jpg', 'slide');
        File::query()->create(['name' => 'img/banner/slide.jpg', 'type' => 'banner', 'type_id' => 1]);

        $this->artisan('storage:normalize-paths')->assertExitCode(0);

        Storage::disk('s3')->assertExists('uploads/slides/slide.jpg');
        $this->assertSame('uploads/slides/slide.jpg', File::query()->first()->name);
    }

    public function test_recover_missing_finds_local_file_by_exact_name_and_uploads_to_jazz(): void
    {
        config(['database.default' => 'sqlite', 'database.connections.sqlite.database' => ':memory:']);
        DB::purge('sqlite');
        DB::reconnect('sqlite');
        Schema::create('files', function (Blueprint $table) {
            $table->id();
            $table->string('name');
            $table->string('type');
            $table->integer('type_id');
            $table->timestamps();
        });

        Storage::fake('s3');
        Storage::fake('s3_poll');
        $directory = storage_path('framework/testing/recovery/img/banner-film-copy');
        config(['filesystems.recovery_roots' => [storage_path('framework/testing/recovery')]]);
        if (!is_dir($directory)) mkdir($directory, 0777, true);
        $localPath = $directory.'/595-819.jpg';
        file_put_contents($localPath, 'poster');
        File::query()->create(['name' => 'uploads/posters/595-819.jpg', 'type' => 'banner-film-copy', 'type_id' => 595]);

        try {
            $this->artisan('storage:recover-missing')->assertExitCode(0);
            Storage::disk('s3')->assertExists('uploads/posters/595-819.jpg');
        } finally {
            @unlink($localPath);
        }
    }

    public function test_recover_missing_dry_run_finds_local_file_without_uploading(): void
    {
        config(['database.default' => 'sqlite', 'database.connections.sqlite.database' => ':memory:']);
        DB::purge('sqlite');
        DB::reconnect('sqlite');
        Schema::create('files', function (Blueprint $table) {
            $table->id();
            $table->string('name');
            $table->string('type');
            $table->integer('type_id');
            $table->timestamps();
        });

        Storage::fake('s3');
        Storage::fake('s3_poll');
        $directory = storage_path('framework/testing/recovery/img/banner');
        config(['filesystems.recovery_roots' => [storage_path('framework/testing/recovery')]]);
        if (!is_dir($directory)) mkdir($directory, 0777, true);
        $localPath = $directory.'/169-381.jpg';
        file_put_contents($localPath, 'slide');
        File::query()->create(['name' => 'uploads/slides/169-381.jpg', 'type' => 'banner', 'type_id' => 169]);

        try {
            $this->artisan('storage:recover-missing --dry-run')->assertExitCode(0);
            Storage::disk('s3')->assertMissing('uploads/slides/169-381.jpg');
        } finally {
            @unlink($localPath);
        }
    }

}
