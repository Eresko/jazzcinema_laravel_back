<?php

declare(strict_types=1);

namespace App\Services\Pushkin;

use App\Models\Sale;
use App\Models\Schedule;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;

class VtbRegistryService
{
    public function registerSale(Sale $sale, Schedule $schedule, array $sellSeats): void
    {
        $price = (int) $schedule->price;
        $this->send($sale, [
            'event_id' => $schedule->pro_culture_event_id,
            'ticket_number' => $sale->reservation_number,
            'barcode' => $this->resolveBarcode($sale, $sellSeats),
            'price' => $price,
            'price_kopecks' => $price * 100,
            'status' => 'sold',
        ]);
    }

    public function registerRefund(Sale $sale, Schedule $schedule): void
    {
        $price = (int) $schedule->price;
        $this->send($sale, [
            'event_id' => $schedule->pro_culture_event_id,
            'ticket_number' => $sale->reservation_number,
            'barcode' => $sale->qr ?: (string) $sale->reservation_id,
            'price' => $price,
            'price_kopecks' => $price * 100,
            'status' => 'refunded',
        ]);
    }

    private function resolveBarcode(Sale $sale, array $sellSeats): string
    {
        $firstSeat = $sellSeats[0] ?? null;
        $keys = ['barcode', 'barCode', 'ticket_number', 'ticketNumber', 'number', 'id'];

        if (is_array($firstSeat)) {
            foreach ($keys as $key) {
                if (!empty($firstSeat[$key])) {
                    return (string) $firstSeat[$key];
                }
            }
        }

        if (is_object($firstSeat)) {
            foreach ($keys as $key) {
                if (!empty($firstSeat->{$key})) {
                    return (string) $firstSeat->{$key};
                }
            }
        }

        return $sale->qr ?: (string) $sale->reservation_number;
    }

    private function send(Sale $sale, array $payload): void
    {
        $url = trim((string) config('services.vtb_registry.url'));
        $token = trim((string) config('services.vtb_registry.token'));

        if ($url === '' || $token === '') {
            $message = 'Не задан VTB_REGISTRY_URL или VTB_REGISTRY_TOKEN в .env';
            $sale->update(['vtb_registry_status' => 'PENDING', 'vtb_registry_error' => $message]);
            Log::warning('VTB ticket registry is not configured', ['sale_id' => $sale->id, 'payload' => $payload]);
            return;
        }

        try {
            Http::acceptJson()->withToken($token)->post($url, $payload)->throw();
            $sale->update(['vtb_registry_status' => 'SENT', 'vtb_registry_sent_at' => now(), 'vtb_registry_error' => null]);
        } catch (\Throwable $exception) {
            $sale->update(['vtb_registry_status' => 'FAILED', 'vtb_registry_error' => $exception->getMessage()]);
            Log::warning('VTB ticket registry request failed', ['sale_id' => $sale->id, 'message' => $exception->getMessage(), 'payload' => $payload]);
            throw $exception;
        }
    }
}
