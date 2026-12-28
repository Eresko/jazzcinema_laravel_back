<?php

namespace App\Services\FilmCopy;

use App\Dto\User\CardUserTicketSoftDto;
use App\Models\FilmCopy;
use Carbon\Carbon;
use App\Jobs\NotificationSailJob;
use App\Jobs\SendTicketToVtbRegistryJob;
use InvalidArgumentException;
use App\Dto\FilmCopy\ReservationDto;
use App\Dto\FilmCopy\SalesResponseDto;
use App\Dto\Hall\SeatDto;
use Illuminate\Support\Collection;
use App\Repositories\Films\BookingRepository;
use App\Repositories\Users\CardRepository;
use App\Services\Export\BookingReservationService;
use App\Dto\FilmCopy\ResultReservationDto;
use App\Dto\FilmCopy\CheckPayDto;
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
use App\Services\FileStorageService;
use App\Repositories\Users\UserRepository;
class BookingServices
{
    public function __construct(
        protected BookingReservationService $bookingReservationService,
        protected CardRepository            $cardRepository,
        protected PaginatorService          $paginatorService,
        protected BookingRepository         $bookingRepository,
        protected ScheduleRepository        $scheduleRepository,
        protected SaleRepository            $saleRepository,
        protected HallRepository            $hallRepository,
        protected AcquiringService          $acquiringService,
        protected TransactionRepository     $transactionRepository,
        protected UserTicketSoftService     $userTicketSoftService,
        protected NotificationTelegramService $notificationTelegramService,
        protected FilmCopyRepository          $filmCopyRepository,
         protected ReservationService          $reservationService,
         protected FileStorageService $fileStorage,
         protected UserRepository          $userRepository
    ) {
    }


    /**
     * @param ReservationDto $dto
     * @return bool|ResultReservationDto
     */
    public function reservationNotSelect(ReservationDto $dto): bool | ResultReservationDto
    {
        $user = \Auth::user();
        $card = $this->cardRepository->getByUserId($user->id);
        /**
         * Если карты нет то делаем щзапрос в тикетсофт и создаем
         * 
         */
        if (!$card) {
            $cards = $this->userTicketSoftService->getCard($user->external_id);
            foreach ($cards as $card) {
                $this->cardRepository->createOrUpdate($card,$user->id);
            }
            $card = $this->cardRepository->getByUserId($user->id);
        }
        $dto->userId = $user->id;
        $dto->externalId = $user->external_id;
        $dto->number = $card->number;
        $dto->name = $user->name;
        $performance = $this->scheduleRepository->getByExternalId($dto->idPerformance);
        $filmCopy = $this->filmCopyRepository->getByFilmCopyExternalId($performance->external_film_copy_id);
        $result = $this->reservationService->reservation($dto);

        if ($result) {
            $message = "🎟️ СОВЕРШЕНО БРОНИРОВАНИЕ НА САЙТЕ\n\n" .
                "🏢 Зал: " . $performance->hall . "\n" .
                "🎬 Фильм: " . $filmCopy->name . "\n" .
                "🔢 Номер брони: " . $result->reservationNumber . "\n" .
                "👤 Гость: " . $dto->name . "\n" .
                "⏰ Дата и время сеанса: " . Carbon::parse(
                    $performance->start_date . " " . $performance->start_time
                )->format('d.m.Y H:i');
            $this->notificationTelegramService->sendMessage($message);
        }




        return $result;
    }

    public function paidNotReservation(ReservationDto $dto)
    {
        $res = $this->reservationNotSelect($dto);
        return $this->bookingReservationService->confirmReservation($res->reservationId);
    }



    public function getReservationByUser(User $user, int $page, string | null $search)
    {

        $bookings = $this->bookingRepository->getReservationByUserId($user->id, $search);
        $bookings = $bookings->values();
        $bookings = $this->paginatorService->toPagination($bookings, $page);
        $structureIds = $bookings->data->pluck('structure_element_id')->unique();
        $performance = $this->scheduleRepository->getByExternalPerformanceIds($bookings->data->pluck('external_performance_id'));
        $halls = $this->hallRepository->getByStructureElementIds($structureIds);
        $bookings->data = $bookings->data->map(function ($booking) use ($halls, $performance) {
            $searchHall = $halls->pluck('structure_id');
            $keyHall = $searchHall->search((string)$booking->structure_element_id);
            $structure = unserialize($halls[$keyHall]->hall_structure);

            $seatNumber = [];
            foreach (json_decode($booking->seats) as $itemSeat) {
                $key = array_search($itemSeat, array_column($structure, 'name'));
                $seatNumber[] = [
                  'label' => $structure[$key]['label'],
                  'row' => $structure[$key]['row'],
                ];
            }
            $performanceKey = $performance->pluck('external_performance_id')->search($booking->external_performance_id);
            return new ReservationHistoryDto(
                $booking->structure_element_id,
                Carbon::parse($booking->date)->format('d.m.Y H:i'),
                $booking->id,
                $booking->external_performance_id,
                $booking->name,
                $booking->reservation_number,
                $booking->price,
                json_decode($booking->seats),
                $seatNumber,
                Carbon::parse($booking->time)->format('H:i'),
                $halls[$keyHall]->name,
                true,
                Carbon::parse($performance[$performanceKey]->start_date.' '.$performance[$performanceKey]->start_time)->format('d.m.Y H:i'),
                $booking->payment_status,
                $booking->repayment_status,
                $booking->payment_status ? config('services.url_qr').'/'.$booking->reservation_id :null
            );
        });

        $bookings->data = collect(array_values($bookings->data->toArray()));
        return $bookings;
    }

    /**
     * @param int $page
     * @param string|null $search
     * @param string $dateStart
     * @param string $dateEnd
     */
    public function getReservation(int $page, string | null $search, string $dateStart, string $dateEnd)
    {
        $dateStart = Carbon::parse($dateStart);
        $dateEnd = Carbon::parse($dateEnd)->addDay();
        $bookings = $this->bookingRepository->getReservation($search, $dateStart, $dateEnd);
        $bookings = $this->paginatorService->toPagination($bookings, $page);
        $structureIds = $bookings->data->pluck('structure_element_id')->unique();
        $halls = $this->hallRepository->getByStructureElementIds($structureIds);
        $performance = $this->scheduleRepository->getByExternalPerformanceIds($bookings->data->pluck('external_performance_id'));
        $bookings->data = $bookings->data->map(function ($booking) use ($halls, $performance) {
            $searchHall = $halls->pluck('structure_id');
            $keyHall = $searchHall->search((string)$booking->structure_element_id);
            $structure = unserialize($halls[$keyHall]->hall_structure);

            $seatNumber = [];
            foreach (json_decode($booking->seats) as $itemSeat) {
                $key = array_search($itemSeat, array_column($structure, 'name'));
                $seatNumber[] = [
                    'label' => $structure[$key]['label'],
                    'row' => $structure[$key]['row'],
                ];
            }
            $performanceKey = $performance->pluck('external_performance_id')->search($booking->external_performance_id);
            return new ReservationHistoryDto(
                $booking->structure_element_id,
                Carbon::parse($booking->date)->format('d.m.Y H:i'),
                $booking->id,
                $booking->external_performance_id,
                $booking->name,
                $booking->reservation_number,
                $booking->price,
                json_decode($booking->seats),
                $seatNumber,
                Carbon::parse($booking->time)->format('H:i'),
                $halls[$keyHall]->name,
                true,
                Carbon::parse($performance[$performanceKey]->start_date)->format('d.m.Y H:i')
            );
        });


        return $bookings;
    }


    /**
     * @param int $id
     * @return ReservationHistoryDto
     */
    public function getById(int $id): ReservationHistoryDto
    {
        $booking = $this->bookingRepository->getReservationById($id);
        $hall = $this->hallRepository->getByStructureElementIds(collect([$booking->structure_element_id]))->first();
        $performance = $this->scheduleRepository->getByExternalPerformanceIds(collect([$booking->external_performance_id]))->first();
        $structure = unserialize($hall->hall_structure);
        $seatNumber = [];
        foreach (json_decode($booking->seats) as $itemSeat) {
            $key = array_search($itemSeat, array_column($structure, 'name'));
            $seatNumber[] = [
                'label' => $structure[$key]['label'],
                'row' => $structure[$key]['row'],
            ];
        }
        return new ReservationHistoryDto(
            $booking->structure_element_id,
            Carbon::parse($booking->date)->format('d.m.Y H:i'),
            $booking->id,
            $booking->external_performance_id,
            $booking->name,
            $booking->reservation_number,
            $booking->price,
            json_decode($booking->seats),
            $seatNumber,
            Carbon::parse($booking->time)->format('H:i'),
            $hall->name,
            true,
            Carbon::parse($performance->start_date)->format('d.m.Y H:i')
        );
    }


    /**
     * @param ReservationDto $dto
     * @return SalesResponseDto
     */

    public function paymentNotSelect(ReservationDto $dto,bool $isDev = false):SalesResponseDto | bool
    {
        $user = \Auth::user();
        $card = $this->cardRepository->getByUserId($user->id);
        $dto->userId = $user->id;
        $dto->externalId = $user->external_id;
        $dto->number = $card->number;
        $dto->name = $user->name;
        $this->validatePaymentMethod($dto);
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
        $reservationPaymentDto = $this->bookingReservationService->reservationPayed($reservationDto->reservationId,$performance->price * count($reservationDto->seats));
        $receipt = [];
        foreach ($dto->selectIds as $selectId) {
            $receipt['Items'][] = [
                'Name' => 'Кино-билет',
                'Price' => $performance->price * 100,
                'Quantity' => 1,
                'Amount' => $performance->price * 100,
                "Tax" => 'none',
                "PaymentObject" => "another"
            ];
        }
        $receipt['Email'] = $user->email;
        $receipt['Phone'] = $user->phone;
        $receipt['Taxation'] = 'usn_income_outcome';
        $receipt['Recurrent'] = 'Кино-билет';


        $acquiringResult = $this->acquiringService->createPaid(
            $performance->price * count($reservationDto->seats) * 100,
            $reservationDto->reservationId,
            "Продажа билета",
            $reservationDto->performanceId,
            $receipt,
            $isDev,
            $dto->paymentMethod
        );
         $this->transactionRepository->create($acquiringResult);
        NotificationSailJob::dispatch($reservationDto->reservationId,'AUTHORIZED')->delay(now()->addMinutes(3));
        return new SalesResponseDto($acquiringResult->status == 'NEW',$acquiringResult->paymentUrl);
    }


    /**
     * @param ReservationDto $dto
     * @param bool $isDev
     * @return SalesResponseDto|bool
     * @throws \SoapFault
     */
    public function publishedPaymentNotSelect(ReservationDto $dto,bool $isDev = false):SalesResponseDto | bool
    {
        $user = $this->userRepository->getById(config('services.public_pay_user_id'));
        $card = $this->cardRepository->getByUserId($user->id);
        if (!$card) {
            $cards = $this->userTicketSoftService->getCard($user->external_id);
            foreach ($cards as $card) {
                $this->cardRepository->createOrUpdate($card,$user->id);
            }
            $card = $this->cardRepository->getByUserId($user->id);
        }
        $dto->userId = $user->id;
        $dto->externalId = $user->external_id;
        $dto->number = $card->number;
        $dto->name = $user->name;
        $this->validatePaymentMethod($dto);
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
        $reservationPaymentDto = $this->bookingReservationService->reservationPayed($reservationDto->reservationId,$performance->price * count($reservationDto->seats));
        $receipt = [];
        foreach ($dto->selectIds as $selectId) {
            $receipt['Items'][] = [
                'Name' => 'Кино-билет',
                'Price' => $performance->price * 100,
                'Quantity' => 1,
                'Amount' => $performance->price * 100,
                "Tax" => 'none',
                "PaymentObject" => "another"
            ];
        }
        $receipt['Email'] = $dto->email ?? $user->email;
        //$receipt['Phone'] = $user->phone;
        $receipt['Taxation'] = 'usn_income_outcome';
        $receipt['Recurrent'] = 'Кино-билет';


        $acquiringResult = $this->acquiringService->createPaid(
            $performance->price * count($reservationDto->seats) * 100,
            $reservationDto->reservationId,
            "Продажа билета",
            $reservationDto->performanceId,
            $receipt,
            $isDev,
            $dto->paymentMethod
        );
        $this->transactionRepository->create($acquiringResult);
        NotificationSailJob::dispatch($reservationDto->reservationId,'PUBLISHED')->delay(now()->addMinutes(3));
        return new SalesResponseDto($acquiringResult->status == 'NEW',$acquiringResult->paymentUrl);
    }


    public function checkPay($reservationId) {
        $transaction = $this->transactionRepository->getByReservationId($reservationId);
        $checkResult = $this->acquiringService->checkPaid($transaction->payment_id, $transaction->payment_method ?? 'tbank');
        if ($checkResult->status == 'CONFIRMED') {
            $transactionResult = $transaction->update(['status' => 'CONFIRMED']);
            $resSale = $this->completingSale($reservationId);
            if (!$resSale) {
                return false;
            }
            if (gettype($resSale[1]->SellReservationResult->sellseats->sellseat) == 'array') {
                $checkResult->sellSeats = $resSale[1]->SellReservationResult->sellseats->sellseat;
            }
            else {
                $checkResult->sellSeats = [$resSale[1]->SellReservationResult->sellseats->sellseat];
            }

        }
        return $checkResult;
    }

    public function checkPayExtended(int $reservationId,bool $isAuthorized) {
         $transaction = $this->transactionRepository->getByReservationId($reservationId);

        $booking = $this->bookingRepository->getReservationByReservationId($reservationId);
        if (empty($booking)) {
            $booking = $this->saleRepository->getReservationByReservationId($reservationId);
        }

        $seatNumber = $this->getSeats($booking->structure_element_id,json_decode($booking->seats));

        $checkResult = $this->acquiringService->checkPaid($transaction->payment_id, $transaction->payment_method ?? 'tbank');
        if (($checkResult->status == 'CONFIRMED') && ($transaction->status != 'CONFIRMED')) {
            $transaction->update(['status' => 'CONFIRMED']);
            $resSale = $this->completingSale($reservationId);
            if (!$resSale) {
                return false;
            }
            if (gettype($resSale[1]->SellReservationResult->sellseats->sellseat) == 'array') {
                $checkResult->sellSeats = $resSale[1]->SellReservationResult->sellseats->sellseat;
            }
            else {
                $checkResult->sellSeats = [$resSale[1]->SellReservationResult->sellseats->sellseat];
            }
        }

        $qr =  config('services.url_qr').'/'.$reservationId;;
        //NotificationSailJob::dispatch($reservationId,'PUBLISHED')->delay(now()->addSeconds(20));
        //file_put_contents(storage_path().'/A_PAY.log', print_r([$booking->toArray()], true ), FILE_APPEND | LOCK_EX); // вывод информации

        $dto = new CheckPayDto(
            $booking->price *  count(json_decode($booking->seats)),
            $booking->name,
            $booking->name_hall,
            $seatNumber,
            $checkResult->status == 'CONFIRMED',
            $qr
        );
        return $dto;
    }
    
    
    public function checkTicket(int $reservationId,bool $isAuthorized):bool | FilmCopy {

        $booking = $this->bookingRepository->getReservationByReservationId($reservationId);
        if (empty($booking)) {
            $booking = $this->saleRepository->getReservationByReservationId($reservationId);
        }
        if (empty($booking)) {
            return false;
        }

            //$sales = $this->saleRepository->getReservationByReservationId($reservationId);
            $hall = $this->hallRepository->getByStructureElementIds(collect([$booking->structure_element_id]))->first();
            $structure = unserialize($hall->hall_structure);
            $seatNumber = [];
            foreach (json_decode($booking->seats) as $itemSeat) {
                $key = array_search($itemSeat, array_column($structure, 'name'));
                $seatNumber[] = [
                    'label' => $structure[$key]['label'],
                    'row' => $structure[$key]['row'],
                ];
            }
            $booking->seatNumber = $seatNumber;
            $booking->qr = config('services.url_qr').'/'.$reservationId;
            return $booking;

    }
    public function completingSale(int $reservationId): array | bool {
        $booking = $this->bookingRepository->getReservationByReservationId($reservationId);
        if (empty($booking)) {
            $booking = $this->saleRepository->getReservationByReservationId($reservationId);
        }
        if (empty($booking->seats)) {
            return false;
        }
        $seats = json_decode($booking->seats);
        $bookingReservation = $this->bookingReservationService->sellReservation($reservationId, count($seats) * $booking->price);

        if ($bookingReservation->SellReservationResult->reservationid) {
            $transaction = $this->transactionRepository->getByReservationId($reservationId);
            $paymentMethod = $transaction->payment_method ?? 'tbank';
            $dto = $this->toCreateSalesDto($booking, $bookingReservation->SellReservationResult, $paymentMethod);
            $name = $booking->user_id.'-'.rand(1,999).'check-'.rand(1,999);
            $query = [
                'code' => config('services.url_qr').'/'.$reservationId,
                'name' => $name
            ];
//            $resultSvg = Http::post(config('services.url_generate_qr'), $query);
//            $file = $resultSvg->getBody()->getContents();
//            $path =  storage_path() .'/app/public/img/qr/'.$name.'.svg';
//            file_put_contents($path,$file);
            $sale = $this->saleRepository->create($dto,$name.'.svg');
            if ($paymentMethod === 'tbank_pushkin') {
                $schedule = $this->scheduleRepository->getByExternalId($booking->external_performance_id);
                SendTicketToVtbRegistryJob::dispatch($sale, $schedule, $this->extractSellSeats($bookingReservation));
            }
            $this->bookingRepository->deleteById($booking->id);
        }


        return [$booking,$bookingReservation];
    }
    

    public function repay($reservationId) {
        $sales = $this->saleRepository->getSaleByReservationId($reservationId);
        if (!$sales) {
            return false;
        }
        $sales->update(['repayment_status'=> 'ACCEPT']);
        if ($sales->type === 'tbank_pushkin') {
            $schedule = $this->scheduleRepository->getByExternalId($sales->external_performance_id);
            SendTicketToVtbRegistryJob::dispatch($sales, $schedule, [], true);
        }
        return true;
    }
    protected function toCreateSalesDto($booking,$reservation, string $paymentMethod = 'tbank') {
        return new SalesDto(
            $reservation->reservationid,
            $reservation->reservationnumber,
            $booking->user_id,
            Carbon::now()->format('Y-m-d H:i:s'),
            json_decode($booking->seats),
            $booking->external_performance_id,
            $booking->structure_element_id,
            RepaymentStatus::PENDING(),
            PaidStatus::PAID(),
            $paymentMethod
        );
    }

    private function validatePaymentMethod(ReservationDto $dto): void
    {
        if ($dto->paymentMethod !== 'tbank_pushkin') {
            return;
        }

        if (count($dto->selectIds) !== 1) {
            throw new InvalidArgumentException('По Пушкинской карте можно купить только 1 билет за одну операцию');
        }

        $schedule = $this->scheduleRepository->getByExternalId($dto->idPerformance);
        $filmCopy = $schedule
            ? $this->filmCopyRepository->getByFilmCopyExternalId((int) $schedule->external_film_copy_id)
            : null;

        if (!$schedule || !$filmCopy || !$filmCopy->is_pushkin || empty($schedule->pro_culture_event_id)) {
            throw new InvalidArgumentException('Сеанс не доступен для оплаты Пушкинской картой: фильм не отмечен как ПК или отсутствует pro_culture_event_id');
        }
    }

    private function extractSellSeats($bookingReservation): array
    {
        $sellSeats = $bookingReservation->SellReservationResult->sellseats->sellseat ?? [];
        return is_array($sellSeats) ? $sellSeats : [$sellSeats];
    }

    private function getSeats(int $structureElementId,array $seats) {
        $hall = $this->hallRepository->getByStructureElementId($structureElementId);
        $structure = unserialize($hall->hall_structure);
        $seatNumber = [];
        foreach ($seats as $itemSeat) {
            $key = array_search($itemSeat, array_column($structure, 'name'));
            $seatNumber[] = [
                'label' => $structure[$key]['label'],
                'row' => $structure[$key]['row'],
            ];
        }
        return $seatNumber;
    }
}
