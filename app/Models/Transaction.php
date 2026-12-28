<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Notifications\Notifiable;
use Laravel\Sanctum\HasApiTokens;
use Illuminate\Database\Eloquent\Model;

class Transaction extends Model
{
    use HasApiTokens, HasFactory, Notifiable;

    protected $table = 'transactions';

    protected $fillable = [
        'payment_id',
        'reservation_id',
        'amount',
        'status',
        'payment_url',
        'payment_method',
    ];
}
