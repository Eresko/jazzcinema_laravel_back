<?php

namespace App\Jobs;

use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;
use App\Services\Notification\NotificationTelegramService;
class NotificationSendJob implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable, SerializesModels;

    /**
     * Create a new job instance.
     *
     * @return void
     */
    protected $chatId;
    protected $message;

    public function __construct($chatId, $message)
    {
        $this->message = $message;
        $this->chatId = $chatId;
    }

    public function handle()
    {
       
        app(NotificationTelegramService::class)->send($this->chatId, $this->message);

    }
}