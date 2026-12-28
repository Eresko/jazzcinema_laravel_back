<?php

declare(strict_types=1);

namespace App\Dto\Transaction;

class TransactionCheckDto
{
    public function __construct(
        public string   $status,
        public int|string $paymentId,
        public int|string $reservationId,
        public int $amount,
        public array $sellSeats = [],
    ) {

    }


}