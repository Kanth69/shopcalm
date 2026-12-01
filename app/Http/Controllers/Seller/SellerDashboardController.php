<?php

namespace App\Http\Controllers\Seller;

use App\Http\Controllers\Controller;
use App\Models\OrderItem;
use App\Models\Product;
use App\Models\SellerSettlement;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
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
            $data['logo'] = $request->file('logo')->store('seller_media/logos', 'public');
        }
        if ($request->hasFile('banner')) {
            $data['banner'] = $request->file('banner')->store('seller_media/banners', 'public');
        }
        if ($request->hasFile('gst_certificate_file')) {
            $data['gst_certificate_file'] = $request->file('gst_certificate_file')->store('seller_docs/gst', 'public');
        }
        if ($request->hasFile('pan_card_file')) {
            $data['pan_card_file'] = $request->file('pan_card_file')->store('seller_docs/pan', 'public');
        }
        if ($request->hasFile('bank_cheque_file')) {
            $data['bank_cheque_file'] = $request->file('bank_cheque_file')->store('seller_docs/bank', 'public');
        }

        $profile->update($data);

        if ($profile->fresh()->hasCompletedKyc() && is_null($profile->kyc_submitted_at)) {
            $profile->update(['kyc_submitted_at' => now()]);
        }

        return back()->with('success', 'Your shop profile, pickup address, and payout KYC details have been saved!');
    }
}
