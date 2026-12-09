<?php

declare(strict_types=1);

namespace App\Dto\FilmCopy;

class CheckPayDto
{
    public function __construct(
        public float $amount,
        public string $name,
        public string $nameHall,
        public array $seats,
        public string $status = "NOT_PAID",
        public ?string $qr = null,
    ) {

    }
}
