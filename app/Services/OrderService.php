<?php

namespace App\Services;

use App\Models\Order;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Exception;

class OrderService
{
    public function getCustomerOrders(Request $request)
    {
        $user = Auth::guard('customer')->user() ?? Auth::user();
        if (!$user) {
            return Order::whereRaw('1 = 0')->paginate(10);
        }

        $query = $user->orders()->with('items.product');

        if ($request->filled('search')) {
            $query->where('order_number', 'like', '%' . $request->search . '%');
        }

        if ($request->filled('status')) {
            if ($request->status === 'pending') {
                $query->whereIn('status', ['pending', 'failed']);
            } else {
                $query->where('status', $request->status);
            }
        }

        return $query->latest()->paginate(10);
    }

    public function getAdminOrders(Request $request, ?\App\Models\User $scopedAdmin = null)
    {
        $query = Order::with(['user', 'items']);

        if ($scopedAdmin && !$scopedAdmin->isSuperAdmin()) {
            $query->whereHas('fulfillments.seller', fn($sq) => $sq->visibleToAdmin($scopedAdmin));
        }

        if ($request->filled('search')) {
            $search = trim($request->search);
            $query->where(function ($q) use ($search) {
                $q->where('order_number', 'like', "%{$search}%")
                  ->orWhere('shipping_name', 'like', "%{$search}%")
                  ->orWhere('shipping_phone', 'like', "%{$search}%")
                  ->orWhere('shipping_email', 'like', "%{$search}%")
                  ->orWhereHas('user', function ($userQ) use ($search) {
                      $userQ->where('name', 'like', "%{$search}%")
                            ->orWhere('email', 'like', "%{$search}%");
                  });
            });
        }

        if ($request->filled('status')) {
            $query->where('status', $request->status);
        }

        if ($request->filled('payment_method')) {
            $method = strtolower($request->payment_method);
            if ($method === 'wallet') {
                $query->where(function ($q) {
                    $q->where('payment_method', 'wallet')
                      ->orWhere('payment_method', 'store_wallet')
                      ->orWhere('wallet_amount_used', '>', 0);
                });
            } elseif ($method === 'online') {
                $query->where(function ($q) {
                    $q->where('payment_method', 'online')
                      ->orWhere('payment_method', 'razorpay')
                      ->orWhere('payment_method', 'prepaid');
                });
            } else {
                $query->where('payment_method', $method);
            }
        }

        // Custom Date Filtering (Order Creation Date)
        if ($request->filled('start_date') || $request->filled('end_date') || $request->filled('from_date') || $request->filled('to_date')) {
            $rawStart = $request->input('start_date') ?: $request->input('from_date');
            $rawEnd = $request->input('end_date') ?: $request->input('to_date');

            $start = $rawStart ? Carbon::parse($rawStart)->startOfDay() : null;
            $end = $rawEnd ? Carbon::parse($rawEnd)->endOfDay() : null;

            if ($start && $end && $start->gt($end)) {
                [$start, $end] = [$end->copy()->startOfDay(), $start->copy()->endOfDay()];
            }

            if ($start) {
                $query->where('created_at', '>=', $start);
            }
            if ($end) {
                $query->where('created_at', '<=', $end);
            }
        }

        return $query->latest()->paginate(15)->withQueryString();
    }

    /**
     * Update order status and record history.
     */
    public function updateOrderStatus(Order $order, string $newStatus, ?string $notes = null): Order
    {
        if ($order->status === $newStatus) {
            return $order;
        }

        return DB::transaction(function () use ($order, $newStatus, $notes) {
            $previousStatus = $order->status;

            // 1. Update the order
            $order->update(['status' => $newStatus]);

            // 1.1 Sync sub-fulfillments and void unpaid settlements when an order is cancelled
            if ($newStatus === 'cancelled') {
                $order->fulfillments()
                    ->whereNotIn('status', ['delivered', 'cancelled'])
                    ->update([
                        'status'        => 'cancelled',
                        'seller_status' => 'cancelled',
                    ]);

                \App\Models\SellerSettlement::where('order_id', $order->id)
                    ->whereIn('status', ['pending_return_window', 'ready_for_payout', 'on_hold'])
                    ->update([
                        'status'       => 'failed',
                        'payout_notes' => 'Auto-voided on order cancellation.',
                    ]);
            }

            // 2. Record the history
            $order->statusHistories()->create([
                'previous_status' => $previousStatus,
                'current_status'  => $newStatus,
                'changed_by'      => Auth::id(), // Usually an admin ID
                'notes'           => $notes,
            ]);

            // 2.1 Trigger Order Confirmation (Email & WhatsApp) if transitioning from pending/failed to confirmed
            if (in_array($previousStatus, ['pending', 'failed']) && $newStatus === 'confirmed') {
                try {
                    app(\App\Services\EmailService::class)->sendOrderConfirmation($order);
                } catch (\Throwable $e) {
                    \Illuminate\Support\Facades\Log::warning("[OrderService] Order confirmation email failed: " . $e->getMessage());
                }

                try {
                    app(\App\Services\WhatsAppService::class)->sendOrderConfirmation($order);
                } catch (\Throwable $e) {
                    \Illuminate\Support\Facades\Log::warning("[OrderService] WhatsApp order confirmation failed: " . $e->getMessage());
                }
            }

            // 3. Trigger Referral Rewards & WhatsApp Delivered Notification when status becomes delivered
            if ($newStatus === 'delivered') {
                app(\App\Services\WalletService::class)->rewardReferrerOnDeliveredOrder($order);
                try {
                    // WhatsApp notification deleted (only registration/reset OTP allowed)
                } catch (\Throwable $e) {
                    \Illuminate\Support\Facades\Log::warning("[OrderService] WhatsApp Order Delivered notification failed: " . $e->getMessage());
                }
            }

            return $order;
        });
    }

    /**
     * Helper to log initial order creation status
     */
    public function recordInitialStatus(Order $order): void
    {
        $order->statusHistories()->create([
            'previous_status' => null,
            'current_status'  => $order->status,
            'changed_by'      => Auth::id(), // The customer placing the order
            'notes'           => 'Order Placed',
        ]);
    }

    /**
     * Calculate cancellation fee (GST) and net refund breakdown.
     */
    public function calculateCancellationSummary(Order $order): array
    {
        // GST is applicable ONLY on the Product Price Net Portion (excluding Shipping & COD Fees)
        $productPayable = max(0, (float) $order->subtotal_amount - (float) $order->coupon_discount_amount);
        
        $taxAmount = (float) $order->tax_amount;
        if ($taxAmount <= 0) {
            $productTaxableBase = round($productPayable / 1.18, 2);
            $taxAmount = round($productPayable - $productTaxableBase, 2);
        }

        $isPaid = ($order->payment_status === 'paid');
        $walletUsed = (float) ($order->wallet_amount_used ?? 0);

        if (!$isPaid) {
            // Unpaid online or unpaid COD order: $0 online payment collected
            $prepaidOnlinePaid = 0.00;
            $codAmountToCollect = $order->payment_method === 'cod' ? (float) ($order->total_amount ?? 0) : 0.00;
            $cancellationFee = 0.00;
            $netPrepaidRefund = 0.00;
        } else {
            $prepaidOnlinePaid = (float) ($order->total_amount ?? 0);
            $codAmountToCollect = 0.00;
            $cancellationFee = min($prepaidOnlinePaid, $taxAmount);
            $netPrepaidRefund = max(0, $prepaidOnlinePaid - $cancellationFee);
        }

        return [
            'total_amount'           => (float) $order->total_amount,
            'wallet_amount_used'     => $walletUsed,
            'prepaid_online_paid'    => $prepaidOnlinePaid,
            'cod_amount_to_collect'  => $codAmountToCollect,
            'product_payable'        => $productPayable,
            'product_taxable_base'   => round($productPayable / 1.18, 2),
            'cancellation_fee'       => $cancellationFee,
            'wallet_refund'          => $walletUsed,
            'net_refund'             => $netPrepaidRefund,
        ];
    }

    /**
     * Cancel a Prepaid Order (Paid Online/Wallet) & Trigger Dual Refund:
     * 1. 100% Wallet portion paid goes directly back to user's Wallet.
     * 2. Prepaid Online portion (less GST fee) is refunded to original payment source (Razorpay).
     */
    public function cancelPrepaidOrder(Order $order, string $reason, string $refundMethod = 'original_source', ?string $upiId = null): \App\Models\OrderCancellation
    {
        if (!in_array($order->status, ['pending', 'failed', 'confirmed', ''])) {
            throw new Exception("Order #{$order->order_number} cannot be cancelled as it is in '{$order->status}' status. Cancellations are only allowed during Pending or Confirmed stage.");
        }

        return DB::transaction(function () use ($order, $reason, $refundMethod, $upiId) {
            $summary = $this->calculateCancellationSummary($order);
            $user = $order->user;

            $walletRefund = $summary['wallet_refund'];
            $prepaidRefund = $summary['net_refund'];

            // 1. Credit 100% of wallet amount used back to customer's wallet (only if debited and not already refunded)
            if ($walletRefund > 0 && $user) {
                $debitedCount = \App\Models\WalletTransaction::where('order_id', $order->id)->where('type', 'DEBIT')->count();
                $creditedCount = \App\Models\WalletTransaction::where('order_id', $order->id)->where('type', 'CREDIT')->count();
                if ($debitedCount > $creditedCount) {
                    app(\App\Services\WalletService::class)->getOrCreateWallet($user)->credit(
                        $walletRefund,
                        'ORDER_CANCELLED_REFUND',
                        "100% Wallet refund for cancelled Order #{$order->order_number}",
                        $order->id
                    );
                }
            }

            // 2. Handle Prepaid Online portion (Razorpay PG refund)
            $refundStatus = 'none';
            $refundRef = null;

            if ($prepaidRefund > 0) {
                if ($refundMethod === 'wallet' && $user) {
                    app(\App\Services\WalletService::class)->getOrCreateWallet($user)->credit(
                        $prepaidRefund,
                        'ORDER_CANCELLED_REFUND',
                        "Prepaid net refund (less GST fee) for Order #{$order->order_number}",
                        $order->id
                    );
                    $refundStatus = 'processed';
                } else {
                    // Trigger Direct Gateway Refund via Razorpay API back to Original Payment Method
                    try {
                        $payment = $order->primaryPayment ?? $order->payments()->where('status', 'SUCCESS')->latest()->first();
                        $targetRef = $payment?->gateway_payment_id ?: ($payment?->gateway_order_id ?: ($order->payment_reference ?? $order->order_number));
                        $razorpay = app(\App\Services\RazorpayService::class);
                        $rzResult = $razorpay->createRefund(
                            $targetRef,
                            $prepaidRefund,
                            "Prepaid Cancellation Refund for Order #{$order->order_number} (Less GST Fee)"
                        );

                        if (!empty($rzResult['success'])) {
                            $refundStatus = in_array(strtolower($rzResult['refund_status'] ?? ''), ['success', 'processed']) ? 'processed' : 'pending';
                            $refundRef = $rzResult['razorpay_refund_id'] ?? null;
                        } else {
                            $refundStatus = 'pending';
                            $refundRef = $rzResult['razorpay_refund_id'] ?? null;
                        }
                    } catch (\Throwable $e) {
                        \Illuminate\Support\Facades\Log::warning("Direct Razorpay Refund attempt error for #{$order->order_number}: " . $e->getMessage());
                        $refundStatus = 'pending';
                    }
                }
            } elseif ($walletRefund > 0) {
                $refundStatus = 'processed';
            }

            // Dual Refund Amounts & Statuses recorded in OrderCancellation table
            $totalRefundRecorded = $walletRefund + $prepaidRefund;
            $recordedMethod = ($walletRefund > 0 && $prepaidRefund > 0) 
                ? 'dual' 
                : ($walletRefund > 0 ? 'wallet' : ($prepaidRefund > 0 ? ($refundMethod ?: 'original_source') : 'none'));

            // Record in order_cancellations table
            $cancellation = \App\Models\OrderCancellation::updateOrCreate(
                ['order_id' => $order->id],
                [
                    'user_id'              => $user ? $user->id : $order->user_id,
                    'cancelled_by_type'    => 'customer',
                    'cancelled_by_id'      => $user ? $user->id : null,
                    'cancellation_reason'  => $reason,
                    'cancellation_fee'     => $summary['cancellation_fee'],
                    'wallet_refund_amount' => $walletRefund,
                    'online_refund_amount' => $prepaidRefund,
                    'refund_amount'        => $totalRefundRecorded,
                    'refund_status'        => $refundStatus,
                    'online_refund_status' => $prepaidRefund > 0 ? $refundStatus : 'none',
                    'refund_method'        => $recordedMethod,
                    'refund_upi_id'        => $upiId,
                    'payment_reference'    => $refundRef,
                    'razorpay_refund_id'   => $refundRef,
                ]
            );

            // Restore product & option stocks
            $this->restoreOrderProductStocks($order);

            // Update order status & log details
            if ($summary['prepaid_online_paid'] > 0) {
                $statusNotes = "Cancelled by customer: ₹{$walletRefund} refunded to Wallet, ₹{$prepaidRefund} refunded to Payment Source (GST Fee: ₹{$summary['cancellation_fee']}). Reason: {$reason}";
            } elseif ($walletRefund > 0) {
                $statusNotes = "Cancelled by customer: ₹{$walletRefund} refunded to Wallet. Reason: {$reason}";
            } else {
                $statusNotes = "Cancelled by customer (Unpaid online order cancelled free). Reason: {$reason}";
            }
            $this->updateOrderStatus($order, 'cancelled', $statusNotes);

            if ($prepaidRefund > 0 && $refundStatus === 'processed') {
                $this->notifyOnlineRefundProcessed($order, (float) $prepaidRefund);
            }

            return $cancellation;
        });
    }

    /**
     * Cancel a COD Order (100% Free Cancellation, Zero Fee).
     */
    public function cancelCodOrderFree(Order $order, string $reason): \App\Models\OrderCancellation
    {
        if (!in_array($order->status, ['pending', 'failed', 'confirmed', ''])) {
            throw new Exception("Order #{$order->order_number} cannot be cancelled as it is in '{$order->status}' status. Cancellations are only allowed during Pending or Confirmed stage.");
        }

        return DB::transaction(function () use ($order, $reason) {
            $user = $order->user;
            $walletRefund = (float) ($order->wallet_amount_used ?? 0);

            // Credit 100% of wallet amount used back to customer's wallet if wallet was used
            if ($walletRefund > 0 && $user) {
                app(\App\Services\WalletService::class)->getOrCreateWallet($user)->credit(
                    $walletRefund,
                    'ORDER_CANCELLED_REFUND',
                    "100% Wallet refund for cancelled COD + Wallet Order #{$order->order_number}",
                    $order->id
                );
            }

            $cancellation = \App\Models\OrderCancellation::updateOrCreate(
                ['order_id' => $order->id],
                [
                    'user_id'              => $order->user_id,
                    'cancelled_by_type'    => 'customer',
                    'cancelled_by_id'      => Auth::id() ?: $order->user_id,
                    'cancellation_reason'  => $reason,
                    'cancellation_fee'     => 0.00, // 100% Free for COD
                    'wallet_refund_amount' => $walletRefund,
                    'online_refund_amount' => 0.00,
                    'refund_amount'        => $walletRefund,
                    'refund_status'        => $walletRefund > 0 ? 'processed' : 'none',
                    'online_refund_status' => 'none',
                    'refund_method'        => $walletRefund > 0 ? 'wallet' : 'none',
                    'payment_status'       => 'waived',
                ]
            );

            // Restore product & option stocks
            $this->restoreOrderProductStocks($order);

            // Update order status
            $statusNotes = $walletRefund > 0 
                ? "Cancelled by customer (100% Free COD Cancellation): ₹{$walletRefund} refunded to Wallet. Reason: {$reason}"
                : "Cancelled by customer (100% Free COD Cancellation): {$reason}";
            $this->updateOrderStatus($order, 'cancelled', $statusNotes);

            // Trigger WhatsApp Order Cancelled Notification
            try {
                // WhatsApp notification deleted (only registration/reset OTP allowed)
            } catch (\Throwable $e) {
                \Illuminate\Support\Facades\Log::warning("[OrderService] WhatsApp Order Cancelled notification failed: " . $e->getMessage());
            }

            return $cancellation;
        });
    }

    /**
     * Cancel an Order by Super Admin / Store Management (Full 100% Refund, Zero Penalty).
     */
    public function cancelOrderByAdmin(Order $order, string $reason, string $refundMethod = 'auto', ?string $adminNotes = null): \App\Models\OrderCancellation
    {
        if ($order->status === 'cancelled') {
            throw new Exception("Order #{$order->order_number} is already cancelled.");
        }

        if ($order->status === 'delivered') {
            throw new Exception("Order #{$order->order_number} is already delivered. Per ShopCalm policy, delivered orders cannot be cancelled (use Item Replacement for eligible defective/damaged items).");
        }

        return DB::transaction(function () use ($order, $reason, $refundMethod, $adminNotes) {
            $adminUser = Auth::guard('admin')->user() ?? Auth::user();
            $adminId = $adminUser ? $adminUser->id : null;
            $customer = $order->user;

            $existing = \App\Models\OrderCancellation::where('order_id', $order->id)->first();
            if ($existing) {
                // Preserve existing customer cancellation details
                if ($adminNotes) {
                    $existing->update(['admin_notes' => $adminNotes]);
                }
                return $existing;
            }

            $walletPortion = (float) ($order->wallet_amount_used ?? 0);
            $totalAmount = (float) ($order->total_amount ?? 0);
            $isPaid = ($order->payment_status === 'paid');
            $method = strtolower($order->payment_method ?? 'cod');

            $onlinePortion = 0.00;
            $doorstepPortion = 0.00;
            $refundRef = null;
            $onlineRefundStatus = 'none';

            if ($isPaid) {
                if ($method === 'online') {
                    $onlinePortion = $totalAmount;
                } elseif (in_array($method, ['doorstep_upi', 'cash']) || $method === 'cod') {
                    $doorstepPortion = $totalAmount;
                } elseif ($method === 'wallet') {
                    if ($walletPortion <= 0) {
                        $walletPortion = $totalAmount;
                    }
                }
            }

            // 1. Credit wallet portion if debited and not already refunded
            if ($walletPortion > 0 && $customer) {
                $debitedCount = \App\Models\WalletTransaction::where('order_id', $order->id)->where('type', 'DEBIT')->count();
                $creditedCount = \App\Models\WalletTransaction::where('order_id', $order->id)->where('type', 'CREDIT')->count();
                if ($debitedCount > $creditedCount) {
                    app(\App\Services\WalletService::class)->getOrCreateWallet($customer)->credit(
                        $walletPortion,
                        'ORDER_REFUND',
                        "Wallet portion refund for Order #{$order->order_number} cancelled by store admin ({$reason})",
                        $order->id
                    );
                }
            }

            // 2. Doorstep collected payment (Doorstep UPI / Cash) -> Credit 100% to customer wallet
            if ($doorstepPortion > 0 && $customer) {
                app(\App\Services\WalletService::class)->getOrCreateWallet($customer)->credit(
                    $doorstepPortion,
                    'ORDER_REFUND',
                    "100% Doorstep Payment Refund for Order #{$order->order_number} cancelled by store admin ({$reason})",
                    $order->id
                );
                $walletPortion += $doorstepPortion;
            }

            // 3. Online payment via Razorpay -> Direct Gateway Refund (unless explicit wallet chosen)
            if ($onlinePortion > 0) {
                if ($refundMethod === 'wallet' && $customer) {
                    app(\App\Services\WalletService::class)->getOrCreateWallet($customer)->credit(
                        $onlinePortion,
                        'ORDER_REFUND',
                        "Full Refund for Order #{$order->order_number} cancelled by store admin ({$reason})",
                        $order->id
                    );
                    $walletPortion += $onlinePortion;
                    $onlinePortion = 0.00;
                    $onlineRefundStatus = 'none';
                } else {
                    // Trigger Razorpay API refund back to Original Source
                    try {
                        $payment = $order->primaryPayment ?? $order->payments()->where('status', 'SUCCESS')->latest()->first();
                        $targetRef = $payment?->gateway_payment_id ?: ($payment?->gateway_order_id ?: ($order->payment_reference ?? $order->order_number));
                        $razorpay = app(\App\Services\RazorpayService::class);
                        $rzResult = $razorpay->createRefund(
                            $targetRef,
                            $onlinePortion,
                            "Full Admin Cancellation Refund for Order #{$order->order_number}"
                        );

                        if (!empty($rzResult['success'])) {
                            $onlineRefundStatus = in_array(strtolower($rzResult['refund_status'] ?? ''), ['success', 'processed']) ? 'processed' : 'pending';
                            $refundRef = $rzResult['razorpay_refund_id'] ?? null;
                        } else {
                            $onlineRefundStatus = 'pending';
                        }
                    } catch (\Throwable $e) {
                        \Illuminate\Support\Facades\Log::warning("Admin Razorpay Refund error for #{$order->order_number}: " . $e->getMessage());
                        $onlineRefundStatus = 'pending';
                    }
                }
            }

            $refundAmount = $walletPortion + $onlinePortion;

            if ($onlinePortion > 0 && ($walletPortion - $doorstepPortion) > 0) {
                $recordedMethod = 'dual';
                $refundStatus = ($onlineRefundStatus === 'processed') ? 'processed' : 'pending';
            } elseif ($onlinePortion > 0) {
                $recordedMethod = 'original_source';
                $refundStatus = ($onlineRefundStatus === 'processed') ? 'processed' : 'pending';
            } elseif ($walletPortion > 0) {
                $recordedMethod = 'wallet';
                $refundStatus = 'processed';
            } else {
                $recordedMethod = 'none';
                $refundStatus = 'none';
            }

            // Record in order_cancellations table
            $cancellation = \App\Models\OrderCancellation::create([
                'order_id'             => $order->id,
                'user_id'              => $customer ? $customer->id : $order->user_id,
                'cancelled_by_type'    => 'admin',
                'cancelled_by_id'      => $adminId,
                'cancellation_reason'  => $reason,
                'admin_notes'          => $adminNotes,
                'cancellation_fee'     => 0.00, // Zero fee for admin cancellations
                'wallet_refund_amount' => $walletPortion,
                'online_refund_amount' => $onlinePortion,
                'refund_amount'        => $refundAmount,
                'refund_status'        => $refundStatus,
                'online_refund_status' => $onlineRefundStatus,
                'refund_method'        => $recordedMethod,
                'payment_reference'    => $refundRef,
                'razorpay_refund_id'   => $refundRef,
            ]);

            // Restore product & option stocks
            $this->restoreOrderProductStocks($order);

            // Update order status
            $adminName = $adminUser ? $adminUser->name : 'Store Admin';
            $this->updateOrderStatus($order, 'cancelled', "Cancelled by Store Admin ({$adminName}): {$reason}" . ($adminNotes ? " - Notes: {$adminNotes}" : ''));

            // Compulsory Push + In-App notification when Store/Admin cancels an order
            $this->notifyAdminOrderCancelled($order, $reason, $refundAmount, $refundStatus);

            if ($onlinePortion > 0 && $onlineRefundStatus === 'processed') {
                $this->notifyOnlineRefundProcessed($order, (float) $onlinePortion);
            }

            return $cancellation;
        });
    }

    /**
     * Query Razorpay API and sync live refund status for an OrderCancellation.
     */
    public function syncRazorpayRefundStatus(\App\Models\OrderCancellation $cancellation): array
    {
        $razorpay = app(\App\Services\RazorpayService::class);
        $order = $cancellation->order;

        if (!$order) {
            return ['success' => false, 'message' => 'Associated order not found.'];
        }

        // 1. If we already have a Razorpay Refund ID (starts with rfnd_), fetch directly
        $refundId = $cancellation->razorpay_refund_id ?: ($cancellation->payment_reference && str_starts_with($cancellation->payment_reference, 'rfnd_') ? $cancellation->payment_reference : null);

        if ($refundId) {
            $rz = $razorpay->fetchRefund($refundId);
            if (!empty($rz['success'])) {
                $wasProcessed = $cancellation->online_refund_status === 'processed';
                $status = strtolower($rz['status'] ?? 'processed');
                $isProcessed = in_array($status, ['processed', 'success']);
                $newStatus = $isProcessed ? 'processed' : ($status === 'failed' ? 'failed' : 'pending');

                $cancellation->update([
                    'online_refund_status' => $newStatus,
                    'refund_status'        => ($cancellation->wallet_refund_amount > 0 && $newStatus !== 'processed') ? 'partial' : $newStatus,
                    'razorpay_refund_id'   => $refundId,
                ]);

                if (!$wasProcessed && $newStatus === 'processed' && (float) $cancellation->online_refund_amount > 0) {
                    $this->notifyOnlineRefundProcessed($order, (float) $cancellation->online_refund_amount);
                }

                return [
                    'success'            => true,
                    'status'             => $newStatus,
                    'razorpay_refund_id' => $refundId,
                    'message'            => "Razorpay refund {$refundId} status synced: " . strtoupper($newStatus),
                ];
            }
        }

        // 2. Otherwise, check captured payment for any refunds recorded on Razorpay
        $payment = $order->primaryPayment ?? $order->payments()->where('status', 'SUCCESS')->latest()->first();
        if ($payment && $payment->gateway_payment_id) {
            $refunds = $razorpay->getPaymentRefunds($payment->gateway_payment_id);
            if (!empty($refunds)) {
                $wasProcessed = $cancellation->online_refund_status === 'processed';
                $latestRzRefund = $refunds[0];
                $status = strtolower($latestRzRefund['status'] ?? 'processed');
                $isProcessed = in_array($status, ['processed', 'success']);
                $newStatus = $isProcessed ? 'processed' : ($status === 'failed' ? 'failed' : 'pending');
                $newRefundId = $latestRzRefund['id'] ?? null;

                $cancellation->update([
                    'online_refund_status' => $newStatus,
                    'refund_status'        => ($cancellation->wallet_refund_amount > 0 && $newStatus !== 'processed') ? 'partial' : $newStatus,
                    'razorpay_refund_id'   => $newRefundId,
                    'payment_reference'    => $newRefundId ?: $cancellation->payment_reference,
                ]);

                if (!$wasProcessed && $newStatus === 'processed' && (float) $cancellation->online_refund_amount > 0) {
                    $this->notifyOnlineRefundProcessed($order, (float) $cancellation->online_refund_amount);
                }

                return [
                    'success'            => true,
                    'status'             => $newStatus,
                    'razorpay_refund_id' => $newRefundId,
                    'message'            => "Found Razorpay refund {$newRefundId} with status: " . strtoupper($newStatus),
                ];
            }
        }

        return [
            'success' => false,
            'status'  => $cancellation->online_refund_status ?? $cancellation->refund_status,
            'message' => 'No active Razorpay refund record found on gateway yet.',
        ];
    }

    /**
     * Trigger / Retry Razorpay Refund for an online cancellation.
     */
    public function triggerRazorpayRefund(\App\Models\OrderCancellation $cancellation): array
    {
        $order = $cancellation->order;
        if (!$order) {
            return ['success' => false, 'message' => 'Associated order not found.'];
        }

        $onlineAmount = (float) ($cancellation->online_refund_amount > 0 
            ? $cancellation->online_refund_amount 
            : max(0, $cancellation->refund_amount - (float) ($cancellation->wallet_refund_amount ?? 0)));

        if ($onlineAmount <= 0) {
            return ['success' => false, 'message' => 'No online payable refund amount recorded for this order.'];
        }

        $payment = $order->primaryPayment ?? $order->payments()->where('status', 'SUCCESS')->latest()->first();
        $targetRef = $payment?->gateway_payment_id ?: ($payment?->gateway_order_id ?: $order->order_number);

        $razorpay = app(\App\Services\RazorpayService::class);
        $result = $razorpay->createRefund(
            $targetRef,
            $onlineAmount,
            "Cancellation Refund for Order #{$order->order_number}"
        );

        if (!empty($result['success'])) {
            $wasProcessed = $cancellation->online_refund_status === 'processed';
            $rzStatus = strtolower($result['refund_status'] ?? 'processed');
            $status = in_array($rzStatus, ['success', 'processed']) ? 'processed' : 'pending';
            $refundId = $result['razorpay_refund_id'] ?? null;

            $cancellation->update([
                'online_refund_amount' => $onlineAmount,
                'online_refund_status' => $status,
                'refund_status'        => ($cancellation->wallet_refund_amount > 0 && $status !== 'processed') ? 'partial' : $status,
                'razorpay_refund_id'   => $refundId,
                'payment_reference'    => $refundId ?: $cancellation->payment_reference,
            ]);

            if (!$wasProcessed && $status === 'processed') {
                $this->notifyOnlineRefundProcessed($order, (float) $onlineAmount);
            }

            return [
                'success'            => true,
                'status'             => $status,
                'razorpay_refund_id' => $refundId,
                'message'            => "Razorpay refund initiated successfully. Status: " . strtoupper($status),
            ];
        }

        return [
            'success' => false,
            'message' => $result['message'] ?? 'Failed to trigger Razorpay refund.',
        ];
    }


    /**
     * Mark COD Cancellation Payment as Failed or Dropped.
     */
    public function recordCodCancellationPaymentFailure(Order $order, string $paymentReference, string $paymentStatus = 'failed'): \App\Models\OrderCancellation
    {
        $cancellation = \App\Models\OrderCancellation::where('order_id', $order->id)->first();
        if ($cancellation) {
            $cancellation->update([
                'payment_reference' => $paymentReference,
                'payment_status'    => $paymentStatus,
            ]);
        }
        return $cancellation ?? $this->initiateCodCancellationGstPayment($order, 'Cancellation GST payment ' . $paymentStatus, $paymentReference);
    }

    /**
     * Helper to restore product stocks and option stocks.
     */
    protected function restoreOrderProductStocks(Order $order): void
    {
        // Only restore stock if stock was actually deducted (e.g., confirmed COD or paid online order)
        $wasStockDeducted = $order->stockMovements()
            ->where('movement_type', \App\Enums\MovementType::SALE)
            ->exists();

        if (!$wasStockDeducted && in_array($order->status, ['pending', 'failed']) && $order->payment_status !== 'paid') {
            return;
        }

        foreach ($order->items as $item) {
            $product = \App\Models\Product::find($item->product_id);
            if ($product) {
                $stockBefore = $product->stock;
                $stockAfter = $stockBefore + $item->quantity;
                $product->increment('stock', $item->quantity);

                // Restore option stock if selected
                if ($item->selected_option && !empty($product->option_stocks)) {
                    $stocks = is_array($product->option_stocks) ? $product->option_stocks : json_decode($product->option_stocks, true);
                    if (isset($stocks[$item->selected_option])) {
                        $stocks[$item->selected_option] = (int) $stocks[$item->selected_option] + $item->quantity;
                        $product->update(['option_stocks' => $stocks]);
                    }
                }

                // Log stock movement
                $order->stockMovements()->create([
                    'product_id'    => $product->id,
                    'movement_type' => \App\Enums\MovementType::ADJUSTMENT,
                    'source'        => \App\Enums\StockSource::ORDER,
                    'quantity'      => $item->quantity,
                    'stock_before'  => $stockBefore,
                    'stock_after'   => $stockAfter,
                    'notes'         => "Restocked due to cancellation of Order #{$order->order_number}.",
                    'created_by'    => Auth::id(),
                ]);
            }
        }
    }

    /**
     * Compulsory transactional notification when Store/Admin cancels an order.
     */
    private function notifyAdminOrderCancelled(Order $order, string $reason, float $refundAmount, string $refundStatus): void
    {
        DB::afterCommit(function () use ($order, $reason, $refundAmount, $refundStatus) {
            try {
                $order->loadMissing('user');
                if (!$order->user) {
                    return;
                }

                $refundText = '';
                if ($refundAmount > 0) {
                    $formatted = number_format($refundAmount, 2);
                    $refundText = $refundStatus === 'processed'
                        ? " Refund of ₹{$formatted} has been processed."
                        : " Refund of ₹{$formatted} has been initiated.";
                }

                app(\App\Services\FcmNotificationService::class)->sendToUser(
                    $order->user,
                    "Order Cancelled (#{$order->order_number})",
                    "Your order #{$order->order_number} was cancelled by the store. Reason: {$reason}.{$refundText}",
                    [
                        'type'     => 'order_cancelled',
                        'screen'   => 'order_detail',
                        'order_id' => (string) $order->id,
                    ]
                );
            } catch (\Throwable $e) {
                \Illuminate\Support\Facades\Log::warning("[OrderService] Admin cancel push failed: " . $e->getMessage());
            }
        });
    }

    /**
     * Compulsory transactional notification when an online payment refund succeeds.
     */
    private function notifyOnlineRefundProcessed(Order $order, float $amount): void
    {
        if ($amount <= 0) {
            return;
        }

        DB::afterCommit(function () use ($order, $amount) {
            try {
                $order->loadMissing('user');
                if (!$order->user) {
                    return;
                }

                $formatted = number_format($amount, 2);
                app(\App\Services\FcmNotificationService::class)->sendToUser(
                    $order->user,
                    "Refund Completed (#{$order->order_number})",
                    "Your refund of ₹{$formatted} for Order #{$order->order_number} has been processed to your original payment method.",
                    [
                        'type'     => 'order_refund_processed',
                        'screen'   => 'order_detail',
                        'order_id' => (string) $order->id,
                    ]
                );
            } catch (\Throwable $e) {
                \Illuminate\Support\Facades\Log::warning("[OrderService] Online refund push failed: " . $e->getMessage());
            }
        });
    }
}
