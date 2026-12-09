<?php

namespace App\Repositories\Transaction;


use Carbon\Carbon;
use Illuminate\Support\Collection;
use App\Dto\Transaction\TransactionDto;
use App\Models\Transaction;

class TransactionRepository
{



    public function create(TransactionDto $dto):Transaction {
        return Transaction::create($dto->toArray());
    }


    public function getByReservationId($reservationId) {
        return Transaction::query()->where('reservation_id', $reservationId)->first();
    }
    
    
}
