<?php

namespace App\Repositories\Films;


use Carbon\Carbon;
use App\Models\Booking;
use App\Models\FilmCopy;
use App\Models\Schedule;
use Illuminate\Support\Collection;
use App\Dto\FilmCopy\ResultReservationDto;


class BookingRepository
{

    public function create(ResultReservationDto $dto): Booking
    {
        return Booking::create(
            [
                'user_id' => $dto->userId,
                'reservation_id' => $dto->reservationId,
                'reservation_number' => $dto->reservationNumber,
                'external_performance_id' => $dto->performanceId,
                'structure_element_id' => $dto->structureId,
                'date' => $dto->date,
                'seats' => $dto->seats,
            ],
        );
    }

    public function deleteById(int $id): bool
    {
        return Booking::query()->where('id',$id)->delete();
    }

    /**
     * @param int $userId
     * @param string $search
     * @return mixed
     */
    public function getReservationByUserId(int $userId,string | null $search):Collection {


        if (($search != null) && (strlen($search) > 1)) {
            return FilmCopy::query()
                ->Join('schedules', 'film_copies.external_film_copy_id', '=', 'schedules.external_film_copy_id')
                ->Join('bookings', 'bookings.external_performance_id', '=', 'schedules.external_performance_id')
                ->where('film_copies.name','like','%'.$search.'%')
                ->where('user_id',$userId)
                ->select([
                    'film_copies.name AS name',
                    'bookings.structure_element_id AS structure_element_id',
                    'bookings.date AS date',
                    'bookings.id AS id',
                    'bookings.external_performance_id AS external_performance_id',
                    'bookings.reservation_number AS reservation_number',
                    'schedules.price AS price',
                    'schedules.start_time AS time',
                    'schedules.start_date AS show_date',
                    'bookings.seats AS seats',
                ])->orderBy('bookings.date','DESC')
                ->get();
        }
        $sales = FilmCopy::query()
            ->Join('schedules', 'film_copies.external_film_copy_id', '=', 'schedules.external_film_copy_id')
            ->join('sales', function ($join) use($userId){
                $join->on('sales.external_performance_id', '=', 'schedules.external_performance_id');
                $join->where('sales.user_id',$userId)->whereNotNull('sales.user_id');
            })
            ->select([
                'film_copies.name AS name',
                'sales.structure_element_id AS structure_element_id',
                'sales.date AS date',
                'sales.id AS sales_id',
                'sales.user_id AS user_id',
                'sales.id AS id',
                'sales.external_performance_id AS external_performance_id',
                'sales.reservation_number AS reservation_number',
                'schedules.price AS price',
                'schedules.start_time AS time',
                'sales.reservation_id AS reservation_id',
                'schedules.start_date AS show_date',
                'sales.seats AS seats',
                'sales.qr AS qr',
                'sales.payment_status AS payment_status',
                'sales.repayment_status AS repayment_status',
            ])->orderBy('sales.date','DESC')->get();

        $booking =  FilmCopy::query()
            ->Join('schedules', 'film_copies.external_film_copy_id', '=', 'schedules.external_film_copy_id')
            ->join('bookings', function($join) use($userId){
                $join->on('bookings.external_performance_id', '=', 'schedules.external_performance_id');
                $join->where('bookings.user_id',$userId)->whereNotNull('bookings.user_id');
            })
            ->select([
                'film_copies.name AS name',
                'bookings.structure_element_id AS structure_element_id',
                'bookings.date AS date',
                'bookings.id AS id',
                'bookings.user_id AS user_id',
                'bookings.id AS bpooking_id',
                'bookings.external_performance_id AS external_performance_id',
                'bookings.reservation_number AS reservation_number',
                'schedules.price AS price',
                'schedules.start_time AS time',
                'schedules.start_date AS show_date',
                'bookings.seats AS seats',
            ])->orderBy('bookings.date','DESC')

            ->get();
        return $sales->concat($booking)->sortByDesc('date');

//        return FilmCopy::search($search, static function ($builder) use ($userId) {
//            return $builder;
//            return $builder->Join('schedules', 'schedules.external_performance_id', '=', 'schedules.external_performance_id');
//        })->get();
    }

    /**
     * @param string|null $search
     * @param string $dateStart
     * @param string $dateEnd
     * @return Collection
     */
    public function getReservation(string | null $search,string $dateStart,string $dateEnd):Collection {


        if (($search != null) && (strlen($search) > 1)) {
            return FilmCopy::query()
                ->Join('schedules', 'film_copies.external_film_copy_id', '=', 'schedules.external_film_copy_id')
                ->Join('bookings', 'bookings.external_performance_id', '=', 'schedules.external_performance_id')
                ->where('film_copies.name','like','%'.$search.'%')
                ->where('bookings.date','>=',$dateStart)
                ->where('bookings.date','<=',$dateEnd)
                ->select([
                    'film_copies.name AS name',
                    'bookings.structure_element_id AS structure_element_id',
                    'bookings.date AS date',
                    'bookings.id AS id',
                    'bookings.external_performance_id AS external_performance_id',
                    'bookings.reservation_number AS reservation_number',
                    'schedules.price AS price',
                    'schedules.start_time AS time',
                    'schedules.start_date AS show_date',
                    'bookings.seats AS seats',
                ])->orderBy('bookings.date','DESC')
                ->get();
        }

        return FilmCopy::query()
            ->Join('schedules', 'film_copies.external_film_copy_id', '=', 'schedules.external_film_copy_id')
            ->Join('bookings', 'bookings.external_performance_id', '=', 'schedules.external_performance_id')
            ->where('bookings.date','>=',$dateStart)
            ->where('bookings.date','<=',$dateEnd)
            ->select([
                'film_copies.name AS name',
                'bookings.structure_element_id AS structure_element_id',
                'bookings.date AS date',
                'bookings.id AS id',
                'bookings.external_performance_id AS external_performance_id',
                'bookings.reservation_number AS reservation_number',
                'schedules.price AS price',
                'schedules.start_time AS time',
                'schedules.start_date AS show_date',
                'bookings.seats AS seats',
            ])->orderBy('bookings.date','DESC')
            ->get();
        return FilmCopy::search($search, static function ($builder) use ($userId) {
            return $builder;
            return $builder->Join('schedules', 'schedules.external_performance_id', '=', 'schedules.external_performance_id');
        })->get();
    }

    /**
     * @param int $id
     * @return FilmCopy
     */
    public function getReservationById(int $id):FilmCopy {
        return FilmCopy::query()
            ->Join('schedules', 'film_copies.external_film_copy_id', '=', 'schedules.external_film_copy_id')
            ->Join('bookings', 'bookings.external_performance_id', '=', 'schedules.external_performance_id')
            ->where('bookings.id',$id)
            ->select([
                'film_copies.name AS name',
                'bookings.structure_element_id AS structure_element_id',
                'bookings.date AS date',
                'bookings.id AS id',
                'bookings.external_performance_id AS external_performance_id',
                'bookings.reservation_number AS reservation_number',
                'schedules.price AS price',
                'schedules.start_time AS time',
                'schedules.start_date AS show_date',
                'bookings.seats AS seats',
            ])->orderBy('bookings.date','DESC')
            ->first();
    }

    public function getReservationByReservationId(int $reservationId):FilmCopy | null{
        return FilmCopy::query()
            ->Join('schedules', 'film_copies.external_film_copy_id', '=', 'schedules.external_film_copy_id')
            ->Join('bookings', 'bookings.external_performance_id', '=', 'schedules.external_performance_id')
            ->where('bookings.reservation_id',$reservationId)
            ->Join('halls', 'halls.structure_id', '=', 'bookings.structure_element_id')
            ->select([
                'film_copies.name AS name',
                'bookings.structure_element_id AS structure_element_id',
                'bookings.date AS date',
                'bookings.id AS id',
                'bookings.user_id AS user_id',
                'bookings.external_performance_id AS external_performance_id',
                'bookings.reservation_number AS reservation_number',
                'schedules.price AS price',
                'schedules.start_time AS time',
                'schedules.start_date AS show_date',
                'bookings.seats AS seats',
                'halls.name AS name_hall'
            ])->orderBy('bookings.date','DESC')
            ->first();
    }



}