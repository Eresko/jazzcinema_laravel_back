<?php

namespace App\Services\FileService;


use Carbon\Carbon;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Collection;
use App\Repositories\HandBook\FileRepository;
use App\Services\FileStorageService;
class ImgService
{

    public function __construct(protected FileRepository $fileRepository, protected FileStorageService $fileStorage)
    {
    }


    public function create(int $id,string $type, UploadedFile|null $imgFile): void
    {

        if ($imgFile == null) {


            return;
        }
        $nameFile = $id . '-' . rand(0, 9) . rand(0, 9) . rand(0, 9) . '.jpg';
        $filePath = $this->fileStorage->directoryForType($type).'/'.$nameFile;
        $imgFile = (string) \Image::make($imgFile)->encode('jpg', 75);
        //$imgFile = (string) \Image::make($imgFile);//->encode('jpg', 75);
        $this->fileStorage->put($filePath, $imgFile, 's3');
        $this->fileRepository->create($filePath, $type, $id);
    }


    /**
     * @param int $id
     * @param string $type
     * @return mixed
     */
    public function get(int $id,string $type) {
        return $this->fileRepository->getById($id,$type);
    }


    public function update(int $id,string $type, UploadedFile|null $imgFile):void {
        $file = $this->fileRepository->getById($id,$type);
        if (!empty($file)) {
            $filePath = $this->fileStorage->safePath($file->name, $type);
            $this->fileRepository->delete($id,$type);
            $this->fileStorage->delete($filePath, 's3');
        }


        $this->create($id,$type, $imgFile);

    }


}