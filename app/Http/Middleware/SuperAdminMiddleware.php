<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Symfony\Component\HttpFoundation\Response;

class SuperAdminMiddleware
{
    /**
     * Restrict route group strictly to ROLE_SUPER_ADMIN users.
     */
    public function handle(Request $request, Closure $next): Response
    {
        $user = Auth::guard('admin')->user() ?? Auth::user();

        if (!$user || !$user->isSuperAdmin()) {
            abort(403, 'Unauthorized. Super Admin privileges are required for this module.');
        }

        return $next($request);
    }
}
