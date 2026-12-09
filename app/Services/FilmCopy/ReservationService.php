<?php

namespace App\Services\FilmCopy;

use App\Dto\User\CardUserTicketSoftDto;
use App\Models\FilmCopy;
use Carbon\Carbon;
use App\Dto\FilmCopy\ReservationDto;
use App\Dto\FilmCopy\SalesResponseDto;
use Illuminate\Support\Collection;
use App\Repositories\Films\BookingRepository;
use App\Repositories\Users\CardRepository;
use App\Services\Export\BookingReservationService;
use App\Dto\FilmCopy\ResultReservationDto;
use App\Repositories\Films\SaleRepository;
use App\Services\Paginator\PaginatorService;
use App\Repositories\Halls\HallRepository;
use App\Dto\User\ReservationHistoryDto;
use App\Models\User;
use App\Repositories\Films\ScheduleRepository;
use App\Repositories\Films\FilmCopyRepository;
use App\Enums\Booking\RepaymentStatus;
use App\Repositories\Transaction\TransactionRepository;
use  App\Services\Export\UserTicketSoftService;
use App\Enums\Booking\PaidStatus;
use App\Dto\FilmCopy\SalesDto;
use App\Services\Notification\NotificationTelegramService;
use Illuminate\Support\Facades\Http;
use App\Services\Acquiring\AcquiringService;
class ReservationService
{
    public function __construct(
        protected BookingReservationService   $bookingReservationService,
        protected CardRepository              $cardRepository,
        protected PaginatorService            $paginatorService,
        protected BookingRepository           $bookingRepository,
        protected ScheduleRepository          $scheduleRepository,
        protected SaleRepository              $saleRepository,
        protected HallRepository              $hallRepository,
        protected AcquiringService            $acquiringService,
        protected TransactionRepository       $transactionRepository,
        protected UserTicketSoftService       $userTicketSoftService,
        protected NotificationTelegramService $notificationTelegramService,
        protected FilmCopyRepository          $filmCopyRepository
    )
    {
    }

    public function reservation(ReservationDto $dto): bool|ResultReservationDto
    {

        $timeReservation = \date('Y-m-d H:i:00');
        $query = [
            'cinemaId' => 1, //id
            'cardNumber' => $dto->number, // номер карты
            'seanceId' => $dto->idPerformance, //id сеанса
            'containerId' => $dto->zalId, //id зала
            'seats' => implode(',', $dto->selectIds), // список Id
            'customerId' => $dto->externalId,//id клюента,
            'client' => $dto->name . ' бронь ' . $timeReservation,
            'internalId' => $this->generateSession()
        ];
        $result = $this->bookingReservationService->reserveSeats2($query);
        if (empty($result->ReserveSeats2Result->reservationnumber)) {
            return false;
        }
        $reservationDto = $this->toDtoReservation($result, $dto);
        $this->bookingRepository->create($reservationDto);
        return $reservationDto;

    }

    /**
     * @return int
     */
    protected function generateSession(): int
    {
        return rand(0, 9).rand(0, 9).rand(0, 9).rand(0, 9).rand(0, 9).rand(0, 9).rand(0, 9).rand(0, 9).rand(0, 9).rand(0, 9).rand(0, 9).rand(0, 9);
    }

    /**
     * @param $result
     * @param ReservationDto $dto
     * @return ResultReservationDto
     */
    protected function toDtoReservation($result, ReservationDto $dto): ResultReservationDto
    {
        return new ResultReservationDto(
            $result->ReserveSeats2Result->reservationid,
            $result->ReserveSeats2Result->reservationnumber,
            $dto->userId,
            Carbon::now()->format('Y-m-d H:i:s'),
            $dto->selectIds,
            $dto->idPerformance,
            $dto->zalId
        );
    }
}
