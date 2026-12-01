<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Category;
use App\Models\SellerProfile;
use App\Models\SellerSettlement;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;
use Illuminate\View\View;

class SellerManagementController extends Controller
{
    protected function getAdminUser()
    {
        return auth('admin')->user() ?? auth()->user();
    }

    /**
     * Display seller applications and active partners queue.
     */
    public function index(Request $request): View
    {
        $query = SellerProfile::with(['user', 'category', 'approvedBy']);

        // Search
        if ($request->filled('search')) {
            $search = trim($request->search);
            $query->where(function ($q) use ($search) {
                $q->where('shop_name', 'like', "%{$search}%")
                  ->orWhere('legal_business_name', 'like', "%{$search}%")
                  ->orWhere('pickup_city', 'like', "%{$search}%")
                  ->orWhere('pickup_pincode', 'like', "%{$search}%")
                  ->orWhereHas('user', function ($uq) use ($search) {
                      $uq->where('name', 'like', "%{$search}%")
                         ->orWhere('mobile_number', 'like', "%{$search}%")
                         ->orWhere('email', 'like', "%{$search}%");
                  });
            });
        }

        // Status Filter
        if ($request->filled('status')) {
            $query->where('status', $request->status);
        }

        $sellers = $query->latest()->paginate(15)->withQueryString();

        $totalCount = SellerProfile::count();
        $pendingCount = SellerProfile::where('status', 'pending_approval')->count();
        $approvedCount = SellerProfile::where('status', 'approved')->count();
        $rejectedCount = SellerProfile::where('status', 'rejected')->count();
        $suspendedCount = SellerProfile::where('status', 'suspended')->count();
        $categories = Category::where('status', 'Active')->orderBy('name')->get();

        return view('admin.sellers.index', compact(
            'sellers',
            'totalCount',
            'pendingCount',
            'approvedCount',
            'rejectedCount',
            'suspendedCount',
            'categories'
        ));
    }

    /**
     * Show detailed seller profile dossier.
     */
    public function show(SellerProfile $seller): View
    {
        $seller->load(['user', 'category', 'approvedBy', 'products']);
        return view('admin.sellers.show', compact('seller'));
    }

    /**
     * Direct onboard / invite an outbound seller with One-Click Setup Link.
     */
    public function invite(Request $request): RedirectResponse
    {
        $request->validate([
            'name'                => ['required', 'string', 'max:150'],
            'mobile_number'       => ['required', 'string', 'max:20', 'unique:users,mobile_number'],
            'email'               => ['required', 'email', 'max:190', 'unique:users,email'],
            'shop_name'           => ['required', 'string', 'max:200'],
            'legal_business_name' => ['nullable', 'string', 'max:200'],
            'category_id'         => ['nullable', 'exists:categories,id'],
            'pickup_city'         => ['required', 'string', 'max:100'],
            'pickup_pincode'      => ['required', 'string', 'max:10'],
            'custom_commission_percentage' => ['nullable', 'numeric', 'min:0', 'max:50'],
            'temp_password'       => ['nullable', 'string', 'min:8'],
        ]);

        $password = $request->filled('temp_password') ? $request->temp_password : Str::random(10);
        $adminUser = $this->getAdminUser();

        $user = User::create([
            'name'               => $request->name,
            'email'              => $request->email,
            'mobile_number'      => $request->mobile_number,
            'password'           => Hash::make($password),
            'role_id'            => User::ROLE_SELLER,
            'status'             => 'Active',
            'mobile_verified_at' => now(),
        ]);

        $profile = SellerProfile::create([
            'user_id'                      => $user->id,
            'legal_business_name'          => $request->legal_business_name ?: $request->shop_name,
            'shop_name'                    => $request->shop_name,
            'category_id'                  => $request->category_id,
            'pickup_contact_person'        => $request->name,
            'pickup_mobile'                => $request->mobile_number,
            'pickup_city'                  => $request->pickup_city,
            'pickup_state'                 => 'Karnataka',
            'pickup_pincode'               => $request->pickup_pincode,
            'custom_commission_percentage' => $request->custom_commission_percentage,
            'status'                       => 'approved', // Pre-approved Stage 1
            'approved_by'                  => $adminUser?->id,
            'approved_at'                  => now(),
            'payout_cycle_days'            => 7,
        ]);

        $profile->generateSetupToken(7);

        return redirect()->route('admin.sellers.show', $profile)->with('toast', [
            'type'    => 'success',
            'title'   => 'Seller Onboarded',
            'message' => "Seller '{$profile->shop_name}' pre-approved! Share the One-Click Setup Link below via WhatsApp or Email.",
        ]);
    }

    /**
     * Approve Stage 1 seller application & generate Stage 2 setup link if KYC is pending.
     */
    public function approve(Request $request, SellerProfile $seller): RedirectResponse
    {
        $adminUser = $this->getAdminUser();

        $updateData = [
            'status'           => 'approved',
            'approved_by'      => $adminUser?->id,
            'approved_at'      => now(),
            'rejection_reason' => null,
        ];

        if ($request->filled('custom_commission_percentage')) {
            $updateData['custom_commission_percentage'] = (float) $request->custom_commission_percentage;
        }

        $seller->update($updateData);

        if (!$seller->hasCompletedKyc() && empty($seller->setup_token)) {
            $seller->generateSetupToken(7);
        }

        return back()->with('toast', [
            'type'    => 'success',
            'title'   => 'Seller Approved',
            'message' => "Merchant partner '{$seller->shop_name}' is approved! Share their Setup Link if Stage 2 KYC is pending.",
        ]);
    }

    /**
     * Generate a fresh One-Click Setup Link for the seller.
     */
    public function generateSetupLink(SellerProfile $seller): RedirectResponse
    {
        $seller->generateSetupToken(7);

        return back()->with('toast', [
            'type'    => 'success',
            'title'   => 'Setup Link Ready',
            'message' => "Fresh 7-day One-Click Setup Link generated for '{$seller->shop_name}'.",
        ]);
    }

    /**
     * Verify Stage 2 Bank, PAN & optional GST details.
     */
    public function verifyKyc(SellerProfile $seller): RedirectResponse
    {
        if (!$seller->hasCompletedKyc()) {
            return back()->with('toast', [
                'type'    => 'error',
                'title'   => 'KYC Incomplete',
                'message' => 'Seller has not submitted Pickup Address, Bank Account, and PAN details yet.',
            ]);
        }

        $seller->update([
            'is_bank_verified' => true,
            'is_gst_verified'  => !empty($seller->gstin),
            'kyc_submitted_at' => $seller->kyc_submitted_at ?? now(),
        ]);

        return back()->with('toast', [
            'type'    => 'success',
            'title'   => 'KYC & Bank Verified',
            'message' => "Bank and KYC compliance marked as verified for '{$seller->shop_name}'.",
        ]);
    }

    /**
     * Reject seller application with mandatory reason.
     */
    public function reject(Request $request, SellerProfile $seller): RedirectResponse
    {
        $request->validate([
            'rejection_reason' => ['required', 'string', 'min:5', 'max:1000'],
        ], [
            'rejection_reason.required' => 'Please provide a clear reason for rejecting or requesting updates from this seller.',
        ]);

        $seller->update([
            'status'           => 'rejected',
            'rejection_reason' => $request->rejection_reason,
        ]);

        return back()->with('toast', [
            'type'    => 'info',
            'title'   => 'Seller Rejected',
            'message' => "Application for '{$seller->shop_name}' has been marked as rejected with feedback sent to the merchant.",
        ]);
    }

    /**
     * Suspend seller partner account.
     */
    public function suspend(Request $request, SellerProfile $seller): RedirectResponse
    {
        $request->validate([
            'suspended_reason' => ['required', 'string', 'min:5', 'max:1000'],
        ]);

        $seller->update([
            'status'           => 'suspended',
            'suspended_reason' => $request->suspended_reason,
        ]);

        // Delist active products
        $seller->products()->where('status', 'Active')->update(['status' => 'Inactive']);

        return back()->with('toast', [
            'type'    => 'warning',
            'title'   => 'Seller Suspended',
            'message' => "Merchant partner '{$seller->shop_name}' has been suspended and products delisted.",
        ]);
    }

    /**
     * Re-activate suspended seller partner.
     */
    public function reactivate(SellerProfile $seller): RedirectResponse
    {
        $adminUser = $this->getAdminUser();

        $seller->update([
            'status'           => 'approved',
            'suspended_reason' => null,
            'approved_by'      => $adminUser?->id,
            'approved_at'      => now(),
        ]);

        return back()->with('toast', [
            'type'    => 'success',
            'title'   => 'Seller Re-Activated',
            'message' => "Merchant partner '{$seller->shop_name}' is now restored and active.",
        ]);
    }

    /**
     * View Seller Commission & Weekly Payouts Queue.
     */
    public function settlements(Request $request): View
    {
        $query = SellerSettlement::with(['seller', 'order', 'orderItem', 'processedBy']);

        if ($request->filled('status')) {
            $query->where('status', $request->status);
        }

        if ($request->filled('seller_id')) {
            $query->where('seller_id', (int) $request->seller_id);
        }

        $settlements = $query->latest()->paginate(20)->withQueryString();
        $sellers = SellerProfile::where('status', 'approved')->orderBy('shop_name')->get();

        $totalCommission = SellerSettlement::sum('commission_amount');
        $readyPayoutTotal = SellerSettlement::where('status', 'ready_for_payout')->sum('net_payable');
        $returnWindowTotal = SellerSettlement::where('status', 'pending_return_window')->sum('net_payable');
        $paidOutTotal = SellerSettlement::where('status', 'paid')->sum('net_payable');

        return view('admin.sellers.settlements', compact(
            'settlements',
            'sellers',
            'totalCommission',
            'readyPayoutTotal',
            'returnWindowTotal',
            'paidOutTotal'
        ));
    }

    /**
     * Move eligible settlements past replacement window into Ready for Payout.
     */
    public function releaseReturnWindowSettlements(): RedirectResponse
    {
        $pending = SellerSettlement::with('seller')->where('status', 'pending_return_window')->get();
        $released = 0;

        foreach ($pending as $settle) {
            $cycleDays = $settle->seller?->payout_cycle_days ?? 7;
            if ($settle->created_at->addDays($cycleDays)->lte(now())) {
                $settle->update(['status' => 'ready_for_payout']);
                $released++;
            }
        }

        return back()->with('toast', [
            'type'    => 'success',
            'title'   => 'Settlements Released',
            'message' => "{$released} settlement(s) cleared the return window and are Ready for Payout.",
        ]);
    }

    /**
     * Mark a SellerSettlement as Paid with Bank UTR Number.
     */
    public function markSettlementPaid(Request $request, SellerSettlement $settlement): RedirectResponse
    {
        $request->validate([
            'payout_reference_id' => ['required', 'string', 'max:100'],
            'payout_notes'        => ['nullable', 'string', 'max:500'],
        ]);

        $adminUser = $this->getAdminUser();

        $settlement->update([
            'status'              => 'paid',
            'payout_reference_id' => trim($request->payout_reference_id),
            'payout_notes'        => $request->payout_notes,
            'processed_by'        => $adminUser?->id,
            'paid_at'             => now(),
        ]);

        return back()->with('toast', [
            'type'    => 'success',
            'title'   => 'Payout Recorded',
            'message' => "Settlement for '{$settlement->seller->shop_name}' marked Paid (UTR: {$request->payout_reference_id}).",
        ]);
    }
}
