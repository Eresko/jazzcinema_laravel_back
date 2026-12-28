<?php

declare(strict_types=1);

namespace App\Dto\FilmCopy;

class FilmCopyByScheduleDto
{
    public function __construct(
        public string $name_film,
        public int    $filmCopyId,
        public int    $id,
        public string $genre,
        public $schedule_time,
        public ?string $start_date = null,
        public bool $is_pushkin = false,
        public int | null $pro_culture_id = null
    ) {

    }
}
