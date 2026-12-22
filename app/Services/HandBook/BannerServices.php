<?php

namespace App\Services\HandBook;


use Carbon\Carbon;

use App\Repositories\HandBook\BannerRepository;
use App\Services\Paginator\PaginatorService;
use Illuminate\Support\Collection;
use App\Services\FileService\ImgService;
use App\Services\FileStorageService;
use Illuminate\Http\UploadedFile;

class BannerServices
{

    public function __construct(
        protected BannerRepository $bannerRepository,
        protected PaginatorService $paginatorService,
        protected ImgService $imgService,
        protected FileStorageService $fileStorage,
    )
    {
    }


    /**
     * @param int $page
     * @return object
     */

    public function list(int $page):object {

        $halls = $this->bannerRepository->getAll();

        return $this->paginatorService->toPagination($halls,$page);
    }


    public function create(string $name,UploadedFile|null $imgFile,$dateStart,$dateStop) {
        $banner = $this->bannerRepository->createBanner($name,Carbon::parse($dateStart)->format('Y-m-d'),Carbon::parse($dateStop)->format('Y-m-d'));

        $this->imgService->create($banner->id,'banner',$imgFile);
        
    }


    public function get(int $id) {
        $banner = $this->bannerRepository->getById($id);
        $banner->img = $this->imgService->get($banner->id,'banner');
        $banner->fileUrl = $this->fileStorage->url($this->fileStorage->safePath($banner->img->name, 'banner'), 's3');
        return $banner;
        
        
    }
    
    public function getBanners() {
         $banners = $this->bannerRepository->getAll()->where('start','<',Carbon::now())->where('end','>',Carbon::now())->sortBy('sort');
         return $banners->map(function ($banner) {
            $img = $this->imgService->get($banner->id,'banner');
            if (empty($img)) {
                $img = null;
            }
            else {
                $img = $this->fileStorage->url($this->fileStorage->safePath($img->name, 'banner'), 's3');
            }
            return ['id' => $banner->id, 'img' => $img];
        })->where("img","!=",NULL);
    }

    /**
     * @param int $id
     * @param string $name
     * @param UploadedFile|null $imgFile
     * @param $dateStart
     * @param $dateStop
     * @return bool
     */
    public function update(int $id,string $name,UploadedFile|null $imgFile,$dateStart,$dateStop):bool {
        $banner = $this->bannerRepository->getById($id);
        $this->bannerRepository->updateById($id,$name,Carbon::parse($dateStart)->format('Y-m-d'),Carbon::parse($dateStop)->format('Y-m-d'));
        if ($imgFile) {
            $banner->img = $this->imgService->update($banner->id,'banner',$imgFile);
        }
        return false;
    }

    public function updateSortBannerById(int $id,int $sort):bool {
        $banner = $this->bannerRepository->getById($id);
        if (empty($banner)) {
            return false;
        }
        return $banner->update(['sort'=> $sort]);
    }

    public function deleteById(int $id):bool {
        $banner = $this->bannerRepository->getById($id);
        if (empty($banner)) {
            return false;
        }
        return $banner->delete();
    }
}