<?php

namespace App\Services\Export;

use Carbon\Carbon;
use App\Repositories\Films\FilmCopyRepository;

class BookingReservationService
{
    public function reserveSeats2(array $query): object
    {
        $client = new \SoapClient(
            config('services.ticket_soft_url')."webpart-all/services/WebPart?WSDL",
            [
                'soap_version' => SOAP_1_2,
                'encoding' => 'UTF-8',
                'trace' => true
            ]
        );
        return $client->ReserveSeats2($query);
    }


    public function paidBonus(int $reservationId, int $sum) {
        $client = new \SoapClient(
            config('services.ticket_soft_url')."webpart-all/services/WebPart?WSDL",
            [
                'soap_version' => SOAP_1_2,
                'encoding' => 'UTF-8',
                'trace' => true
            ]
        );
        /**
         * cinemaId            – Идентификатор кинотеатра или стадиона.
         * reservationId            – Идентификатор брони.
         * sum                    – Сумма оплаты.
         * bonuses            – Сумма оплаты в бонусах.
         * internalId            – Внешний id который может быть использован для
         */
        $query = [
            'cinemaId' => 1, //id
            'reservationId' => $reservationId, // id брони
            'internalId' => $reservationId, // id брони
            'contractId' => 36626724,
            'sum' => $sum, //сумма оплаты
            'bonuses' => $sum, //сумма оплаты бонусами
        ];
        return $client->ReservationPayedWithBonuses($query);

    }

    /**
     * ПОметить бронь как оплаченную
     *
     * @param int $reservationId
     * @param int $sum
     * @return mixed
     * @throws \SoapFault
     */
    public function reservationPayed(int $reservationId, int $sum)
    {
        $client = new \SoapClient(
            config('services.ticket_soft_url')."webpart-all/services/WebPart?WSDL",
            [
                'soap_version' => SOAP_1_2,
                'encoding' => 'UTF-8',
                'trace' => true
            ]
        );
        $query = [
        'cinemaId' => 1, //id
        'reservationId' => $reservationId, // id брони
        'internalId' => $reservationId, // id брони
        'contractId' => 36626724,
        'sum' => $sum, //сумма оплаты
        ];
        return $client->ReservationPayed2($query);
    }

    public function sellReservation(int $reservationId)
    {
        $client = new \SoapClient(
            config('services.ticket_soft_url')."webpart-all/services/WebPart?WSDL",
            [
                'soap_version' => SOAP_1_2,
                'encoding' => 'UTF-8',
                'trace' => true
            ]
        );
        $query = [
            'cinemaId' => 1, //id
            'reservationId' => $reservationId, // id брони
            'extraServiceId' => 1, // id брони
            'internalId' => $reservationId.'3', // id брони
        ];
        return $client->sellReservation($query);
    }
    public function confirmReservation(int $reservationId)
    {
        $client = new \SoapClient(
            config('services.ticket_soft_url')."webpart-all/services/WebPart?WSDL",
            [
                'soap_version' => SOAP_1_2,
                'encoding' => 'UTF-8',
                'trace' => true
            ]
        );
        $query = [
            'cinemaId' => 1, //id
            'reservationId' => $reservationId, // id брони
            'extraServiceId' => $reservationId, // id брони
            'internalId' => $reservationId, // id брони

        ];

        return $client->ConfirmReservation($query);

    }
}
