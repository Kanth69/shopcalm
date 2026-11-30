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
     * Update seller profile display and pickup settings.
     */
    public function updateProfile(Request $request): RedirectResponse
    {
        $profile = $this->getSellerProfile();

        $request->validate([
            'shop_name'             => ['required', 'string', 'max:200'],
            'about_shop'            => ['nullable', 'string', 'max:1000'],
            'pickup_contact_person' => ['required', 'string', 'max:150'],
            'pickup_mobile'         => ['required', 'string', 'max:20'],
            'pickup_address_line1'  => ['required', 'string', 'max:255'],
            'pickup_city'           => ['required', 'string', 'max:100'],
            'pickup_state'          => ['required', 'string', 'max:100'],
            'pickup_pincode'        => ['required', 'string', 'max:10'],
            'logo'                  => ['nullable', 'image', 'mimes:jpg,jpeg,png', 'max:2048'],
            'banner'                => ['nullable', 'image', 'mimes:jpg,jpeg,png', 'max:4096'],
        ]);

        $data = [
            'shop_name'             => $request->shop_name,
            'about_shop'            => $request->about_shop,
            'pickup_contact_person' => $request->pickup_contact_person,
            'pickup_mobile'         => $request->pickup_mobile,
            'pickup_address_line1'  => $request->pickup_address_line1,
            'pickup_address_line2'  => $request->pickup_address_line2,
            'pickup_city'           => $request->pickup_city,
            'pickup_state'          => $request->pickup_state,
            'pickup_pincode'        => $request->pickup_pincode,
        ];

        if ($request->hasFile('logo')) {
            $data['logo'] = $request->file('logo')->store('seller_media/logos', 'public');
        }

        if ($request->hasFile('banner')) {
            $data['banner'] = $request->file('banner')->store('seller_media/banners', 'public');
        }

        $profile->update($data);

        return back()->with('success', 'Your seller shop profile has been updated successfully.');
    }
}
