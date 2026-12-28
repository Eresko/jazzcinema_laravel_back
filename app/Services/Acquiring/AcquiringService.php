<?php

declare(strict_types=1);

namespace App\Services\Acquiring;

use App\Dto\Transaction\TransactionCheckDto;
use App\Dto\Transaction\TransactionDto;
use App\Services\Export\CursService;
use RuntimeException;

class AcquiringService
{
    public function __construct(protected CursService $cursService)
    {
    }

    public function createPaid(
        int $amount,
        int $orderId,
        string $description,
        int $performanceId,
        array $receipt,
        bool $isDev,
        string $paymentMethod = 'tbank'
    ): TransactionDto {
        $terminal = $this->getTerminal($paymentMethod);
        $url = $isDev ? config('services.dev_url') : config('services.success_url');
        $urlSuccess = $url . $performanceId . '?reservation=' . $orderId;
        $urlFalse = $url . $performanceId . '?fail=1&reservation=' . $orderId;

        $payloadForToken = [
            'TerminalKey' => $terminal['key'],
            'Amount' => $amount,
            'OrderId' => $orderId,
            'Description' => preg_replace('/\s+/', '', $description),
            'Password' => $terminal['password'],
            'PayType' => 'O',
            'NotificationURL' => config('services.notification_url'),
            'SuccessURL' => $urlSuccess,
            'FailURL' => $urlFalse,
        ];
        ksort($payloadForToken);
        $string = implode('', $payloadForToken);
        $utf8String = mb_convert_encoding($string, 'UTF-8', mb_detect_encoding($string, 'UTF-8, ISO-8859-1', true));
        $token = hash('sha256', $utf8String);

        $payload = [
            'TerminalKey' => $terminal['key'],
            'Amount' => $amount,
            'OrderId' => $orderId,
            'Description' => preg_replace('/\s+/', '', $description),
            'Token' => $token,
            'PayType' => 'O',
            'NotificationURL' => config('services.notification_url'),
            'SuccessURL' => $urlSuccess,
            'FailURL' => $urlFalse,
            'Receipt' => $receipt,
        ];

        $resultJson = $this->cursService->post($terminal['terminal_url'] . 'Init', $payload);
        $result = json_decode($resultJson, true);
        if (!is_array($result)) {
            throw new RuntimeException('Т-Банк вернул некорректный ответ при регистрации платежа');
        }

        if (($result['Success'] ?? true) === false) {
            $message = trim((string) ($result['Message'] ?? ''));
            $details = trim((string) ($result['Details'] ?? ''));
            $reason = trim(implode(' ', array_filter([$message, $details])));
            throw new RuntimeException(
                'Т-Банк не зарегистрировал платеж' . ($reason !== '' ? ': ' . $reason : '')
            );
        }

        $paymentId = (string) ($result['PaymentId'] ?? '');
        if ($paymentId === '') {
            throw new RuntimeException('Т-Банк не вернул PaymentId при регистрации платежа');
        }

        return new TransactionDto(
            (string) ($result['Status'] ?? 'UNKNOWN'),
            $paymentId,
            (int) ($result['OrderId'] ?? $orderId),
            (int) ($result['Amount'] ?? $amount),
            (string) ($result['PaymentURL'] ?? ''),
            $paymentMethod
        );
    }

    public function checkPaid(int|string $paymentId, string $paymentMethod = 'tbank'): TransactionCheckDto
    {
        $terminal = $this->getTerminal($paymentMethod);
        $payloadForToken = [
            'TerminalKey' => $terminal['key'],
            'PaymentId' => $paymentId,
            'Password' => $terminal['password'],
        ];
        ksort($payloadForToken);
        $string = implode('', $payloadForToken);
        $utf8String = mb_convert_encoding($string, 'UTF-8', mb_detect_encoding($string, 'UTF-8, ISO-8859-1', true));
        $token = hash('sha256', $utf8String);

        $resultJson = $this->cursService->post($terminal['terminal_url'] . 'GetState', [
            'TerminalKey' => $terminal['key'],
            'PaymentId' => $paymentId,
            'Password' => $terminal['password'],
            'Token' => $token,
        ]);
        $result = json_decode($resultJson, true);

        return new TransactionCheckDto(
            $result['Status'],
            $result['PaymentId'],
            $result['OrderId'],
            $result['Amount']
        );
    }

    private function getTerminal(string $paymentMethod): array
    {
        if ($paymentMethod === 'tbank') {
            return config('services.t_bank');
        }

        if ($paymentMethod === 'tbank_pushkin') {
            $terminal = config('services.t_bank_pushkin');
            if (empty($terminal['key']) || empty($terminal['password']) || empty($terminal['terminal_url'])) {
                throw new RuntimeException('Терминал Т-Банка для Пушкинской карты не настроен');
            }
            return $terminal;
        }

        throw new RuntimeException('Неизвестный способ оплаты: ' . $paymentMethod);
    }
}
