<?php

declare(strict_types=1);

namespace App\Jobs;

use App\Models\Sale;
use App\Models\Schedule;
use App\Services\Pushkin\VtbRegistryService;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;

class SendTicketToVtbRegistryJob implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable, SerializesModels;

    public int $tries = 3;

    public function __construct(
        protected Sale $sale,
        protected Schedule $schedule,
        protected array $sellSeats = [],
        protected bool $refund = false,
    ) {
    }

    public function handle(VtbRegistryService $registry): void
    {
        if ($this->refund) {
            $registry->registerRefund($this->sale, $this->schedule);
            return;
        }

        $registry->registerSale($this->sale, $this->schedule, $this->sellSeats);
    }
}
