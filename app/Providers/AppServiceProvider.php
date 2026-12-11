<?php

namespace App\Providers;

use App\Services\CartService;
use App\Services\SearchService;
use App\Models\User;
use App\Policies\UserPolicy;
use Illuminate\Cache\RateLimiting\Limit;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Facades\View;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     */
    public function register(): void
    {
        $this->app->singleton(SearchService::class, function ($app) {
            return new SearchService();
        });
        $this->app->singleton(CartService::class);
        $this->app->singleton(\App\Services\OfferService::class);
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        \Illuminate\Pagination\Paginator::useBootstrapFive();

        if ($this->app->environment('production') || config('app.env') === 'production') {
            \Illuminate\Support\Facades\URL::forceScheme('https');
        }

        // Define Rate Limiters for Auth & OTP protection (per-IP + per-phone/email)
        $extractAuthTarget = function (Request $request): string {
            $raw = $request->input('phone')
                ?? $request->input('mobile')
                ?? $request->input('email')
                ?? $request->input('identifier')
                ?? $request->input('login')
                ?? '';
            return strtolower(trim((string) $raw));
        };

        $throttleResponse = function (Request $request, string $message) {
            if ($request->expectsJson() || $request->is('api/*')) {
                return response()->json([
                    'success' => false,
                    'message' => $message,
                ], 429);
            }
            return back()->withInput($request->except('password', 'otp'))->withErrors(['rate_limit' => $message]);
        };

        RateLimiter::for('auth-otp-send', function (Request $request) use ($extractAuthTarget, $throttleResponse) {
            $target = $extractAuthTarget($request);
            $responder = fn (Request $req) => $throttleResponse($req, 'Too many OTP requests. Please wait a few minutes and try again.');

            $limits = [
                Limit::perMinute(6)->by('otp-ip:' . $request->ip())->response($responder),
            ];
            if ($target !== '') {
                $limits[] = Limit::perMinutes(10, 5)->by('otp-target:' . $target)->response($responder);
            }
            return $limits;
        });

        RateLimiter::for('auth-attempt', function (Request $request) use ($extractAuthTarget, $throttleResponse) {
            $target = $extractAuthTarget($request);
            $responder = fn (Request $req) => $throttleResponse($req, 'Too many attempts. Please wait a minute and try again.');

            return [
                Limit::perMinute(10)->by('auth:' . $request->ip() . '|' . $target)->response($responder),
                Limit::perMinute(25)->by('auth-ip:' . $request->ip())->response($responder),
            ];
        });

        // Define Gates for Role-based Authorization
        Gate::define('manage-admins', function (?User $user = null) {
            $user = $user ?? auth('admin')->user() ?? auth()->user();
            return $user && $user->isSuperAdmin();
        });

        Gate::define('approve-products', function (?User $user = null) {
            $user = $user ?? auth('admin')->user() ?? auth()->user();
            return $user && $user->isAdmin();
        });

        Gate::define('access-order-manager', function (?User $user = null) {
            $user = $user ?? auth('order_manager')->user() ?? auth('admin')->user() ?? auth()->user();
            return $user && $user->canAccessOrderManagerPortal();
        });

        Gate::define('access-support', function (?User $user = null) {
            $user = $user ?? auth('support')->user() ?? auth('admin')->user() ?? auth()->user();
            return $user && $user->canAccessSupportPortal();
        });

        Gate::define('access-admin', function (?User $user = null) {
            $user = $user ?? auth('admin')->user() ?? auth()->user();
            return $user && $user->canAccessAdminPortal();
        });

        // Register User Policy
        Gate::policy(User::class, UserPolicy::class);

        // Register Order Observer for zero-code dynamic automated lifecycle marketing
        \App\Models\Order::observe(\App\Observers\OrderObserver::class);

        // Share dynamic Store Name globally across all views (cached)
        View::composer('*', function ($view) {
            $view->with('storeName', \App\Models\Setting::get('store_name', config('app.name', 'ShopCalm')));
        });

        View::composer(['customer.*', 'layouts.customer'], function ($view) {
            $request = request();
            $customerViewShared = $request->attributes->get('customer_view_shared');

            if ($customerViewShared === null) {
                $cartService = app(CartService::class);
                $cart = $cartService->getCart();
                $cartItemMap = []; // product_id => [item_id, quantity]

                if ($cart && $cart->relationLoaded('items')) {
                    foreach ($cart->items as $item) {
                        $cartItemMap[$item->product_id] = [
                            'id' => $item->id,
                            'qty' => $item->quantity
                        ];
                    }
                }

                $wishlistedProductIds = [];
                $customer = Auth::guard('customer')->user() ?? Auth::user();
                if ($customer) {
                    $wishlistedProductIds = \App\Models\WishlistItem::whereHas('wishlist', function ($q) use ($customer) {
                        $q->where('user_id', $customer->id);
                    })->pluck('product_id')->toArray();
                }

                $menuCategories = \Illuminate\Support\Facades\Cache::remember('menu_categories', 3600, function() {
                    return \App\Models\Category::where('status', 'Active')->orderBy('name')->take(8)->get();
                });

                $menuBrands = \Illuminate\Support\Facades\Cache::remember('menu_brands', 3600, function() {
                    return \App\Models\Brand::where('status', 1)->orderBy('name')->take(12)->get();
                });

                $customerViewShared = [
                    'cartItemCount'        => $cartService->allItemsCount(),
                    'cartSubtotal'         => $cartService->subtotal(),
                    'cartItemMap'          => $cartItemMap,
                    'wishlistedProductIds' => $wishlistedProductIds,
                    'menuCategories'       => $menuCategories,
                    'menuBrands'           => $menuBrands,
                ];

                $request->attributes->set('customer_view_shared', $customerViewShared);
            }

            $view->with($customerViewShared);
        });
    }
}
