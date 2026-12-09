<?php

namespace App\Services\Notification;

use Carbon\Carbon;
use App\Services\Notification\Builder\NotificationBuilder;

class NotificationSailService
{
    public function __construct(
        protected NotificationTelegramService $notificationTelegramService,
        protected NotificationBuilder   $notificationBuilder,
    )
    {
    }

    /**
     * @param int $reservationId
     * @param string $type
     * @return void
     */
    public function sendPaid(int $reservationId,string $type): void
    {
        $message = match ($type) {
            "PUBLISHED" => $this->notificationBuilder->createPublished($reservationId),
            "AUTHORIZED" => $this->notificationBuilder->createAuthorized($reservationId),
            default => null,
        };
        $this->notificationTelegramService->sendMessage($message);
    }

    
}