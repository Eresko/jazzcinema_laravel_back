<?php

namespace App\Jobs;

use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;
use App\Services\Notification\NotificationSailService;
class NotificationSailJob implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable, SerializesModels;

    /**
     * Create a new job instance.
     *
     * @return void
     */
    protected int $reservationId;
    protected string $type;

    public function __construct(int $reservationId, string $type)
    {
        $this->reservationId = $reservationId;
        $this->type = $type;
    }

    public function handle(NotificationSailService $notificationSellService)
    {

        $notificationSellService->sendPaid($this->reservationId,$this->type);

    }
}