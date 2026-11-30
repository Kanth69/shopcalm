<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;
use Illuminate\Support\Facades\Auth;

class SellerMiddleware
{
    /**
     * Handle an incoming request for the Seller Portal.
     */
    public function handle(Request $request, Closure $next, ?string $requiredStatus = 'approved'): Response
    {
        if (!Auth::guard('seller')->check()) {
            return redirect()->route('seller.login');
        }

        $user = Auth::guard('seller')->user();

        // Only Sellers and SuperAdmins/Admins are allowed
        if (!$user->isSeller() && !$user->isAdmin()) {
            Auth::guard('seller')->logout();
            return redirect()->route('seller.login')->withErrors(['email' => 'Unauthorized account. Please login with a seller account.']);
        }

        // SuperAdmin / Admin can bypass approval checks for auditing
        if ($user->isAdmin()) {
            return $next($request);
        }

        $profile = $user->sellerProfile;

        // If no seller profile exists yet, redirect to onboarding registration
        if (!$profile) {
            if (!$request->routeIs('seller.onboarding.*') && !$request->routeIs('seller.logout')) {
                return redirect()->route('seller.onboarding.form');
            }
            return $next($request);
        }

        // Status checks
        if ($profile->isSuspended()) {
            if (!$request->routeIs('seller.status') && !$request->routeIs('seller.logout')) {
                return redirect()->route('seller.status')->with('warning', 'Your seller account has been suspended. Please contact merchant support.');
            }
            return $next($request);
        }

        if ($profile->isPending()) {
            if (!$request->routeIs('seller.status') && !$request->routeIs('seller.logout')) {
                return redirect()->route('seller.status');
            }
            return $next($request);
        }

        if ($profile->isRejected()) {
            if (!$request->routeIs('seller.status') && !$request->routeIs('seller.re-submit') && !$request->routeIs('seller.logout')) {
                return redirect()->route('seller.status');
            }
            return $next($request);
        }

        // If approved and trying to visit status page, redirect to dashboard
        if ($profile->isApproved() && $request->routeIs('seller.status')) {
            return redirect()->route('seller.dashboard');
        }

        return $next($request);
    }
}
