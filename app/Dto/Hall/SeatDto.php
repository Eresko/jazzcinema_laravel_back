<?php

declare(strict_types=1);

namespace App\Dto\Hall;

class SeatDto
{
    public function __construct(
        public string $row,
        public string $seat,
    ) {

    }
}
