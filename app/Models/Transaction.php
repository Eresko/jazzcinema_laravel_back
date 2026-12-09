<?php

namespace App\Models;


use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Notifications\Notifiable;
use Laravel\Sanctum\HasApiTokens;
use Illuminate\Database\Eloquent\Model;
/**
 * Модель "Карта"
 *
 * @property int         $reservation_id              Идентификатор бронирования
 * @property int         $payment_id                  Идентификатор опаты в тинькоф
 * @property string      $status                      Статус продажи
 * @property int         $amount                      Сумма продажи
 * @property string      $payment_url                 Url для редиректа
 * @property Carbon|null $created_at                  Дата создания
 * @property Carbon|null $updated_at                  Дата обновления
 */
class Transaction extends Model
{
    use HasApiTokens, HasFactory, Notifiable;

    protected $table = 'transactions';
    /**
     * The attributes that are mass assignable.
     *
     * @var array<int, string>
     */
    protected $fillable = [
        'payment_id',
        'reservation_id',
        'amount',
        'status',
        'payment_url'
    ];

}
