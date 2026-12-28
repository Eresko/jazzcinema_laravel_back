<?php

declare(strict_types=1);

namespace App\Services;

use Illuminate\Support\Facades\Http;

class ProCultureClient
{
    public function import(array $items): array
    {
        $url = (string) config('services.pro_culture.url');
        $request = Http::acceptJson();

        $token = config('services.pro_culture.token');
        if (!empty($token)) {
            $request = $request->withToken($token);
        }

        return $request->post($url, ['items' => $items])->json() ?? [];
    }
}
