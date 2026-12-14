<?php

namespace App\Jobs;

use App\Models\Order;
use App\Services\EmailService;
use App\Services\WhatsAppService;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;
use Illuminate\Support\Facades\Log;

class SendOrderConfirmationNotificationsJob implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable, SerializesModels;

    public int $tries = 3;
    public int $backoff = 10;

    public function __construct(
        public int $orderId
    ) {}

    public function handle(): void
    {
        $freshOrder = Order::find($this->orderId);
        if (!$freshOrder) {
            return;
        }

        try {
            app(EmailService::class)->sendOrderConfirmation($freshOrder);
        } catch (\Throwable $e) {
            Log::warning("[SendOrderConfirmationNotificationsJob] Email failed for order #{$this->orderId}: " . $e->getMessage());
        }

        try {
            app(WhatsAppService::class)->sendOrderConfirmation($freshOrder);
        } catch (\Throwable $e) {
            Log::warning("[SendOrderConfirmationNotificationsJob] WhatsApp failed for order #{$this->orderId}: " . $e->getMessage());
        }
    }
}
