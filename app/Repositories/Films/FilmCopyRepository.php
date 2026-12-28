<?php

namespace App\Repositories\Films;

use Carbon\Carbon;
use App\Models\FilmCopy;
use Illuminate\Support\Collection;
use App\Dto\FilmCopy\FilmCopyDto;

class FilmCopyRepository
{
    public function get(string | null $search, string $sort = 'start_date', string  $typeSort = 'asc'): Collection
    {
        if ($search) {
            return FilmCopy::query()->where('name', 'like', '%'.$search.'%')->orderBy($sort, $typeSort)->get();
        }
        return FilmCopy::query()->orderBy($sort, $typeSort)->get();

    }

    public function create(array $item)
    {

        if (empty($item['age']['display'])) {
            $item['age']['display'] = '6+';
        }
        file_put_contents(storage_path().'/A_FILM.log', print_r([$item], true ), FILE_APPEND | LOCK_EX); // вывод информации
        // TicketSoft owns only the fields listed below. Manual Pushkin fields
        // (is_pushkin, pro_culture_id) are intentionally not part of this update.
        $filmCopy = FilmCopy::query()->firstOrNew([
            'external_film_copy_id' => $item['filmcopyId'],
            'ticket_soft_id' => $item['id'],
        ]);
        $filmCopy->fill([
            'name' => $item['name'],
            'duration' => $item['duration'],
            'url' => $item['url'],
            'start_date' => Carbon::parse($item['releasedate'])->format('Y-m-d'),
            'end_date' => Carbon::parse($item['disabled'])->format('Y-m-d'),
            'film_stills' => "",
            'disabled' => Carbon::parse($item['disabled'])->format('Y-m-d'),
            'age' => empty($item['age']['display']) ? [] : $item['age']['display'],
            'full_age' => json_encode($item['age']),
        ]);
        $filmCopy->save();
    }


    public function getById(int $id): FilmCopy
    {
        return FilmCopy::query()->where('id', $id)->first();
    }


    /**
     * @param int $id
     * @param FilmCopyDto $dto
     * @return bool
     */
    public function update(int $id, FilmCopyDto $dto): bool
    {
        $filmCopy = FilmCopy::query()->where('id', $id)->first();
        if (empty($filmCopy)) {
            return false;
        }
        return $filmCopy->update($dto->toArray());
    }

    /**
     * @param Collection $ids
     * @return Collection
     */
    public function getByFilmCopyExternalIds(Collection $ids, string | null $search = null): Collection
    {
        if ($search) {
            return FilmCopy::query()->whereIn('external_film_copy_id', $ids)->where('name', 'like', '%'.$search.'%')->get();
        }
        return FilmCopy::query()->whereIn('external_film_copy_id', $ids)->orderBy('start_date')->get();
    }


    /**
     * @param int $id
     * @return FilmCopy
     */
    public function getByFilmCopyExternalId(int $id): ?FilmCopy
    {
        return FilmCopy::query()->where('external_film_copy_id', $id)->first();
    }
}
