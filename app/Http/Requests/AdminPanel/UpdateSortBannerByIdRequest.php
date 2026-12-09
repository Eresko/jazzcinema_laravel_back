<?php
declare(strict_types=1);

namespace App\Http\Requests\AdminPanel;

use App\Http\Requests\BaseRequest;
use Carbon\Carbon;
class UpdateSortBannerByIdRequest extends BaseRequest
{
    public function rules(): array
    {
        return [
            'sort' => 'required|integer',

        ];
    }

}