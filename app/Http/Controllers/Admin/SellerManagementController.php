<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Category;
use App\Models\SellerEnquiry;
use App\Models\SellerProfile;
use App\Models\SellerSettlement;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;
use Illuminate\View\View;

class SellerManagementController extends Controller
{
    protected function getAdminUser(): ?User
    {
        return auth('admin')->user() ?? auth()->user();
    }

    /**
     * Enforce Super Admin privileges for onboarding, admin assignment, suspension & payouts.
     */
    protected function requireSuperAdmin(): User
    {
        $user = $this->getAdminUser();
        if (!$user || !$user->isSuperAdmin()) {
            abort(403, 'Unauthorized. Only Super Admin can perform seller onboarding, admin assignment, or payout actions.');
        }

        return $user;
    }

    protected function getAdminManagers()
    {
        return User::whereIn('role_id', [User::ROLE_ADMIN, User::ROLE_SUPER_ADMIN])
            ->where('status', 'Active')
            ->orderBy('role_id')
            ->orderBy('name')
            ->get();
    }

    protected function validateAssignableAdminId($adminId): ?int
    {
        if (empty($adminId)) {
            return null;
        }

        $target = User::where('id', (int) $adminId)
            ->whereIn('role_id', [User::ROLE_ADMIN, User::ROLE_SUPER_ADMIN])
            ->where('status', 'Active')
            ->first();

        return $target?->id;
    }

    /**
     * Display seller applications and active partners queue (strictly scoped for Assigned Admins).
     */
    public function index(Request $request): View
    {
        $adminUser = $this->getAdminUser();
        $isSuperAdmin = (bool) $adminUser?->isSuperAdmin();

        $baseQuery = SellerProfile::visibleToAdmin($adminUser);
        $query = (clone $baseQuery)->with(['user', 'assignedAdmin', 'category', 'approvedBy']);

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

        // Super Admin: filter by Assigned Admin Manager
        if ($isSuperAdmin && $request->filled('assigned_admin_id')) {
            if ($request->assigned_admin_id === 'unassigned') {
                $query->whereNull('assigned_admin_id');
            } else {
                $query->where('assigned_admin_id', (int) $request->assigned_admin_id);
            }
        }

        $sellers = $query->latest()->paginate(15)->withQueryString();

        $totalCount = (clone $baseQuery)->count();
        $pendingCount = (clone $baseQuery)->where('status', 'pending_approval')->count();
        $approvedCount = (clone $baseQuery)->where('status', 'approved')->count();
        $rejectedCount = (clone $baseQuery)->where('status', 'rejected')->count();
        $suspendedCount = (clone $baseQuery)->where('status', 'suspended')->count();
        $categories = Category::where('status', 'Active')->orderBy('name')->get();
        $adminManagers = $isSuperAdmin ? $this->getAdminManagers() : collect();
        $newEnquiriesCount = $isSuperAdmin ? SellerEnquiry::where('status', 'new')->count() : 0;

        return view('admin.sellers.index', compact(
            'sellers',
            'totalCount',
            'pendingCount',
            'approvedCount',
            'rejectedCount',
            'suspendedCount',
            'categories',
            'isSuperAdmin',
            'adminManagers',
            'newEnquiriesCount'
        ));
    }

    /**
     * Show detailed seller profile dossier (strictly blocked if assigned to another Admin).
     */
    public function show(SellerProfile $seller): View
    {
        $adminUser = $this->getAdminUser();
        if (!$seller->isAccessibleByAdmin($adminUser)) {
            abort(403, 'Unauthorized. This seller is assigned to another Account Manager.');
        }

        $isSuperAdmin = (bool) $adminUser?->isSuperAdmin();
        $adminManagers = $isSuperAdmin ? $this->getAdminManagers() : collect();
        $allBrands = $isSuperAdmin ? \App\Models\Brand::where('status', 1)->orderBy('name')->get() : collect();

        $seller->load(['user', 'assignedAdmin', 'category', 'approvedBy', 'products', 'authorizedBrands']);

        return view('admin.sellers.show', compact('seller', 'isSuperAdmin', 'adminManagers', 'allBrands'));
    }

    /**
     * Partner Onboarding Enquiries Queue (Super Admin Only).
     */
    public function enquiries(Request $request): View
    {
        $this->requireSuperAdmin();

        $query = SellerEnquiry::with(['category', 'convertedSeller.assignedAdmin', 'handledBy']);

        if ($request->filled('status')) {
            $query->where('status', $request->status);
        }

        $enquiries = $query->latest()->paginate(15)->withQueryString();
        $newCount = SellerEnquiry::where('status', 'new')->count();
        $convertedCount = SellerEnquiry::where('status', 'converted')->count();
        $closedCount = SellerEnquiry::where('status', 'closed')->count();
        $adminManagers = $this->getAdminManagers();
        $categories = Category::where('status', 'Active')->orderBy('name')->get();

        return view('admin.sellers.enquiries', compact(
            'enquiries',
            'newCount',
            'convertedCount',
            'closedCount',
            'adminManagers',
            'categories'
        ));
    }

    /**
     * Convert a Partner Enquiry lead into a Seller Account + Setup Link & Assign Admin (Super Admin Only).
     */
    public function convertEnquiry(Request $request, SellerEnquiry $enquiry): RedirectResponse
    {
        $superAdmin = $this->requireSuperAdmin();

        if ($enquiry->status === 'converted' && $enquiry->converted_seller_id) {
            return redirect()->route('admin.sellers.show', $enquiry->converted_seller_id);
        }

        $request->validate([
            'assigned_admin_id'            => ['nullable', 'exists:users,id'],
            'custom_commission_percentage' => ['nullable', 'numeric', 'min:0', 'max:50'],
        ]);

        if (User::where('mobile_number', $enquiry->mobile_number)->exists()) {
            return back()->with('toast', [
                'type'    => 'error',
                'title'   => 'Mobile Already Registered',
                'message' => "A user with mobile {$enquiry->mobile_number} already exists.",
            ]);
        }

        if (User::where('email', $enquiry->email)->exists()) {
            return back()->with('toast', [
                'type'    => 'error',
                'title'   => 'Email Already Registered',
                'message' => "A user with email {$enquiry->email} already exists.",
            ]);
        }

        $assignedAdminId = $this->validateAssignableAdminId($request->input('assigned_admin_id'));

        $profile = DB::transaction(function () use ($enquiry, $superAdmin, $assignedAdminId, $request) {
            $user = User::create([
                'name'               => $enquiry->name,
                'email'              => $enquiry->email,
                'mobile_number'      => $enquiry->mobile_number,
                'password'           => Hash::make(Str::random(12)),
                'role_id'            => User::ROLE_SELLER,
                'status'             => 'Active',
                'mobile_verified_at' => now(),
            ]);

            $profile = SellerProfile::create([
                'user_id'                      => $user->id,
                'assigned_admin_id'            => $assignedAdminId,
                'legal_business_name'          => $enquiry->shop_name,
                'shop_name'                    => $enquiry->shop_name,
                'category_id'                  => $enquiry->category_id,
                'pickup_contact_person'        => $enquiry->name,
                'pickup_mobile'                => $enquiry->mobile_number,
                'pickup_city'                  => $enquiry->city ?: 'Bengaluru',
                'pickup_state'                 => 'Karnataka',
                'pickup_pincode'               => $enquiry->pincode,
                'custom_commission_percentage' => $request->filled('custom_commission_percentage')
                    ? (float) $request->custom_commission_percentage
                    : null,
                'status'                       => 'approved',
                'approved_by'                  => $superAdmin->id,
                'approved_at'                  => now(),
                'payout_cycle_days'            => 7,
            ]);

            $profile->generateSetupToken(7);

            $enquiry->update([
                'status'              => 'converted',
                'converted_seller_id' => $profile->id,
                'handled_by'          => $superAdmin->id,
            ]);

            return $profile;
        });

        return redirect()->route('admin.sellers.show', $profile)->with('toast', [
            'type'    => 'success',
            'title'   => 'Enquiry Converted to Seller',
            'message' => "Seller '{$profile->shop_name}' created & pre-approved! Share the Setup Link below.",
        ]);
    }

    /**
     * Close / Archive a Partner Enquiry without onboarding (Super Admin Only).
     */
    public function closeEnquiry(SellerEnquiry $enquiry): RedirectResponse
    {
        $superAdmin = $this->requireSuperAdmin();

        $enquiry->update([
            'status'     => 'closed',
            'handled_by' => $superAdmin->id,
        ]);

        return back()->with('toast', [
            'type'    => 'info',
            'title'   => 'Enquiry Closed',
            'message' => "Enquiry from '{$enquiry->shop_name}' has been marked as closed.",
        ]);
    }

    /**
     * Direct onboard / create a seller with One-Click Setup Link & Admin assignment (Super Admin Only).
     */
    public function invite(Request $request): RedirectResponse
    {
        $superAdmin = $this->requireSuperAdmin();

        $request->validate([
            'name'                         => ['required', 'string', 'max:150'],
            'mobile_number'                => ['required', 'string', 'max:20', 'unique:users,mobile_number'],
            'email'                        => ['required', 'email', 'max:190', 'unique:users,email'],
            'shop_name'                    => ['required', 'string', 'max:200'],
            'legal_business_name'          => ['nullable', 'string', 'max:200'],
            'category_id'                  => ['nullable', 'exists:categories,id'],
            'assigned_admin_id'            => ['nullable', 'exists:users,id'],
            'pickup_city'                  => ['required', 'string', 'max:100'],
            'pickup_pincode'               => ['required', 'string', 'max:10'],
            'custom_commission_percentage' => ['nullable', 'numeric', 'min:0', 'max:50'],
            'temp_password'                => ['nullable', 'string', 'min:8'],
        ]);

        $password = $request->filled('temp_password') ? $request->temp_password : Str::random(10);
        $assignedAdminId = $this->validateAssignableAdminId($request->input('assigned_admin_id'));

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
            'assigned_admin_id'            => $assignedAdminId,
            'legal_business_name'          => $request->legal_business_name ?: $request->shop_name,
            'shop_name'                    => $request->shop_name,
            'category_id'                  => $request->category_id,
            'pickup_contact_person'        => $request->name,
            'pickup_mobile'                => $request->mobile_number,
            'pickup_city'                  => $request->pickup_city,
            'pickup_state'                 => 'Karnataka',
            'pickup_pincode'               => $request->pickup_pincode,
            'custom_commission_percentage' => $request->custom_commission_percentage,
            'status'                       => 'approved',
            'approved_by'                  => $superAdmin->id,
            'approved_at'                  => now(),
            'payout_cycle_days'            => 7,
        ]);

        $profile->generateSetupToken(7);

        return redirect()->route('admin.sellers.show', $profile)->with('toast', [
            'type'    => 'success',
            'title'   => 'Seller Onboarded',
            'message' => "Seller '{$profile->shop_name}' pre-approved! Share the One-Click Setup Link below.",
        ]);
    }

    /**
     * Assign or Re-Assign an Account Manager Admin to a Seller (Super Admin Only).
     */
    public function assignAdmin(Request $request, SellerProfile $seller): RedirectResponse
    {
        $this->requireSuperAdmin();

        $request->validate([
            'assigned_admin_id' => ['nullable', 'exists:users,id'],
        ]);

        $assignedAdminId = $this->validateAssignableAdminId($request->input('assigned_admin_id'));
        $seller->update(['assigned_admin_id' => $assignedAdminId]);

        $adminName = $seller->fresh()->assignedAdmin?->name ?? 'Unassigned (Super Admin Direct)';

        return back()->with('toast', [
            'type'    => 'success',
            'title'   => 'Account Manager Updated',
            'message' => "Seller '{$seller->shop_name}' is now assigned to: {$adminName}.",
        ]);
    }

    /**
     * Bulk Reassign all sellers from one Admin Manager to another (Super Admin Only).
     */
    public function bulkReassign(Request $request): RedirectResponse
    {
        $this->requireSuperAdmin();

        $request->validate([
            'from_admin_id' => ['required', 'string'],
            'to_admin_id'   => ['nullable', 'exists:users,id'],
        ]);

        $toAdminId = $this->validateAssignableAdminId($request->input('to_admin_id'));

        $query = SellerProfile::query();
        if ($request->from_admin_id === 'unassigned') {
            $query->whereNull('assigned_admin_id');
        } else {
            $query->where('assigned_admin_id', (int) $request->from_admin_id);
        }

        $count = $query->update(['assigned_admin_id' => $toAdminId]);

        return back()->with('toast', [
            'type'    => 'success',
            'title'   => 'Sellers Reassigned',
            'message' => "{$count} seller(s) reassigned cleanly.",
        ]);
    }

    /**
     * Approve Stage 1 seller application & generate Stage 2 setup link (Super Admin Only).
     */
    public function approve(Request $request, SellerProfile $seller): RedirectResponse
    {
        $superAdmin = $this->requireSuperAdmin();

        $updateData = [
            'status'           => 'approved',
            'approved_by'      => $superAdmin->id,
            'approved_at'      => now(),
            'rejection_reason' => null,
        ];

        if ($request->filled('custom_commission_percentage')) {
            $updateData['custom_commission_percentage'] = (float) $request->custom_commission_percentage;
        }
        if ($request->has('assigned_admin_id')) {
            $updateData['assigned_admin_id'] = $this->validateAssignableAdminId($request->input('assigned_admin_id'));
        }

        $seller->update($updateData);

        if (!$seller->hasCompletedKyc() && empty($seller->setup_token)) {
            $seller->generateSetupToken(7);
        }

        return back()->with('toast', [
            'type'    => 'success',
            'title'   => 'Seller Approved',
            'message' => "Merchant partner '{$seller->shop_name}' is approved!",
        ]);
    }

    /**
     * Generate a fresh One-Click Setup Link for the seller (Super Admin Only).
     */
    public function generateSetupLink(SellerProfile $seller): RedirectResponse
    {
        $this->requireSuperAdmin();
        $seller->generateSetupToken(7);

        return back()->with('toast', [
            'type'    => 'success',
            'title'   => 'Setup Link Ready',
            'message' => "Fresh 7-day One-Click Setup Link generated for '{$seller->shop_name}'.",
        ]);
    }

    /**
     * Verify Stage 2 Bank, PAN & optional GST details (Super Admin Only).
     */
    public function verifyKyc(SellerProfile $seller): RedirectResponse
    {
        $this->requireSuperAdmin();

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
     * Reject seller application with mandatory reason (Super Admin Only).
     */
    public function reject(Request $request, SellerProfile $seller): RedirectResponse
    {
        $this->requireSuperAdmin();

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
            'message' => "Application for '{$seller->shop_name}' has been marked as rejected.",
        ]);
    }

    /**
     * Suspend seller partner account (Super Admin Only).
     */
    public function suspend(Request $request, SellerProfile $seller): RedirectResponse
    {
        $this->requireSuperAdmin();

        $request->validate([
            'suspended_reason' => ['required', 'string', 'min:5', 'max:1000'],
        ]);

        $seller->update([
            'status'           => 'suspended',
            'suspended_reason' => $request->suspended_reason,
        ]);

        $seller->products()->where('status', 'Active')->update(['status' => 'Inactive']);

        return back()->with('toast', [
            'type'    => 'warning',
            'title'   => 'Seller Suspended',
            'message' => "Merchant partner '{$seller->shop_name}' has been suspended and products delisted.",
        ]);
    }

    /**
     * Re-activate suspended seller partner (Super Admin Only).
     */
    public function reactivate(SellerProfile $seller): RedirectResponse
    {
        $superAdmin = $this->requireSuperAdmin();

        $seller->update([
            'status'           => 'approved',
            'suspended_reason' => null,
            'approved_by'      => $superAdmin->id,
            'approved_at'      => now(),
        ]);

        return back()->with('toast', [
            'type'    => 'success',
            'title'   => 'Seller Re-Activated',
            'message' => "Merchant partner '{$seller->shop_name}' is now restored and active.",
        ]);
    }

    /**
     * Update seller-specific custom platform commission percentage (Super Admin Only).
     */
    public function updateCommission(Request $request, SellerProfile $seller): RedirectResponse
    {
        $this->requireSuperAdmin();

        $validated = $request->validate([
            'custom_commission_percentage' => ['nullable', 'numeric', 'min:0', 'max:50'],
        ]);

        $rate = $request->filled('custom_commission_percentage')
            ? round((float) $validated['custom_commission_percentage'], 2)
            : null;

        $seller->update([
            'custom_commission_percentage' => $rate,
        ]);

        $effective = $seller->fresh()->getEffectiveCommissionPercentage();

        return back()->with('toast', [
            'type'    => 'success',
            'title'   => 'Commission Updated',
            'message' => "Platform commission for '{$seller->shop_name}' set to {$effective}%.",
        ]);
    }

    /**
     * Whitelist authorized global brands for a 3P seller (Super Admin Only).
     */
    public function updateAuthorizedBrands(Request $request, SellerProfile $seller): RedirectResponse
    {
        $this->requireSuperAdmin();

        $validated = $request->validate([
            'brand_ids'   => ['nullable', 'array'],
            'brand_ids.*' => ['integer', 'exists:brands,id'],
        ]);

        $brandIds = collect($validated['brand_ids'] ?? [])->map(fn($id) => (int) $id)->unique()->values()->all();
        $seller->authorizedBrands()->sync($brandIds);

        $count = count($brandIds);

        return back()->with('toast', [
            'type'    => 'success',
            'title'   => 'Authorized Brands Updated',
            'message' => $count > 0
                ? "'{$seller->shop_name}' is now authorized to list under {$count} global brand(s)."
                : "'{$seller->shop_name}' is set to Own Shop / Generic only (0 third-party brands).",
        ]);
    }

    /**
     * View Seller Commission & Payouts Queue (Scoped Read-Only for Assigned Admin, Full Control for Super Admin).
     */
    public function settlements(Request $request)
    {
        $adminUser = $this->getAdminUser();
        $isSuperAdmin = (bool) $adminUser?->isSuperAdmin();

        $scopedBase = SellerSettlement::whereHas('seller', fn($sq) => $sq->visibleToAdmin($adminUser));
        $query = (clone $scopedBase)->with(['seller.assignedAdmin', 'order', 'orderItem', 'processedBy']);

        if ($request->filled('status')) {
            $query->where('status', $request->status);
        }

        if ($request->filled('seller_id')) {
            $query->where('seller_id', (int) $request->seller_id);
        }

        if ($isSuperAdmin && $request->filled('assigned_admin_id')) {
            if ($request->assigned_admin_id === 'unassigned') {
                $query->whereHas('seller', fn($sq) => $sq->whereNull('assigned_admin_id'));
            } else {
                $query->whereHas('seller', fn($sq) => $sq->where('assigned_admin_id', (int) $request->assigned_admin_id));
            }
        }

        if ($isSuperAdmin && $request->query('export') === 'csv') {
            $rows = (clone $query)->latest()->get();
            $filename = 'shopcalm_seller_payouts_' . now()->format('Y-m-d_His') . '.csv';
            return response()->streamDownload(function () use ($rows) {
                $out = fopen('php://output', 'w');
                fputcsv($out, ['Seller Shop', 'Account Manager', 'Bank Name', 'Account Number', 'IFSC', 'Order #', 'Item', 'Gross (INR)', 'Comm %', 'Commission (INR)', 'Net Payable (INR)', 'Status', 'UTR / Reference', 'Processed By', 'Paid At']);
                foreach ($rows as $row) {
                    fputcsv($out, [
                        $row->seller?->shop_name ?? 'Seller',
                        $row->seller?->assignedAdmin?->name ?? 'Unassigned',
                        $row->seller?->bank_name ?? '',
                        $row->seller?->bank_account_number ?? '',
                        $row->seller?->bank_ifsc_code ?? '',
                        $row->order?->order_number ?? ('#' . $row->order_id),
                        $row->orderItem?->product_name ?? 'Order Item',
                        $row->gross_amount,
                        $row->commission_percentage,
                        $row->commission_amount,
                        $row->net_payable,
                        $row->status,
                        $row->payout_reference_id ?? '',
                        $row->processedBy?->name ?? '',
                        $row->paid_at ? $row->paid_at->format('Y-m-d H:i:s') : '',
                    ]);
                }
                fclose($out);
            }, $filename, ['Content-Type' => 'text/csv']);
        }

        $settlements = $query->latest()->paginate(20)->withQueryString();
        $sellers = SellerProfile::visibleToAdmin($adminUser)->where('status', 'approved')->orderBy('shop_name')->get();
        $adminManagers = $isSuperAdmin ? $this->getAdminManagers() : collect();

        $totalCommission = (clone $scopedBase)->sum('commission_amount');
        $readyPayoutTotal = (clone $scopedBase)->where('status', 'ready_for_payout')->sum('net_payable');
        $returnWindowTotal = (clone $scopedBase)->where('status', 'pending_return_window')->sum('net_payable');
        $paidOutTotal = (clone $scopedBase)->where('status', 'paid')->sum('net_payable');

        return view('admin.sellers.settlements', compact(
            'settlements',
            'sellers',
            'adminManagers',
            'totalCommission',
            'readyPayoutTotal',
            'returnWindowTotal',
            'paidOutTotal',
            'isSuperAdmin'
        ));
    }

    /**
     * Move eligible settlements past replacement window into Ready for Payout (Super Admin Only).
     */
    public function releaseReturnWindowSettlements(): RedirectResponse
    {
        $this->requireSuperAdmin();

        $pending = SellerSettlement::with(['seller', 'order'])->where('status', 'pending_return_window')->get();
        $released = 0;

        foreach ($pending as $settle) {
            if ($settle->order && $settle->order->status === 'cancelled') {
                $settle->update([
                    'status'       => 'failed',
                    'payout_notes' => 'Auto-voided: parent order cancelled.',
                ]);
                continue;
            }

            if ($settle->order_item_id) {
                $hasOpenReplacement = \App\Models\OrderReplacement::where('order_item_id', $settle->order_item_id)
                    ->whereIn('status', ['requested', 'approved', 'pickup_assigned', 'picked_up'])
                    ->exists();
                if ($hasOpenReplacement) {
                    $settle->update([
                        'status'       => 'on_hold',
                        'payout_notes' => 'Placed on hold due to active replacement claim.',
                    ]);
                    continue;
                }
            }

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
     * Mark a SellerSettlement as Paid with Bank UTR Number (Super Admin Only).
     */
    public function markSettlementPaid(Request $request, SellerSettlement $settlement): RedirectResponse
    {
        $superAdmin = $this->requireSuperAdmin();

        $settlement->loadMissing('order');
        if ($settlement->order && $settlement->order->status === 'cancelled') {
            return back()->with('toast', [
                'type'    => 'error',
                'title'   => 'Order Cancelled',
                'message' => 'Cannot mark payout as Paid for a cancelled order.',
            ]);
        }

        if ($settlement->order_item_id) {
            $openRep = \App\Models\OrderReplacement::where('order_item_id', $settlement->order_item_id)
                ->whereIn('status', ['requested', 'approved', 'pickup_assigned', 'picked_up'])
                ->first();
            if ($openRep || $settlement->status === 'on_hold') {
                return back()->with('toast', [
                    'type'    => 'error',
                    'title'   => 'Payout On Hold',
                    'message' => 'Cannot pay settlement while a replacement dispute is open for this item.',
                ]);
            }
        }

        $request->validate([
            'payout_reference_id' => ['required', 'string', 'max:100'],
            'payout_notes'        => ['nullable', 'string', 'max:500'],
        ]);

        $settlement->update([
            'status'              => 'paid',
            'payout_reference_id' => trim($request->payout_reference_id),
            'payout_notes'        => $request->payout_notes,
            'processed_by'        => $superAdmin->id,
            'paid_at'             => now(),
        ]);

        return back()->with('toast', [
            'type'    => 'success',
            'title'   => 'Payout Recorded',
            'message' => "Settlement for '{$settlement->seller->shop_name}' marked Paid (UTR: {$request->payout_reference_id}).",
        ]);
    }
}
