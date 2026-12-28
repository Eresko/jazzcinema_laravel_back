<?php

declare(strict_types=1);

namespace App\Dto\Transaction;

class TransactionDto
{
    public function __construct(
        public string $status,
        public int|string $paymentId,
        public int $reservationId,
        public int $amount,
        public string $paymentUrl,
        public string $paymentMethod = 'tbank'
    ) {
    }

    public function toArray(): array
    {
        return [
            'status' => $this->status,
            'payment_id' => $this->paymentId,
            'reservation_id' => $this->reservationId,
            'amount' => $this->amount,
            'payment_url' => $this->paymentUrl,
            'payment_method' => $this->paymentMethod,
        ];
    }
}
