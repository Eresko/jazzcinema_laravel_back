<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Sale extends Model
{
    protected $table = 'sales';

    protected $fillable = [
        'user_id',
        'transaction_id',
        'reservation_id',
        'reservation_number',
        'external_performance_id',
        'structure_element_id',
        'payment_status',
        'repayment_status',
        'date',
        'qr',
        'seats',
        'type',
    ];

    protected $casts = [
        'seats' => 'json'
    ];

    public function user()
    {
        return $this->belongsTo(User::class);
    }
}
