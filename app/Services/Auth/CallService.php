<?php

namespace App\Services\Auth;

use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use Throwable;

class CallService
{
    public function run(string $phone): string|array
    {
        $baseUrl = rtrim((string) config('services.telephone_ip.url'), '/');
        $token = config('services.telephone_ip.token');
        $url = "{$baseUrl}/authcalls/{$token}/get_code/{$phone}/";

        try {
            $response = Http::timeout(10)->get($url);
            $data = $response->json();

            if ($response->successful() && !empty($data['data']['code'])) {
                Log::channel('calls')->info('Auth call code sent', [
                    'phone' => $phone,
                    'status' => $response->status(),
                ]);

                return (string) $data['data']['code'];
            }

            $error = $data['error'] ?? 'Unknown response from telephony service';

            Log::channel('calls')->warning('Auth call failed', [
                'phone' => $phone,
                'status' => $response->status(),
                'error' => $error,
                'raw_body' => $response->body(),
            ]);

            return ['error' => $error];
        } catch (Throwable $e) {
            Log::channel('calls')->error('Auth call request exception', [
                'phone' => $phone,
                'message' => $e->getMessage(),
            ]);

            return ['error' => 'Telephony service unavailable'];
        }
    }
}
