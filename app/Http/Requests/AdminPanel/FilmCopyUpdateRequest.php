<?php

declare(strict_types=1);

namespace App\Http\Requests\AdminPanel;

use App\Http\Requests\BaseRequest;
use App\Dto\FilmCopy\FilmCopyDto;
use Carbon\Carbon;

class FilmCopyUpdateRequest extends BaseRequest
{
    public function rules(): array
    {
        return [
            'start_date' => 'required|string',
            'disabled' => 'required|string',
            'actors' => 'sometimes|string',
            'age' => 'sometimes|string',
            'country' => 'sometimes|string',
            'description' => 'sometimes|string',
            'genre' => 'sometimes|string',
            'memorandum' => 'sometimes|string',
            'rating' => 'sometimes|string',
            'producers' => 'sometimes|string',
            'not_only_jazz' => 'sometimes|boolean',
            'ps' => 'sometimes|boolean',
            'publication' => 'sometimes|boolean',
            'retro' => 'sometimes|boolean',
            'directors' => 'sometimes|string',
            'build_year' => 'sometimes|integer',
            'duration' => 'sometimes|integer',
            'is_filmosofiya' => 'sometimes|boolean',
            'is_pushkin' => 'sometimes|boolean',
            'is_sellable' => 'sometimes|boolean',
        ];
    }

    public function toDto()
    {

        return  new FilmCopyDto(
            Carbon::parse($this->input('start_date'))->format('Y-m-d'),
            Carbon::parse($this->input('disabled'))->format('Y-m-d'),
            $this->input('actors'),
            $this->input('age'),
            $this->input('country'),
            $this->input('description'),
            $this->input('genre'),
            $this->input('memorandum'),
            empty($this->input('rating')) ? "" : $this->input('rating'),
            $this->input('producers'),
            !empty($this->input('not_only_jazz')) && $this->input('not_only_jazz') == 1,
            !empty($this->input('ps')) && (bool)$this->input('ps') == 1,
            !empty($this->input('publication')) && $this->input('publication') == 1,
            !empty($this->input('retro')) && (bool)$this->input('retro') == 1,
            empty($this->input('directors')) ? "" : $this->input('directors'),
            empty($this->input('build_year')) ? null : (int)$this->input('build_year'),
            empty($this->input('duration')) ? 0 : (int)$this->input('duration'),
            !empty($this->input('is_filmosofiya')) && (bool)$this->input('is_filmosofiya') == 1,
            !empty($this->input('is_pushkin')) && (bool)$this->input('is_pushkin') == 1,
            !empty($this->input('is_sellable')) && (bool)$this->input('is_sellable') == 1,
        );



    }
}
