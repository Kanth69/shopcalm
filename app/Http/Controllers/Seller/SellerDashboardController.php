<?php

namespace App\Http\Controllers\Seller;

use App\Http\Controllers\Controller;
use App\Models\OrderFulfillment;
use App\Models\OrderItem;
use App\Models\OrderReplacement;
use App\Models\Product;
use App\Models\SellerSettlement;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use Illuminate\View\View;

class SellerDashboardController extends Controller
{
    protected function getSellerProfile()
    {
        $user = Auth::guard('seller')->user();
        return $user->sellerProfile;
    }

    /**
     * Seller main dashboard overview.
     */
    public function index(): View
    {
        $profile = $this->getSellerProfile();
        $sellerId = $profile->id;

        $totalProducts = Product::where('seller_id', $sellerId)->count();
        $liveProducts = Product::where('seller_id', $sellerId)->where('status', 'Active')->count();
        $pendingProducts = Product::where('seller_id', $sellerId)->where('status', 'Pending_Approval')->count();
        $rejectedProducts = Product::where('seller_id', $sellerId)->where('status', 'Rejected')->count();
        $lowStockProducts = Product::where('seller_id', $sellerId)->where('stock', '<=', 5)->count();

        // Settlements summary
        $totalPaidOut = SellerSettlement::where('seller_id', $sellerId)->where('status', 'paid')->sum('net_payable');
        $pendingPayout = SellerSettlement::where('seller_id', $sellerId)->whereIn('status', ['pending_return_window', 'ready_for_payout'])->sum('net_payable');

        // Recent products
        $recentProducts = Product::where('seller_id', $sellerId)
            ->with(['category', 'brand'])
            ->latest()
            ->take(5)
            ->get();

        // Recent orders involving seller's products
        $recentOrderItems = OrderItem::whereHas('product', fn($q) => $q->where('seller_id', $sellerId))
            ->with(['order', 'product'])
            ->latest()
            ->take(5)
            ->get();

        return view('seller.dashboard', compact(
            'profile',
            'totalProducts',
            'liveProducts',
            'pendingProducts',
            'rejectedProducts',
            'lowStockProducts',
            'totalPaidOut',
            'pendingPayout',
            'recentProducts',
            'recentOrderItems'
        ));
    }

    /**
     * View and edit seller shop profile and settings.
     */
    public function profile(): View
    {
        $profile = $this->getSellerProfile();
        return view('seller.profile', compact('profile'));
    }

    /**
     * Update seller profile display, pickup address, bank account, and optional GST.
     */
    public function updateProfile(Request $request): RedirectResponse
    {
        $profile = $this->getSellerProfile();
        $hasGst = $request->boolean('has_gst');

        $rules = [
            'shop_name'             => ['required', 'string', 'max:200'],
            'legal_business_name'   => ['nullable', 'string', 'max:200'],
            'about_shop'            => ['nullable', 'string', 'max:1000'],
            'pickup_contact_person' => ['required', 'string', 'max:150'],
            'pickup_mobile'         => ['required', 'string', 'max:20'],
            'pickup_address_line1'  => ['required', 'string', 'max:255'],
            'pickup_address_line2'  => ['nullable', 'string', 'max:255'],
            'pickup_city'           => ['required', 'string', 'max:100'],
            'pickup_state'          => ['required', 'string', 'max:100'],
            'pickup_pincode'        => ['required', 'string', 'max:10'],
            'pan_number'            => [$profile->is_bank_verified ? 'nullable' : 'required', 'string', 'max:15'],
            'has_gst'               => ['nullable', 'boolean'],
            'gstin'                 => [$hasGst ? 'required' : 'nullable', 'string', 'max:20'],
            'gst_certificate_file'  => ['nullable', 'file', 'mimes:pdf,jpg,jpeg,png', 'max:5120'],
            'pan_card_file'         => ['nullable', 'file', 'mimes:pdf,jpg,jpeg,png', 'max:5120'],
            'bank_cheque_file'      => ['nullable', 'file', 'mimes:pdf,jpg,jpeg,png', 'max:5120'],
            'logo'                  => ['nullable', 'image', 'mimes:jpg,jpeg,png', 'max:2048'],
            'banner'                => ['nullable', 'image', 'mimes:jpg,jpeg,png', 'max:4096'],
        ];

        if (!$profile->is_bank_verified) {
            $rules['bank_account_holder_name'] = ['required', 'string', 'max:200'];
            $rules['bank_name']                = ['required', 'string', 'max:150'];
            $rules['bank_account_number']      = ['required', 'string', 'max:50'];
            $rules['bank_ifsc_code']           = ['required', 'string', 'max:20'];
        }

        $request->validate($rules, [
            'pan_number.required' => 'PAN Number is required for payouts and legal compliance.',
            'gstin.required'      => 'Please enter your GSTIN or turn off the GST toggle if you are an unregistered small seller.',
        ]);

        $data = [
            'shop_name'             => $request->shop_name,
            'legal_business_name'   => $request->legal_business_name ?: $request->shop_name,
            'about_shop'            => $request->about_shop,
            'pickup_contact_person' => $request->pickup_contact_person,
            'pickup_mobile'         => $request->pickup_mobile,
            'pickup_address_line1'  => $request->pickup_address_line1,
            'pickup_address_line2'  => $request->pickup_address_line2,
            'pickup_city'           => $request->pickup_city,
            'pickup_state'          => $request->pickup_state,
            'pickup_pincode'        => $request->pickup_pincode,
            'has_gst'               => $hasGst,
            'gstin'                 => $hasGst ? strtoupper(trim($request->gstin ?? '')) : null,
        ];

        if (!$profile->is_bank_verified) {
            $data['bank_account_holder_name'] = $request->bank_account_holder_name;
            $data['bank_name']                = $request->bank_name;
            $data['bank_account_number']      = $request->bank_account_number;
            $data['bank_ifsc_code']           = strtoupper(trim($request->bank_ifsc_code));
            $data['pan_number']               = strtoupper(trim($request->pan_number));
        }

        if ($request->hasFile('logo')) {
            $data['logo'] = $request->file('logo')->store('seller_media/logos', \App\Support\Media::disk());
        }
        if ($request->hasFile('banner')) {
            $data['banner'] = $request->file('banner')->store('seller_media/banners', \App\Support\Media::disk());
        }
        if ($request->hasFile('gst_certificate_file')) {
            $data['gst_certificate_file'] = $request->file('gst_certificate_file')->store('seller_docs/gst', \App\Support\Media::disk());
        }
        if ($request->hasFile('pan_card_file')) {
            $data['pan_card_file'] = $request->file('pan_card_file')->store('seller_docs/pan', \App\Support\Media::disk());
        }
        if ($request->hasFile('bank_cheque_file')) {
            $data['bank_cheque_file'] = $request->file('bank_cheque_file')->store('seller_docs/bank', \App\Support\Media::disk());
        }

        $profile->update($data);

        if ($profile->fresh()->hasCompletedKyc() && is_null($profile->kyc_submitted_at)) {
            $profile->update(['kyc_submitted_at' => now()]);
        }

        return back()->with('success', 'Your shop profile, pickup address, and payout KYC details have been saved!');
    }

    /**
     * Update the authenticated Seller's login password.
     */
    public function updatePassword(Request $request): RedirectResponse
    {
        $request->validate([
            'current_password' => ['required', 'string'],
            'password'         => ['required', 'string', 'min:8', 'confirmed'],
        ]);

        $user = Auth::guard('seller')->user();
        if (!Hash::check($request->current_password, $user->password)) {
            return back()->withErrors([
                'current_password' => 'Your current password is incorrect.',
            ]);
        }

        $user->update([
            'password' => Hash::make($request->password),
        ]);

        return back()->with('success', 'Your login password has been updated securely.');
    }

    /**
     * Real-time notification poller endpoint scoped strictly to the authenticated Seller.
     */
    public function liveNotifications(Request $request): JsonResponse
    {
        $profile = $this->getSellerProfile();
        if (!$profile) {
            return response()->json(['error' => 'Seller profile not found.'], 404);
        }

        $sellerId = $profile->id;
        $sinceFulId = (int) $request->query('since_fulfillment_id', 0);
        $sinceRejId = (int) $request->query('since_rejected_id', 0);
        $sinceRepId = (int) $request->query('since_replacement_id', 0);
        $sincePayId = (int) $request->query('since_paid_settlement_id', 0);
        $sinceApprovedTs = (int) $request->query('since_approved_ts', 0);

        $latestFulId = (int) (OrderFulfillment::where('seller_id', $sellerId)->max('id') ?? 0);
        $latestRejId = (int) (Product::where('seller_id', $sellerId)->where('status', 'Rejected')->max('id') ?? 0);
        $latestRepId = (int) (OrderReplacement::whereHas('product', fn($q) => $q->where('seller_id', $sellerId))->max('id') ?? 0);
        $latestPayId = (int) (SellerSettlement::where('seller_id', $sellerId)->where('status', 'paid')->max('id') ?? 0);
        $maxApprovedAt = Product::where('seller_id', $sellerId)
            ->where('status', 'Active')
            ->whereNotNull('approved_at')
            ->max('approved_at');
        $latestApprovedTs = $maxApprovedAt ? (int) strtotime((string) $maxApprovedAt) : 0;

        $newOrders = [];
        if ($sinceFulId > 0 && $latestFulId > $sinceFulId) {
            $rawOrders = OrderFulfillment::where('seller_id', $sellerId)
                ->where('id', '>', $sinceFulId)
                ->with('order')
                ->latest('id')
                ->take(5)
                ->get();
            foreach ($rawOrders as $ful) {
                $newOrders[] = [
                    'id'               => $ful->id,
                    'sub_order_number' => $ful->sub_order_number,
                    'subtotal_fmt'     => '₹' . number_format((float) ($ful->subtotal_amount ?? 0), 2),
                    'customer_name'    => $ful->order?->shipping_name ?? 'Customer',
                    'city'             => $ful->order?->shipping_city ?? 'Bengaluru',
                    'created_at_human' => $ful->created_at?->diffForHumans() ?? 'Just now',
                    'url'              => route('seller.orders.show', $ful->id),
                ];
            }
        }

        $newRejections = [];
        if ($sinceRejId > 0 && $latestRejId > $sinceRejId) {
            $rawRej = Product::where('seller_id', $sellerId)
                ->where('status', 'Rejected')
                ->where('id', '>', $sinceRejId)
                ->latest('id')
                ->take(5)
                ->get();
            foreach ($rawRej as $prod) {
                $newRejections[] = [
                    'id'     => $prod->id,
                    'name'   => $prod->name,
                    'reason' => $prod->rejection_reason ?? 'Quality check feedback received.',
                    'url'    => route('seller.products.edit', $prod),
                ];
            }
        }

        $newReplacements = [];
        if ($sinceRepId > 0 && $latestRepId > $sinceRepId) {
            $rawReps = OrderReplacement::whereHas('product', fn($q) => $q->where('seller_id', $sellerId))
                ->where('id', '>', $sinceRepId)
                ->with('product')
                ->latest('id')
                ->take(5)
                ->get();
            foreach ($rawReps as $rep) {
                $newReplacements[] = [
                    'id'           => $rep->id,
                    'product_name' => $rep->product?->name ?? 'Product',
                    'reason'       => $rep->reason ?? 'Replacement requested',
                    'url'          => route('seller.replacements.index'),
                ];
            }
        }

        $newPayouts = [];
        if ($sincePayId > 0 && $latestPayId > $sincePayId) {
            $rawPaid = SellerSettlement::where('seller_id', $sellerId)
                ->where('status', 'paid')
                ->where('id', '>', $sincePayId)
                ->latest('id')
                ->take(5)
                ->get();
            foreach ($rawPaid as $settle) {
                $newPayouts[] = [
                    'id'              => $settle->id,
                    'net_payable_fmt' => '₹' . number_format($settle->net_payable, 2),
                    'utr'             => $settle->payout_reference_id ?? 'Processed',
                    'url'             => route('seller.settlements.index'),
                ];
            }
        }

        $newApprovals = [];
        if ($sinceApprovedTs > 0 && $latestApprovedTs > $sinceApprovedTs) {
            $sinceDate = \Carbon\Carbon::createFromTimestamp($sinceApprovedTs);
            $rawApproved = Product::where('seller_id', $sellerId)
                ->where('status', 'Active')
                ->where('approved_at', '>', $sinceDate)
                ->latest('approved_at')
                ->take(5)
                ->get();
            foreach ($rawApproved as $prod) {
                $newApprovals[] = [
                    'id'   => $prod->id,
                    'name' => $prod->name,
                    'sku'  => $prod->sku,
                    'url'  => route('seller.products.edit', $prod),
                ];
            }
        }

        $pendingPackCount = OrderFulfillment::where('seller_id', $sellerId)
            ->where('seller_status', 'pending_pack')
            ->count();
        $rejectedProductsCount = Product::where('seller_id', $sellerId)
            ->where('status', 'Rejected')
            ->count();
        $openReplacementsCount = OrderReplacement::whereHas('product', fn($q) => $q->where('seller_id', $sellerId))
            ->whereIn('status', ['requested', 'approved', 'pickup_assigned', 'picked_up'])
            ->count();
        $readyPayoutsCount = SellerSettlement::where('seller_id', $sellerId)
            ->where('status', 'ready_for_payout')
            ->count();

        $feed = [];
        foreach (OrderFulfillment::where('seller_id', $sellerId)->where('seller_status', 'pending_pack')->with('order')->latest()->take(3)->get() as $f) {
            $feed[] = [
                'kind'  => 'order',
                'title' => "Pack Order {$f->sub_order_number}",
                'sub'   => ($f->order?->shipping_name ?? 'Customer') . ' • ₹' . number_format((float) ($f->subtotal_amount ?? 0), 2),
                'time'  => $f->created_at?->diffForHumans() ?? '',
                'url'   => route('seller.orders.show', $f->id),
            ];
        }
        foreach (Product::where('seller_id', $sellerId)->where('status', 'Rejected')->latest('updated_at')->take(2)->get() as $p) {
            $feed[] = [
                'kind'  => 'rejected',
                'title' => "Fix Product: {$p->name}",
                'sub'   => $p->rejection_reason ?: 'Review feedback requires update',
                'time'  => $p->updated_at?->diffForHumans() ?? '',
                'url'   => route('seller.products.edit', $p),
            ];
        }
        foreach (OrderReplacement::whereHas('product', fn($q) => $q->where('seller_id', $sellerId))->whereIn('status', ['requested', 'approved', 'pickup_assigned', 'picked_up'])->with('product')->latest()->take(2)->get() as $r) {
            $feed[] = [
                'kind'  => 'replacement',
                'title' => "Replacement: " . ($r->product?->name ?? 'Item'),
                'sub'   => ucfirst(str_replace('_', ' ', $r->status)),
                'time'  => $r->created_at?->diffForHumans() ?? '',
                'url'   => route('seller.replacements.index'),
            ];
        }

        return response()->json([
            'latest_fulfillment_id'     => $latestFulId,
            'latest_rejected_id'        => $latestRejId,
            'latest_replacement_id'     => $latestRepId,
            'latest_paid_settlement_id' => $latestPayId,
            'latest_approved_ts'        => $latestApprovedTs,
            'new_orders'                => $newOrders,
            'new_rejections'            => $newRejections,
            'new_approvals'             => $newApprovals,
            'new_replacements'          => $newReplacements,
            'new_payouts'               => $newPayouts,
            'counts' => [
                'pending_pack'      => $pendingPackCount,
                'rejected_products' => $rejectedProductsCount,
                'open_replacements' => $openReplacementsCount,
                'ready_payouts'     => $readyPayoutsCount,
                'total_alerts'      => $pendingPackCount + $rejectedProductsCount + $openReplacementsCount,
            ],
            'feed' => array_slice($feed, 0, 6),
        ]);
    }
}
