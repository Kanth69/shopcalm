<?php

namespace App\Jobs;

use App\Models\Order;
use App\Services\MarketingAutomationService;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;
use Illuminate\Support\Facades\Log;

class SendOrderLifecycleNotificationJob implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable, SerializesModels;

    public int $tries = 3;
    public int $backoff = 10;

    public function __construct(
        public int $orderId,
        public string $status
    ) {}

    public function handle(): void
    {
        $order = Order::find($this->orderId);
        if (!$order) {
            return;
        }

        try {
            app(MarketingAutomationService::class)->triggerOrderEvent($order, $this->status);
        } catch (\Throwable $e) {
            Log::error("[SendOrderLifecycleNotificationJob] Failed for order #{$this->orderId} ({$this->status}): " . $e->getMessage());
        }
    }
}
