<?php

namespace App\Services\Notification;

use App\Repositories\HandBook\TelegramRepository;
use App\Services\Paginator\PaginatorService;
use App\Dto\User\MessageDto;
use Illuminate\Support\Facades\Log;

class NotificationTelegramService
{
    private ?string $token = null;

    public function __construct(
        protected TelegramRepository $telegramRepository,
        protected PaginatorService $paginatorService,
    ) {
    }

    public function list(int $page): object
    {
        $telegrams = $this->telegramRepository->getAll();
        return $this->paginatorService->toPagination($telegrams, $page);
    }

    public function create(int $telegram_id): bool
    {
        return !empty($this->telegramRepository->create($telegram_id));
    }

    public function delete(int $id): bool
    {
        return $this->telegramRepository->delete($id);
    }

    public function sendMessage(string $message): void
    {
        $this->auth();

        if (!$this->token) {
            Log::error('Telegram notification failed: No auth token');
            return;
        }

        $ids = $this->telegramRepository->getAll()->map(function ($telegram) {
            return $telegram->telegram_id;
        })->toArray();

        $params = ['ids' => $ids, 'message' => $message, 'type_service' => 'jazz'];

        // Отправка через чистый контекст потока PHP
        $url = rtrim(config('services.notification.url'), '/') . '/send/';
        $this->makeStreamRequest($url, $params, $this->token);
    }

    public function push(MessageDto $dto): array
    {
        $this->auth();
        $user = \Auth::user();
        if ($this->token) {
            $message =
                "Имя: " . $user->name . "\n" .
                "email: " . $dto->email . "\n" .
                "Телефон: " . $user->phone . "\n" .
                "Ответ на email: " . ($dto->email == 'YES' ? 'Нужно' : 'Не нужно') . "\n" .
                "Тема: " . $dto->theme . "\n" .
                "Формат: " . $dto->format . "\n" .
                "Сообщение: " . $dto->message . "\n" .
                "Дата : " . \date('d.m.Y | G:i:s') . "\n";

            $ids = $this->telegramRepository->getAll()->map(function ($telegram)  {
                return $telegram->telegram_id;
            })->toArray();

            $params = ['ids' => $ids, 'message' => $message, 'type_service' => 'jazz'];

            $url = rtrim(config('services.notification.url'), '/') . '/send/';
            $this->makeStreamRequest($url, $params, $this->token);
        }
        return ['success' => true];
    }

    public function send($chatId, $message): void
    {
        // Оставляем ваш локальный метод отправки через прокси без изменений
        $ch = curl_init();
        $postData = [
            'chat_id' => $chatId,
            'parse_mode' => 'HTML',
            'text' => $message,
        ];
        $ch_post = [
            CURLOPT_URL => 'https://telegram.org' . config('services.telegram_token') . '/sendMessage',
            CURLOPT_POST => true,
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_TIMEOUT => 10,
            CURLOPT_POSTFIELDS => http_build_query($postData),
            CURLOPT_HTTPHEADER => ['Content-Type: application/x-www-form-urlencoded'],
        ];
        curl_setopt($ch, CURLOPT_PROXY, 'http://192.168.22.246:1040');
        curl_setopt_array($ch, $ch_post);
        $res = curl_exec($ch);
        curl_close($ch);
    }

    private function auth(): void
    {
        $url = rtrim(config('services.notification.url'), '/') . '/login/';
        $params = [
            'username' => config('services.notification.login'),
            'password' => config('services.notification.password')
        ];

        $response = $this->makeStreamRequest($url, $params);
        Log::info('Raw auth response from Django:', ['response' => $response]);
        if ($response) {
            $data = json_decode($response, true);
            $this->token = $data['access'] ?? null;
        }
    }

    /**
     * Вспомогательный метод для выполнения запросов через Stream Wrapper
     */
    private function makeStreamRequest(string $url, array $params, ?string $token = null): ?string
    {
        $headers = [
            "Content-Type: application/json",
            "Connection: close"
        ];

        if ($token) {
            $headers[] = "Authorization: Bearer {$token}";
        }

        $options = [
            'http' => [
                'method'  => 'POST',
                'header'  => implode("\r\n", $headers) . "\r\n",
                'content' => json_encode($params),
                'ignore_errors' => true,
                'timeout' => 10
            ],
            'ssl' => [
                'verify_peer' => false,
                'verify_peer_name' => false,
            ]
        ];

        $context = stream_context_create($options);
        $result = @file_get_contents($url, false, $context);

        return $result ?: null;
    }
}
