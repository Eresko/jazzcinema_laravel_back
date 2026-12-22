<?php

namespace App\Services\FileService;

use Carbon\Carbon;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Collection;
use App\Repositories\HandBook\FileRepository;
use App\Services\FileStorageService;

class VideoService
{
    public function __construct(protected FileRepository $fileRepository, protected FileStorageService $fileStorage)
    {
    }


    /**
     * @param int $id
     * @param string $type
     * @param UploadedFile|null $videoFile
     * @return void
     */
    public function create(int $id, string $type, UploadedFile|null $videoFile): void
    {

        if ($videoFile == null) {
            return;
        }

        $nameFile = $id . '-' .$videoFile->getClientOriginalName();
        $filePath = $this->fileStorage->directoryForType($type).'/'.$nameFile;
        $this->fileStorage->putUploadedFile($filePath, $videoFile, 's3');
        $this->fileRepository->create($filePath, $type, $id);
    }


    /**
     * @param int $id
     * @param string $type
     * @return mixed
     */
    public function get(int $id, string $type)
    {
        return $this->fileRepository->getById($id, $type);
    }


    public function update(int $id, string $type, UploadedFile|null $videoFile): void
    {
        $file = $this->fileRepository->getById($id, $type);
        if (!empty($file)) {
            $filePath = $this->fileStorage->safePath($file->name, $type);
            $this->fileRepository->delete($id, $type);
            $this->fileStorage->delete($filePath, 's3');
        }


        $this->create($id, $type, $videoFile);

    }

    public function updateNotLoad(int $id, string $type, string $nameFile): void
    {
        $file = $this->fileRepository->getById($id, $type);
        if (!empty($file)) {
            $filePath = $this->fileStorage->safePath($file->name, $type);
            $this->fileRepository->delete($id, $type);
            $this->fileStorage->delete($filePath, 's3');
        }

        $this->fileRepository->create($this->fileStorage->directoryForType($type).'/'.$nameFile, $type, $id);

    }


}
