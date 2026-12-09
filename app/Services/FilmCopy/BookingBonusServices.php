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
class BookingBonusServices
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
        protected FilmCopyRepository          $filmCopyRepository,
        protected ReservationService          $reservationService
    )
    {
    }

    public function paymentRegistrationBonus(ReservationDto $dto, bool $isDev = false)
    {
        $user = \Auth::user();
        $card = $this->cardRepository->getByUserId($user->id);
        $dto->userId = $user->id;
        $dto->externalId = $user->external_id;
        $dto->number = $card->number;
        $dto->name = $user->name;
        /**
         * Делаем обычное бронирование
         */
        $reservationDto = $this->reservationService->reservation($dto);
        if (!$reservationDto) {
            return false;
        }
        /**
         * Делаем платное бронирование
         */
        $performance = $this->scheduleRepository->getByExternalId($reservationDto->performanceId);
        $reservationPaymentDto = $this->bookingReservationService->paidBonus($reservationDto->reservationId, $performance->price * count($reservationDto->seats));


        return $reservationPaymentDto;

      //  $this->transactionRepository->create($acquiringResult);
        return new SalesResponseDto($acquiringResult->status == 'NEW', $acquiringResult->paymentUrl);
    }
}
