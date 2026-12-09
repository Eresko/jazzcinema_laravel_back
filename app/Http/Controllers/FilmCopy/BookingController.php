<?php

namespace App\Http\Controllers\FilmCopy;

use App\Http\Controllers\Controller;
use App\Http\Requests\FilmCopy\ReservationNotSelectRequest;
use App\Http\Requests\FilmCopy\PaymentNotSelectRequest;
use App\Http\Requests\FilmCopy\PublishedPaymentNotSelectRequest;
use App\Services\Export\BookingReservationService;
use Illuminate\Http\Response;
use App\Services\FilmCopy\BookingServices;
use App\Services\FilmCopy\BookingBonusServices;
use Illuminate\Http\Request;
use App\Http\Resources\Booking\CheckPayExtendedResource;
class BookingController extends Controller
{

    public function __construct(
        protected BookingServices $bookingServices,
    ) {

    }
    /**
     * @OA\Get(
     *     path="/api/booking/reservation-not-select",
     *     tags={"Фильмокопии"},
     *     summary="Получение списка баннеров",
     *     @OA\Parameter(
     *       name="page",
     *       in="query",
     *       @OA\Schema(
     *               type="integer"
     *           )
     *      ),
     *     @OA\Response(
     *         response="200",
     *         description="",
     *         @OA\MediaType(
     *              mediaType="application/json"
     *         )
     *     )
     * )
     */
    public function reservationNotSelect(ReservationNotSelectRequest $request)
    {

        return response()->json(
            app(BookingServices::class)->reservationNotSelect($request->toDto()),
            200
        );

    }


    public function paymentRegistration(PaymentNotSelectRequest $request) {
        return response()->json(
            app(BookingServices::class)->paymentNotSelect($request->toDto(),!empty($request->dev) ? true : false),
            200
        );
    }

    public function publishedPaymentRegistration(PublishedPaymentNotSelectRequest $request) {
        return response()->json(
            app(BookingServices::class)->publishedPaymentNotSelect($request->toDto(),!empty($request->dev) ? true : false),
            200
        );
    }


    public function checkTicket($id) {
        $user = \Auth::user();
        return response()->json(
            $this->bookingServices->checkTicket((int) $id,!empty($user)),
            200
        );
    }

    public function repay($id) {
        return response()->json(
            app(BookingServices::class)->repay((int) $id),
            200
        );
    }
    
    public function checkPay($id) {
        return response()->json(
            app(BookingServices::class)->checkPay((int) $id),
            200
        );
    }

    public function checkPayExtended($id) {
        $user = \Auth::user();
        return response()->json(
            app(BookingServices::class)->checkPayExtended((int) $id,!empty($user)),
            200
        );
    }

    public function paymentRegistrationBonus(PaymentNotSelectRequest $request) {
        return response()->json(
            app(BookingBonusServices::class)->paymentRegistrationBonus($request->toDto(),!empty($request->dev) ? true : false),
            200
        );
    }

}
