<?php

namespace App\Services;

use App\Models\Order;
use App\Models\OrderFulfillment;
use App\Models\SellerSettlement;
use Illuminate\Support\Facades\DB;

class FulfillmentService
{
    /**
     * Automatically detect the fulfillment zone based on shipping address.
     * Bengaluru pincodes (starting with 560) or city = 'bengaluru'/'bangalore' -> local_fleet
     */
    public function detectZone(string $pincode, string $city): string
    {
        $cleanZip = trim($pincode);
        $cleanCity = strtolower(trim($city));

        if (str_starts_with($cleanZip, '560') || str_contains($cleanCity, 'bengaluru') || str_contains($cleanCity, 'bangalore')) {
            return 'local_fleet';
        }

        return 'courier';
    }

    /**
     * Create seller-wise split fulfillments (sub-shipments) when an order is created.
     * Multi-seller cart items automatically split into independent parcels while maintaining 1 parent Order.
     */
    public function createInitialFulfillment(Order $order): OrderFulfillment
    {
        $zoneType = $this->detectZone($order->shipping_zip ?? '', $order->shipping_city ?? '');
        $items = $order->items()->with('product')->get();

        $isCollectible = in_array(strtolower((string) $order->payment_method), ['cod', 'cash', 'doorstep_upi'])
            && strtolower((string) $order->payment_status) !== 'paid'
            && (float) $order->total_amount > 0;

        if ($items->isEmpty()) {
            return OrderFulfillment::updateOrCreate(
                ['order_id' => $order->id, 'seller_id' => null],
                [
                    'sub_order_number'   => $order->order_number . '-A',
                    'type'               => $zoneType,
                    'status'             => 'pending',
                    'seller_status'      => 'pending_pack',
                    'subtotal_amount'    => (float) $order->subtotal_amount,
                    'collectible_amount' => $isCollectible ? (float) $order->total_amount : 0.00,
                    'delivery_otp'       => null,
                ]
            );
        }

        // Group items by seller_id (null = ShopCalm 1P In-House)
        $groups = $items->groupBy(fn($item) => $item->product?->seller_id ? (string) $item->product->seller_id : 'inhouse');
        $grandItemsTotal = max(0.01, (float) $items->sum('total_price'));
        $remainingCollectible = $isCollectible ? (float) $order->total_amount : 0.00;

        $groupKeys = $groups->keys()->values();
        $totalGroups = $groupKeys->count();
        $firstFulfillment = null;

        foreach ($groupKeys as $idx => $groupKey) {
            $groupItems = $groups->get($groupKey);
            $sellerId = $groupKey === 'inhouse' ? null : (int) $groupKey;
            $subtotalAmount = round((float) $groupItems->sum('total_price'), 2);

            if (!$isCollectible) {
                $parcelCollectible = 0.00;
            } elseif ($idx === $totalGroups - 1) {
                $parcelCollectible = max(0.00, round($remainingCollectible, 2));
            } else {
                $share = round(((float) $order->total_amount) * ($subtotalAmount / $grandItemsTotal), 2);
                $parcelCollectible = min($remainingCollectible, $share);
                $remainingCollectible = round($remainingCollectible - $parcelCollectible, 2);
            }

            $suffix = $idx < 26 ? chr(65 + $idx) : ('S' . ($idx + 1));
            $subOrderNumber = $order->order_number . '-' . $suffix;

            $fulfillment = OrderFulfillment::updateOrCreate(
                ['order_id' => $order->id, 'seller_id' => $sellerId],
                [
                    'sub_order_number'   => $subOrderNumber,
                    'type'               => $zoneType,
                    'status'             => 'pending',
                    'seller_status'      => 'pending_pack',
                    'subtotal_amount'    => $subtotalAmount,
                    'collectible_amount' => $parcelCollectible,
                    'delivery_otp'       => null,
                ]
            );

            foreach ($groupItems as $orderItem) {
                $orderItem->update(['fulfillment_id' => $fulfillment->id]);
            }

            if (is_null($firstFulfillment)) {
                $firstFulfillment = $fulfillment;
            }
        }

        return $firstFulfillment;
    }

    /**
     * Assign a Bengaluru Local Rider to a specific sub-fulfillment parcel.
     */
    public function assignLocalRiderToFulfillment(OrderFulfillment $fulfillment, array $data, ?int $staffId = null): OrderFulfillment
    {
        return DB::transaction(function () use ($fulfillment, $data, $staffId) {
            $order = $fulfillment->order;

            $fulfillment->fill([
                'type'          => 'local_fleet',
                'status'        => 'assigned',
                'rider_id'      => $data['rider_id'] ?? null,
                'rider_name'    => $data['rider_name'],
                'rider_phone'   => $data['rider_phone'],
                'delivery_slot' => $data['delivery_slot'] ?? null,
                'delivery_otp'  => null,
                'notes'         => $data['notes'] ?? null,
                'assigned_by'   => $staffId,
                'assigned_at'   => now(),
                'dispatched_at' => null,
            ]);
            $fulfillment->save();

            $previousStatus = $order->status;
            $newStatus = in_array($previousStatus, ['shipped', 'out for delivery', 'delivered']) ? $previousStatus : 'shipped';
            $order->update(['status' => $newStatus]);

            $subLabel = $fulfillment->sub_order_number ?? $order->order_number;
            $sourceLabel = $fulfillment->seller ? "Seller Pickup: {$fulfillment->seller->shop_name}" : 'ShopCalm Hub';

            $order->statusHistories()->create([
                'previous_status' => $previousStatus,
                'current_status'  => $newStatus,
                'changed_by'      => $staffId,
                'notes'           => "Shipment {$subLabel} ({$sourceLabel}) assigned to {$data['rider_name']} ({$data['rider_phone']}). Slot: " . ($data['delivery_slot'] ?? 'Express'),
            ]);

            if (!empty($fulfillment->rider_id)) {
                $riderId = (int) $fulfillment->rider_id;
                $orderId = (int) $order->id;
                $fulfillmentId = (int) $fulfillment->id;
                $orderNum = (string) $order->order_number;
                $paymentLabel = strtolower((string) $order->payment_method) === 'cod'
                    ? ('COD ₹' . number_format((float) $order->total_amount, 0))
                    : 'Prepaid';

                DB::afterCommit(function () use ($riderId, $orderId, $fulfillmentId, $orderNum, $paymentLabel) {
                    try {
                        $riderUser = \App\Models\User::find($riderId);
                        if ($riderUser) {
                            app(FcmNotificationService::class)->sendToUser(
                                $riderUser,
                                "New Delivery Assigned (#{$orderNum})",
                                "Order #{$orderNum} ({$paymentLabel}) has been assigned to you. Tap to view pickup & delivery details.",
                                [
                                    'type'           => 'order_assigned',
                                    'screen'         => 'order_detail',
                                    'order_id'       => (string) $orderId,
                                    'fulfillment_id' => (string) $fulfillmentId,
                                    'order_number'   => $orderNum,
                                ]
                            );
                        }
                    } catch (\Throwable $e) {
                        \Illuminate\Support\Facades\Log::warning("[FulfillmentService] Rider FCM push failed for #{$orderNum}: " . $e->getMessage());
                    }
                });
            }

            return $fulfillment;
        });
    }

    /**
     * Assign Bengaluru Local Delivery Rider / Executive (supports specific fulfillment_id or all order parcels).
     */
    public function assignLocalRider(Order $order, array $data, ?int $staffId = null): OrderFulfillment
    {
        if (!empty($data['fulfillment_id'])) {
            $fulfillment = OrderFulfillment::where('order_id', $order->id)
                ->where('id', (int) $data['fulfillment_id'])
                ->firstOrFail();

            return $this->assignLocalRiderToFulfillment($fulfillment, $data, $staffId);
        }

        $fulfillments = $order->fulfillments()->get();
        if ($fulfillments->isEmpty()) {
            $fulfillment = new OrderFulfillment([
                'order_id'           => $order->id,
                'sub_order_number'   => $order->order_number . '-A',
                'subtotal_amount'    => (float) $order->subtotal_amount,
                'collectible_amount' => in_array(strtolower((string) $order->payment_method), ['cod', 'cash', 'doorstep_upi']) ? (float) $order->total_amount : 0.00,
            ]);
            return $this->assignLocalRiderToFulfillment($fulfillment, $data, $staffId);
        }

        $lastAssigned = null;
        foreach ($fulfillments as $fulfillment) {
            if (!in_array($fulfillment->status, ['delivered', 'returned'])) {
                $lastAssigned = $this->assignLocalRiderToFulfillment($fulfillment, $data, $staffId);
            }
        }

        return $lastAssigned ?? $fulfillments->first();
    }

    /**
     * Sync all active sub-fulfillments when the parent order status advances.
     */
    public function syncFulfillmentsForOrderStatus(Order $order, string $newStatus): void
    {
        $fStatus = match($newStatus) {
            'delivered'        => 'delivered',
            'out for delivery' => 'out_for_delivery',
            'shipped'          => 'dispatched',
            'cancelled'        => 'cancelled',
            'returned'         => 'returned',
            default            => null,
        };

        if (!$fStatus) {
            return;
        }

        foreach ($order->fulfillments()->get() as $fulfillment) {
            if (in_array($fulfillment->status, ['delivered', 'cancelled', 'returned'], true) && $fStatus !== $fulfillment->status) {
                continue;
            }
            $update = ['status' => $fStatus];
            if ($newStatus === 'out for delivery' && empty($fulfillment->dispatched_at)) {
                $update['dispatched_at'] = now();
            }
            if ($newStatus === 'delivered' && empty($fulfillment->delivered_at)) {
                $update['delivered_at'] = now();
            }
            $fulfillment->update($update);
        }
    }

    /**
     * Assign Pan-India 3rd-Party Courier & AWB Tracking Number (supports specific fulfillment_id or all order parcels).
     */
    public function assignCourierTracking(Order $order, array $data, ?int $staffId = null): OrderFulfillment
    {
        return DB::transaction(function () use ($order, $data, $staffId) {
            $targets = collect();
            if (!empty($data['fulfillment_id'])) {
                $targets->push(
                    OrderFulfillment::where('order_id', $order->id)
                        ->where('id', (int) $data['fulfillment_id'])
                        ->firstOrFail()
                );
            } else {
                $targets = $order->fulfillments()->whereNotIn('status', ['delivered', 'cancelled', 'returned'])->get();
                if ($targets->isEmpty()) {
                    $targets->push(new OrderFulfillment([
                        'order_id'         => $order->id,
                        'sub_order_number' => $order->order_number . '-A',
                        'subtotal_amount'  => (float) $order->subtotal_amount,
                    ]));
                }
            }

            $lastUpdated = null;
            foreach ($targets as $fulfillment) {
                $fulfillment->fill([
                    'type'            => 'courier',
                    'status'          => 'dispatched',
                    'carrier_name'    => $data['courier_partner'],
                    'tracking_number' => $data['tracking_number'],
                    'tracking_url'    => $data['tracking_url'] ?? null,
                    'notes'           => $data['notes'] ?? null,
                    'assigned_by'     => $staffId,
                    'assigned_at'     => now(),
                    'dispatched_at'   => now(),
                ]);
                $fulfillment->save();
                $lastUpdated = $fulfillment;
            }

            $previousStatus = $order->status;
            $newOrderStatus = in_array($previousStatus, ['shipped', 'out for delivery', 'delivered'], true) ? $previousStatus : 'shipped';
            $order->update([
                'status'          => $newOrderStatus,
                'courier_partner' => $data['courier_partner'],
                'tracking_number' => $data['tracking_number'],
                'tracking_url'    => $data['tracking_url'] ?? null,
                'shipped_at'      => $order->shipped_at ?? now(),
            ]);

            $subLabel = $targets->count() === 1 ? ($lastUpdated->sub_order_number ?? $order->order_number) : $order->order_number;
            $order->statusHistories()->create([
                'previous_status' => $previousStatus,
                'current_status'  => $newOrderStatus,
                'changed_by'      => $staffId,
                'notes'           => "Courier Dispatched ({$subLabel}): {$data['courier_partner']} (AWB: {$data['tracking_number']})",
            ]);

            return $lastUpdated;
        });
    }

    /**
     * 1-Click Smart Auto-Assign Unassigned Local Fleet Parcels (Sub-Shipments) across Active Riders.
     */
    public function autoAssignLocalFleetOrders(?int $staffId = null): array
    {
        $riders = \App\Models\User::where('role_id', \App\Models\User::ROLE_DELIVERY_PARTNER)
            ->where('status', 'active')
            ->get();

        if ($riders->isEmpty()) {
            return [
                'count'   => 0,
                'status'  => 'warning',
                'message' => 'No active delivery partners currently registered or online.',
            ];
        }

        $unassignedFulfillments = OrderFulfillment::with(['order', 'seller'])
            ->where('type', 'local_fleet')
            ->whereNull('rider_id')
            ->whereHas('order', function ($q) {
                $q->whereIn('status', ['confirmed', 'processing', 'packed', 'pending', 'shipped']);
            })
            ->get();

        if ($unassignedFulfillments->isEmpty()) {
            return [
                'count'   => 0,
                'status'  => 'info',
                'message' => 'No pending local fleet parcels waiting for auto-assignment.',
            ];
        }

        $assignedCount = 0;
        $riderIndex = 0;
        $totalRiders = $riders->count();

        foreach ($unassignedFulfillments as $fulfillment) {
            $rider = $riders[$riderIndex % $totalRiders];

            $data = [
                'rider_id'      => $rider->id,
                'rider_name'    => $rider->name,
                'rider_phone'   => $rider->mobile_number ?: '9900000000',
                'delivery_slot' => 'Express Local',
                'notes'         => 'Auto-assigned by Logistics Hub Dispatch Engine',
            ];

            $this->assignLocalRiderToFulfillment($fulfillment, $data, $staffId);
            $assignedCount++;
            $riderIndex++;
        }

        return [
            'count'   => $assignedCount,
            'status'  => 'success',
            'message' => "Successfully auto-assigned {$assignedCount} local fleet parcel(s) across {$totalRiders} active riders!",
        ];
    }

    /**
     * Record SellerSettlement entries automatically when a Seller sub-fulfillment is delivered.
     */
    public function recordSellerSettlementForFulfillment(OrderFulfillment $fulfillment): void
    {
        if (is_null($fulfillment->seller_id)) {
            return;
        }

        $fulfillment->loadMissing(['seller', 'items', 'order']);
        $seller = $fulfillment->seller;
        if (!$seller) {
            return;
        }

        $commPct = $seller->getEffectiveCommissionPercentage();
        $items = $fulfillment->items()->get();
        if ($items->isEmpty() && $fulfillment->order) {
            $items = $fulfillment->order->items()->whereHas('product', fn($q) => $q->where('seller_id', $seller->id))->get();
        }

        foreach ($items as $item) {
            $gross = round((float) $item->total_price, 2);
            $commAmount = round(($gross * $commPct) / 100, 2);
            $netPayable = round(max(0, $gross - $commAmount), 2);

            SellerSettlement::firstOrCreate(
                [
                    'order_id'      => $fulfillment->order_id,
                    'order_item_id' => $item->id,
                ],
                [
                    'seller_id'             => $seller->id,
                    'gross_amount'          => $gross,
                    'commission_percentage' => $commPct,
                    'commission_amount'     => $commAmount,
                    'gateway_fee'           => 0.00,
                    'shipping_fee'          => 0.00,
                    'net_payable'           => $netPayable,
                    'status'                => 'pending_return_window',
                ]
            );
        }

        $seller->increment('total_orders_fulfilled');
    }
}
