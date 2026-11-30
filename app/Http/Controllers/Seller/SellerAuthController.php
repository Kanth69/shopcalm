<?php

namespace App\Http\Controllers\Seller;

use App\Http\Controllers\Controller;
use App\Models\Category;
use App\Models\SellerProfile;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Storage;
use Illuminate\View\View;

class SellerAuthController extends Controller
{
    /**
     * Show seller login page.
     */
    public function showLogin(): View|RedirectResponse
    {
        if (Auth::guard('seller')->check()) {
            $user = Auth::guard('seller')->user();
            if ($user->sellerProfile && $user->sellerProfile->isApproved()) {
                return redirect()->route('seller.dashboard');
            }
            return redirect()->route('seller.status');
        }

        return view('seller.auth.login');
    }

    /**
     * Authenticate seller.
     */
    public function login(Request $request): RedirectResponse
    {
        $request->validate([
            'login'    => ['required', 'string'],
            'password' => ['required', 'string'],
        ], [
            'login.required'    => 'Mobile number or email is required.',
            'password.required' => 'Password is required.',
        ]);

        $loginInput = trim($request->input('login'));
        $field = filter_var($loginInput, FILTER_VALIDATE_EMAIL) ? 'email' : 'mobile_number';
        $remember = $request->boolean('remember');

        $credentials = [
            $field     => $loginInput,
            'password' => $request->input('password'),
        ];

        if (!Auth::guard('seller')->attempt($credentials, $remember)) {
            return back()->withErrors([
                'login' => 'Invalid credentials. Please check your mobile/email and password.',
            ])->withInput($request->only('login', 'remember'));
        }

        $user = Auth::guard('seller')->user();

        if (!$user->isSeller() && !$user->isAdmin()) {
            Auth::guard('seller')->logout();
            return back()->withErrors([
                'login' => 'This account is not authorized as a seller partner.',
            ]);
        }

        if (in_array($user->status, ['Blocked', 'Deleted'])) {
            Auth::guard('seller')->logout();
            return back()->withErrors([
                'login' => 'Your account has been deactivated. Please contact merchant support.',
            ]);
        }

        $profile = $user->sellerProfile;
        if (!$profile || !$profile->isApproved()) {
            return redirect()->route('seller.status');
        }

        return redirect()->route('seller.dashboard')->with('success', 'Welcome back to ShopCalm Merchant Hub!');
    }

    /**
     * Logout seller.
     */
    public function logout(Request $request): RedirectResponse
    {
        Auth::guard('seller')->logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect()->route('seller.login')->with('info', 'You have been logged out securely.');
    }

    /**
     * Show Become a Seller registration page.
     */
    public function showRegister(): View|RedirectResponse
    {
        if (Auth::guard('seller')->check()) {
            return redirect()->route('seller.status');
        }

        $categories = Category::where('status', 'Active')->orderBy('name')->get();
        return view('seller.auth.register', compact('categories'));
    }

    /**
     * Process seller registration application.
     */
    public function register(Request $request): RedirectResponse
    {
        $request->validate([
            'name'                     => ['required', 'string', 'max:150'],
            'mobile_number'            => ['required', 'string', 'max:20', 'unique:users,mobile_number'],
            'email'                    => ['required', 'email', 'max:190', 'unique:users,email'],
            'password'                 => ['required', 'string', 'min:8', 'confirmed'],
            'shop_name'                => ['required', 'string', 'max:200'],
            'legal_business_name'      => ['required', 'string', 'max:200'],
            'business_type'            => ['required', 'string', 'in:proprietorship,partnership,pvt_ltd,individual'],
            'category_id'              => ['nullable', 'exists:categories,id'],
            'gstin'                    => ['nullable', 'string', 'max:20'],
            'pan_number'               => ['nullable', 'string', 'max:15'],
            'bank_account_holder_name' => ['required', 'string', 'max:200'],
            'bank_name'                => ['required', 'string', 'max:150'],
            'bank_account_number'      => ['required', 'string', 'max:50'],
            'bank_ifsc_code'           => ['required', 'string', 'max:20'],
            'pickup_contact_person'    => ['required', 'string', 'max:150'],
            'pickup_mobile'            => ['required', 'string', 'max:20'],
            'pickup_address_line1'     => ['required', 'string', 'max:255'],
            'pickup_city'              => ['required', 'string', 'max:100'],
            'pickup_state'             => ['required', 'string', 'max:100'],
            'pickup_pincode'           => ['required', 'string', 'max:10'],
            'gst_certificate_file'     => ['nullable', 'file', 'mimes:pdf,jpg,jpeg,png', 'max:5120'],
            'pan_card_file'            => ['nullable', 'file', 'mimes:pdf,jpg,jpeg,png', 'max:5120'],
            'bank_cheque_file'         => ['nullable', 'file', 'mimes:pdf,jpg,jpeg,png', 'max:5120'],
        ]);

        // Upload documents
        $gstPath = $request->hasFile('gst_certificate_file')
            ? $request->file('gst_certificate_file')->store('seller_docs/gst', 'public')
            : null;

        $panPath = $request->hasFile('pan_card_file')
            ? $request->file('pan_card_file')->store('seller_docs/pan', 'public')
            : null;

        $chequePath = $request->hasFile('bank_cheque_file')
            ? $request->file('bank_cheque_file')->store('seller_docs/bank', 'public')
            : null;

        // Create User
        $user = User::create([
            'name'               => $request->name,
            'email'              => $request->email,
            'mobile_number'      => $request->mobile_number,
            'password'           => Hash::make($request->password),
            'role_id'            => User::ROLE_SELLER,
            'status'             => 'Active',
            'mobile_verified_at' => now(),
        ]);

        // Create Seller Profile
        SellerProfile::create([
            'user_id'                  => $user->id,
            'legal_business_name'      => $request->legal_business_name,
            'shop_name'                => $request->shop_name,
            'business_type'            => $request->business_type,
            'category_id'              => $request->category_id,
            'gstin'                    => strtoupper(trim($request->gstin ?? '')),
            'pan_number'               => strtoupper(trim($request->pan_number ?? '')),
            'gst_certificate_file'     => $gstPath,
            'pan_card_file'            => $panPath,
            'bank_account_holder_name' => $request->bank_account_holder_name,
            'bank_name'                => $request->bank_name,
            'bank_account_number'      => $request->bank_account_number,
            'bank_ifsc_code'           => strtoupper(trim($request->bank_ifsc_code)),
            'bank_cheque_file'         => $chequePath,
            'pickup_contact_person'    => $request->pickup_contact_person,
            'pickup_mobile'            => $request->pickup_mobile,
            'pickup_address_line1'     => $request->pickup_address_line1,
            'pickup_address_line2'     => $request->pickup_address_line2,
            'pickup_city'              => $request->pickup_city,
            'pickup_state'             => $request->pickup_state,
            'pickup_pincode'           => $request->pickup_pincode,
            'status'                   => 'pending_approval',
            'payout_cycle_days'        => 7,
        ]);

        // Auto login
        Auth::guard('seller')->login($user);

        return redirect()->route('seller.status')->with('success', 'Your seller registration has been submitted successfully! Our merchant onboarding team will verify your details within 24 hours.');
    }

    /**
     * Show seller status page (Pending review, Rejected with reason, or Suspended).
     */
    public function showStatus(): View|RedirectResponse
    {
        $user = Auth::guard('seller')->user();
        if (!$user) {
            return redirect()->route('seller.login');
        }

        $profile = $user->sellerProfile;
        if (!$profile) {
            return redirect()->route('seller.register');
        }

        if ($profile->isApproved()) {
            return redirect()->route('seller.dashboard');
        }

        return view('seller.auth.status', compact('profile', 'user'));
    }

    /**
     * Handle re-submission when rejected.
     */
    public function resubmit(Request $request): RedirectResponse
    {
        $user = Auth::guard('seller')->user();
        $profile = $user->sellerProfile;

        if (!$profile || !$profile->isRejected()) {
            return redirect()->route('seller.status');
        }

        $request->validate([
            'shop_name'                => ['required', 'string', 'max:200'],
            'legal_business_name'      => ['required', 'string', 'max:200'],
            'bank_account_holder_name' => ['required', 'string', 'max:200'],
            'bank_name'                => ['required', 'string', 'max:150'],
            'bank_account_number'      => ['required', 'string', 'max:50'],
            'bank_ifsc_code'           => ['required', 'string', 'max:20'],
            'pickup_address_line1'     => ['required', 'string', 'max:255'],
            'pickup_city'              => ['required', 'string', 'max:100'],
            'pickup_state'             => ['required', 'string', 'max:100'],
            'pickup_pincode'           => ['required', 'string', 'max:10'],
            'gst_certificate_file'     => ['nullable', 'file', 'mimes:pdf,jpg,jpeg,png', 'max:5120'],
            'bank_cheque_file'         => ['nullable', 'file', 'mimes:pdf,jpg,jpeg,png', 'max:5120'],
        ]);

        $updateData = [
            'shop_name'                => $request->shop_name,
            'legal_business_name'      => $request->legal_business_name,
            'bank_account_holder_name' => $request->bank_account_holder_name,
            'bank_name'                => $request->bank_name,
            'bank_account_number'      => $request->bank_account_number,
            'bank_ifsc_code'           => strtoupper(trim($request->bank_ifsc_code)),
            'pickup_address_line1'     => $request->pickup_address_line1,
            'pickup_city'              => $request->pickup_city,
            'pickup_state'             => $request->pickup_state,
            'pickup_pincode'           => $request->pickup_pincode,
            'status'                   => 'pending_approval', // Reset back to pending approval!
        ];

        if ($request->hasFile('gst_certificate_file')) {
            $updateData['gst_certificate_file'] = $request->file('gst_certificate_file')->store('seller_docs/gst', 'public');
        }

        if ($request->hasFile('bank_cheque_file')) {
            $updateData['bank_cheque_file'] = $request->file('bank_cheque_file')->store('seller_docs/bank', 'public');
        }

        $profile->update($updateData);

        return redirect()->route('seller.status')->with('success', 'Your updated documents have been submitted for review. Our team will verify them shortly.');
    }
}
