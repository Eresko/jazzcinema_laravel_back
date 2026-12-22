<?php

namespace App\Services\FilmCopy;

use Carbon\Carbon;
use App\Repositories\HandBook\BannerRepository;
use App\Services\Paginator\PaginatorService;
use Illuminate\Support\Collection;
use App\Services\FileService\ImgService;
use App\Services\FileService\VideoService;
use Illuminate\Http\UploadedFile;
use App\Repositories\Films\FilmCopyRepository;
use App\Repositories\Films\ScheduleRepository;
use App\Dto\FilmCopy\FilmCopyDto;
use App\Dto\FilmCopy\FilmCopyOldDto;
use App\Repositories\HandBook\FileRepository;
use App\Services\FileStorageService;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Facades\Log;
class FilmCopyServices
{
    public function __construct(
        protected FilmCopyRepository $filmCopyRepository,
        protected ScheduleRepository $scheduleRepository,
        protected ScheduleServices $scheduleServices,
        protected PaginatorService $paginatorService,
        protected ImgService       $imgService,
        protected VideoService       $videoService,
        protected FileRepository     $fileRepository,
        protected FileStorageService $fileStorage,
    ) {
    }


    /**
     * @param int $page
     * @param string|null $search
     * @param string|null $sort
     * @return object|__anonymous@758
     */

    public function list(int $page, string | null $search, string | null $sort): object
    {
        if (empty($sort)) {

            $sortString = 'start_date';
            $typeSort = "DESC";
        } else {
            $sort = explode("_", $sort);
            $sortString = $sort[0] == 'start' ? 'start_date' : 'end_date';
            $typeSort = $sort[1] == 'up' ? "ASC" : "DESC";
        }
        //file_put_contents(storage_path().'/A_DATE.log', print_r(Carbon::now()->format('Y-m-d'), true ), FILE_APPEND | LOCK_EX); // вывод информации

        $filmCopies = $this->filmCopyRepository->get($search, $sortString, $typeSort)->where('end_date', '>=', Carbon::now()->format('Y-m-d'));
        $filmCopies = $filmCopies->each(function ($filmCopy) {
            $filmCopy->name = str_replace(['Чапаев с нами','/'],'',$filmCopy->name);
            return $filmCopy;
        });
        $pageFilmCopies = $this->paginatorService->toPagination($filmCopies, $page);
        if ($pageFilmCopies->currentPage > $pageFilmCopies->lastPage) {
            $pageFilmCopies =  $this->paginatorService->toPagination($filmCopies, $pageFilmCopies->lastPage);
        }
        return $pageFilmCopies;
    }


    /**
     * @param int $id
     * @return object
     */
    public function get(int $id): object
    {

        $filmCopy = $this->filmCopyRepository->getById($id);
        $filmCopy->ps = !(empty($filmCopy->ps) || $filmCopy->ps == 0);
        $filmCopy->not_only_jazz = !(empty($filmCopy->not_only_jazz) || $filmCopy->not_only_jazz == 0);
        $filmCopy->publication = !(empty($filmCopy->publication) || $filmCopy->publication == 0);
        $filmCopy->retro = !(empty($filmCopy->retro) || $filmCopy->retro == 0);
        $filmCopy->is_filmosofiya = !(empty($filmCopy->is_filmosofiya) || $filmCopy->is_filmosofiya == 0);
        $filmCopy->is_pushkin = !(empty($filmCopy->is_pushkin) || $filmCopy->is_pushkin == 0);
        $filmCopy->is_sellable = !(empty($filmCopy->is_sellable) || $filmCopy->is_sellable == 0);
        $banners = $this->imgService->get($filmCopy->id, 'banner-film-copy');
        $video = $this->videoService->get($filmCopy->id, 'video-film-copy');
        $filmCopy->bannerUrl = empty($banners) ? null : $this->fileStorage->url($this->fileStorage->safePath($banners->name, 'banner-film-copy'), 's3');
        if (empty($video)) {
            $filmCopy->videoUrl = null;
        } else {
            $filmCopy->videoUrl = $this->fileStorage->url($this->fileStorage->safePath($video->name, 'video-film-copy'), 's3');
        }
        return $filmCopy;
    }

    public function update(int $id, FilmCopyDto $dto, UploadedFile|null $bannerFile, UploadedFile|null $videoFile): bool
    {
        $filmCopy = $this->filmCopyRepository->getById($id);
        if ($bannerFile) {
            $filmCopy->banners = $this->imgService->update($filmCopy->id, 'banner-film-copy', $bannerFile);
        }
        if ($videoFile) {
            $this->videoService->update($filmCopy->id, 'video-film-copy', $videoFile);
        }
        Log::info('Обновление фильмокопии:', ['response' => $dto->toArray()]);
        return $this->filmCopyRepository->update($id, $dto);
    }

    public function updateMovie(int $id, string $nameFile)
    {
        $this->videoService->updateNotLoad($id, 'video-film-copy', $nameFile);
    }

    /**
     * @param int $id
     * @return FilmCopyOldDto
     */
    public function getFilmCopyById(int $id): FilmCopyOldDto
    {
        $filmCopy = $this->filmCopyRepository->getById($id);
        $banners = $this->imgService->get($filmCopy->id, 'banner-film-copy');
        $schedules = $this->scheduleRepository->getCurrentByFilmCopyId($filmCopy->external_film_copy_id);
        $schedules = $this->scheduleServices->getScheduleByGroupDateForFilm($schedules, $filmCopy);
        $video = $this->videoService->get($filmCopy->id, 'video-film-copy');
        return new FilmCopyOldDto(
            $filmCopy->id,
            str_replace(['Чапаев с нами','/'],'',$filmCopy->name),
            explode(",", $filmCopy->actors),
            empty($banners) ? "" : $this->fileStorage->url($this->fileStorage->safePath($banners->name, 'banner-film-copy'), 's3'),
            $filmCopy->start_date,
            $filmCopy->end_date,
            explode(",", $filmCopy->genre),
            $filmCopy->duration,
            $filmCopy->external_film_copy_id,
            explode(",", $filmCopy->directors),
            Carbon::parse($filmCopy->start_date)->format('Y'),
            explode(",", $filmCopy->country),
            $filmCopy->description ?? "",
            false,
            array_values($schedules->toArray()),
            "11111",
            empty($video) ? "" : $this->fileStorage->url($this->fileStorage->safePath($video->name, 'video-film-copy'), 's3'),
        );
    }


    public function getFilmCopy(string $type): array
    {
        $filmCopies = $this->$type();

        $allActiveFilms = $this->filmCopyRepository->get(null)->where('end_date', '>', Carbon::now())->where('publication', 1);


        $processedFilms = $allActiveFilms->map(function ($filmCopy) {
            $filmCopy->name = str_replace(['Чапаев с нами', '/'], '', $filmCopy->name);
            $posters = $this->imgService->get($filmCopy->id, 'banner-film-copy');

            $filmCopy->posters = empty($posters)
                ? null
                : $this->fileStorage->url($this->fileStorage->safePath($posters->name, 'banner-film-copy'), 's3');

            return $filmCopy;
        })->where('posters', '!=', null); // Исключаем фильмы без постеров

        // 3. Считаем количество для каждого типа из вашего списка
        $countActiveTypes = [
            'not_only_jazz'  => $processedFilms->where('not_only_jazz', true)->count(),
            'retro'          => $processedFilms->where('retro', true)->count(),
            'ps'             => $processedFilms->where('ps', true)->count(),
            'is_filmosofiya' => $processedFilms->where('is_filmosofiya', true)->count(),
        ];


        $result =  $filmCopies->each(function ($filmCopy) {
            $filmCopy->name = str_replace(['Чапаев с нами','/'],'',$filmCopy->name);
            $posters = $this->imgService->get($filmCopy->id, 'banner-film-copy');
            if (empty($posters)) {
                $filmCopy->posters = null;
            } else {
                $filmCopy->posters = $this->fileStorage->url($this->fileStorage->safePath($posters->name, 'banner-film-copy'), 's3');
            }
            return $filmCopy;
        })->where("posters", "!=", null);

        return ['film_copies' => array_values($result->toArray()), 'count_active_types' => $countActiveTypes];
    }


    /**
     * @return array
     */
    public function listRepositoryFile(): array
    {
        $dirFiles = Storage::disk('s3')->files('uploads/videos');
        $dirFiles = array_map('basename', $dirFiles);
        $files = $this->fileRepository->get()->where('type', 'video-film-copy')->pluck('name')->toArray();
        $response = [];
        foreach ($dirFiles as $dirFile) {
            if (($dirFile != '..') && ($dirFile != '.') && !in_array($dirFile, $files)) {
                $response[] =  $dirFile;
            }
        }
        return $response;
    }

    /**
     * @return Collection
     */
    protected function NotOnlyJazz(): Collection
    {
        return $this->filmCopyRepository->get(null)->where('end_date', '>', Carbon::now())->where('publication', 1)->where('not_only_jazz', true);
    }

    /**
     * @return Collection
     */
    protected function retro(): Collection
    {
        return $this->filmCopyRepository->get(null)->where('end_date', '>', Carbon::now())->where('publication', 1)->where('retro', true);
    }


    /**
     * @return Collection
     */
    protected function ps(): Collection
    {
        return $this->filmCopyRepository->get(null)->where('end_date', '>', Carbon::now())->where('publication', 1)->where('ps', true);
    }
    /**
     * @return Collection
     */
    protected function future(): Collection
    {
        return $this->filmCopyRepository->get(null)->where('start_date', '>', Carbon::now())->where('publication', 1);
    }

    protected function filmsofiya(): Collection
    {
        return $this->filmCopyRepository->get(null)->where('end_date', '>', Carbon::now())->where('publication', 1)->where('is_filmosofiya', true);
    }

    /**
     * @return Collection
     */
    protected function current(): Collection
    {
        return $this->filmCopyRepository->get(null,'start_date','DESC')->where('start_date', '<', Carbon::now())->where('end_date', '>', Carbon::now())->where('publication', 1);

    }

}
