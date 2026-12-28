<?php

declare(strict_types=1);

namespace App\Http\Requests\FilmCopy;

use App\Http\Requests\BaseRequest;
use App\Dto\FilmCopy\ReservationDto;

class PaymentNotSelectRequest extends BaseRequest
{
    public function rules(): array
    {
        return [
            'idPerformance' => 'required|string',
            'zalId' => 'required|integer',
            'selectIds' => 'required|array',
            'paymentMethod' => 'sometimes|in:tbank,tbank_pushkin',
        ];
    }

    public function toDto(): ReservationDto
    {
        return new ReservationDto(
            idPerformance: (int) $this->input('idPerformance'),
            zalId: (int) $this->input('zalId'),
            selectIds: $this->input('selectIds'),
            paymentMethod: (string) $this->input('paymentMethod', 'tbank'),
        );
    }
}
