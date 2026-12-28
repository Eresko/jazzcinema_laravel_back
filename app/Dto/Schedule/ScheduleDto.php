<?php

declare(strict_types=1);

namespace App\Dto\Schedule;

class ScheduleDto
{
    public function __construct(
        public int    $performanceId,
        public int    $StructureElementID,
        public int    $price,
        public string $time,
        public string $dateTime,
        public string $zal,
        public $timestamp,
        public bool $isPublicSellable = false,
        public string $name = "",
        public int | null $id = null,
        public bool $isSellable = false,
        public bool $is_pushkin = false,
        public int | null $pro_culture_event_id = null
    ) {

    }
}
