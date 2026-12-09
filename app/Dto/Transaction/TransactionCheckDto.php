<?php

declare(strict_types=1);

namespace App\Dto\Transaction;

class TransactionCheckDto
{
    public function __construct(
        public string   $status,
        public int   $paymentId,
        public int $reservationId,
        public int $amount,
        public array $sellSeats = [],
    ) {

    }


}