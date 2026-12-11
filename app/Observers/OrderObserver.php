<?php

namespace App\Observers;

use App\Jobs\SendOrderLifecycleNotificationJob;
use App\Models\Order;
use Illuminate\Support\Facades\Log;

class OrderObserver
{
    /**
     * Handle the Order "created" event.
     */
    public function created(Order $order): void
    {
        try {
            SendOrderLifecycleNotificationJob::dispatch((int) $order->id, 'placed')->afterCommit();
        } catch (\Throwable $e) {
            Log::error("[OrderObserver] Failed to queue order created notification: " . $e->getMessage());
        }
    }

    /**
     * Handle the Order "updated" event.
     */
    public function updated(Order $order): void
    {
        try {
            if ($order->isDirty('status')) {
                $newStatus = (string) $order->status;
                SendOrderLifecycleNotificationJob::dispatch((int) $order->id, $newStatus)->afterCommit();
            }
        } catch (\Throwable $e) {
            Log::error("[OrderObserver] Failed to queue order updated notification: " . $e->getMessage());
        }
    }
}
