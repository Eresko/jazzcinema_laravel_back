<?php

declare(strict_types=1);

namespace App\Dto\FilmCopy;

class SalesResponseDto
{
    public function __construct(
        public bool   $status,
        public string   $url,
        public ?string   $qr = null,
    ) {

    }
}
