<?php

namespace App\Services\Notification\Builder;

use App\Repositories\Films\FilmCopyRepository;
use App\Repositories\Films\SaleRepository;
use App\Repositories\Films\ScheduleRepository;
use App\Services\Paginator\PaginatorService;
use Carbon\Carbon;
use App\Jobs\NotificationSendJob;
use App\Repositories\Users\UserRepository;
class NotificationBuilder
{
    public function __construct(
        protected SaleRepository            $saleRepository,
        protected ScheduleRepository        $scheduleRepository,
        protected FilmCopyRepository          $filmCopyRepository,
        protected UserRepository          $userRepository,
    )
    {
    }

   
    public function createPublished(int $reservationId): string
    {

        $booking = $this->saleRepository->getSaleByReservationId($reservationId);
        $performance = $this->scheduleRepository->getByExternalId($booking->external_performance_id);
        $filmCopy = $this->filmCopyRepository->getByFilmCopyExternalId($performance->external_film_copy_id);
        
        return  "🎟️ СОВЕРШЕНА ПОКУПКА НА САЙТЕ\n\n" .
            "🏢 Зал: " . $performance->hall . "\n" .
            "🎬 Фильм: " . $filmCopy->name . "\n" .
            "🔢 Номер брони: " . $booking->reservation_number . "\n" .
            "👤 Гость: не авторизован  \n" .
            "⏰ Дата и время сеанса: " . Carbon::parse(
                $performance->start_date . " " . $performance->start_time
            )->format('d.m.Y H:i');

    }

    public function createAuthorized(int $reservationId):string {
        $booking = $this->saleRepository->getSaleByReservationId($reservationId);
        $performance = $this->scheduleRepository->getByExternalId($booking->external_performance_id);
        $filmCopy = $this->filmCopyRepository->getByFilmCopyExternalId($performance->external_film_copy_id);
        $user = $this->userRepository->getById($booking->user_id);
        return  "🎟️ СОВЕРШЕНА ПОКУПКА НА САЙТЕ\n\n" .
            "🏢 Зал: " . $performance->hall . "\n" .
            "🎬 Фильм: " . $filmCopy->name . "\n" .
            "🔢 Номер брони: " . $booking->reservation_number . "\n" .
            "👤 Гость: ". $user->name. "  \n" .
            "⏰ Дата и время сеанса: " . Carbon::parse(
                $performance->start_date . " " . $performance->start_time
            )->format('d.m.Y H:i');
    }
}