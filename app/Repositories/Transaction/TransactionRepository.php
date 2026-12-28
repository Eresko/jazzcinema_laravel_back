<?php

namespace App\Repositories\Transaction;


use Carbon\Carbon;
use Illuminate\Support\Collection;
use App\Dto\Transaction\TransactionDto;
use App\Models\Transaction;

class TransactionRepository
{



    public function create(TransactionDto $dto):Transaction {
        $data = $dto->toArray();
        $data['payment_method'] = $data['payment_method'] ?? 'tbank';
        return Transaction::create($data);
    }


    public function getByReservationId($reservationId) {
        return Transaction::query()->where('reservation_id', $reservationId)->first();
    }
    
    
}
