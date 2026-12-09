<?php
declare(strict_types=1);

namespace App\Http\Requests\FilmCopy;

use App\Http\Requests\BaseRequest;
use App\Dto\FilmCopy\ReservationDto;

class PublishedPaymentNotSelectRequest extends BaseRequest
{
    public function rules(): array
    {
        return [
            'idPerformance' => 'required|string',
            'zalId' => 'required|integer',
            'selectIds' => 'required',
            'email' => 'required|email|max:255',
        ];
    }


    public function toDto() {
        return new ReservationDto(
            idPerformance: (int)$this->input('idPerformance'),
            zalId: $this->input('zalId'),
            selectIds: $this->input('selectIds'),
            email: $this->input('email'),
        );
    }


}