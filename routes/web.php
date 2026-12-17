<?php

use App\Http\Controllers\ProfileController;
use App\Http\Controllers\Admin\CategoryController;
use App\Http\Controllers\Admin\BrandController;
use App\Http\Controllers\Admin\CouponController;
use App\Http\Controllers\Admin\DashboardController as AdminDashboardController;
use App\Http\Controllers\Admin\OrderController as AdminOrderController;
use App\Http\Controllers\Admin\ProductController;
use App\Http\Controllers\Admin\ReviewController;
use App\Http\Controllers\Admin\SettingController;
use App\Http\Controllers\Admin\StockManagementController;
use App\Http\Controllers\Admin\ProfileController as AdminProfileController;
use App\Http\Controllers\Admin\ReportController;
use App\Http\Controllers\Admin\RoleController;
use App\Http\Controllers\Admin\BannerController;
use App\Http\Controllers\Admin\SubscriberController as AdminSubscriberController;
use App\Http\Controllers\Admin\AdminAuthController;
use App\Http\Controllers\Auth\AuthenticatedSessionController;
use App\Http\Controllers\Auth\OtpController;
use App\Http\Controllers\Customer\AccountController;
use App\Http\Controllers\Customer\AddressController;
use App\Http\Controllers\Customer\CartController;
use App\Http\Controllers\Customer\CheckoutController;
use App\Http\Controllers\Customer\DashboardController;
use App\Http\Controllers\Customer\OrderController as CustomerOrderController;
use App\Http\Controllers\Customer\ProductReviewController;
use App\Http\Controllers\Customer\ShopController;
use App\Http\Controllers\Customer\WishlistController;
use App\Http\Controllers\Customer\ProfileSetupController;
use App\Http\Controllers\Customer\NewsletterController;
use App\Http\Controllers\Customer\OfferController as CustomerOfferController;
use App\Http\Controllers\PageController;
use App\Http\Controllers\ContactController;
use App\Http\Controllers\Admin\PageController as AdminPageController;
use App\Http\Controllers\Admin\ContactEnquiryController;
use Illuminate\Support\Facades\Route;

// ─── 1. STAFF HUB ROUTES ───────────────────────────────────────────────────
$registerStaffRoutes = function () {
    Route::get('/rider', fn() => redirect()->route('delivery.login'))->name('rider.alias');

    // Admin Login / Logout Routes
    Route::middleware('guest.admin:admin')->group(function () {
        Route::get('admin/login', [AdminAuthController::class, 'create'])->name('admin.login');
        Route::post('admin/login', [AdminAuthController::class, 'store'])->middleware('throttle:10,1');
    });
    Route::match(['get', 'post'], 'admin/logout', [AdminAuthController::class, 'destroy'])->name('admin.logout');

    // Admin Routes
    Route::middleware(['auth:admin', 'admin'])->prefix('admin')->name('admin.')->group(function () {
        Route::get('/', [AdminDashboardController::class, 'index'])->name('dashboard');
        Route::get('/dashboard/stats', [AdminDashboardController::class, 'stats'])->name('dashboard.stats');

        // Scoped Product Catalog & Approval Queue (Assigned Sellers for ROLE_ADMIN; All 1P+3P for Super Admin)
        Route::post('products/{product}/approve', [ProductController::class, 'approve'])->name('products.approve');
        Route::post('products/{product}/reject', [ProductController::class, 'reject'])->name('products.reject');
        Route::delete('products/gallery/{id}', [ProductController::class, 'deleteGalleryImage'])->name('products.gallery.destroy');
        Route::resource('products', ProductController::class);

        // Seller Partner Management (Scoped Read-Only for ROLE_ADMIN; Full Control in Controller for Super Admin)
        Route::get('sellers', [\App\Http\Controllers\Admin\SellerManagementController::class, 'index'])->name('sellers.index');
        Route::get('sellers/enquiries', [\App\Http\Controllers\Admin\SellerManagementController::class, 'enquiries'])->name('sellers.enquiries');
        Route::post('sellers/enquiries/{enquiry}/convert', [\App\Http\Controllers\Admin\SellerManagementController::class, 'convertEnquiry'])->name('sellers.enquiries.convert');
        Route::post('sellers/enquiries/{enquiry}/close', [\App\Http\Controllers\Admin\SellerManagementController::class, 'closeEnquiry'])->name('sellers.enquiries.close');
        Route::post('sellers/bulk-reassign', [\App\Http\Controllers\Admin\SellerManagementController::class, 'bulkReassign'])->name('sellers.bulk-reassign');
        Route::get('sellers/settlements', [\App\Http\Controllers\Admin\SellerManagementController::class, 'settlements'])->name('sellers.settlements');
        Route::post('sellers/settlements/release-ready', [\App\Http\Controllers\Admin\SellerManagementController::class, 'releaseReturnWindowSettlements'])->name('sellers.settlements.release-ready');
        Route::post('sellers/settlements/{settlement}/mark-paid', [\App\Http\Controllers\Admin\SellerManagementController::class, 'markSettlementPaid'])->name('sellers.settlements.mark-paid');
        Route::post('sellers/invite', [\App\Http\Controllers\Admin\SellerManagementController::class, 'invite'])->name('sellers.invite');
        Route::get('sellers/{seller}', [\App\Http\Controllers\Admin\SellerManagementController::class, 'show'])->name('sellers.show');
        Route::post('sellers/{seller}/assign-admin', [\App\Http\Controllers\Admin\SellerManagementController::class, 'assignAdmin'])->name('sellers.assign-admin');
        Route::post('sellers/{seller}/commission', [\App\Http\Controllers\Admin\SellerManagementController::class, 'updateCommission'])->name('sellers.update-commission');
        Route::post('sellers/{seller}/authorized-brands', [\App\Http\Controllers\Admin\SellerManagementController::class, 'updateAuthorizedBrands'])->name('sellers.update-authorized-brands');
        Route::post('sellers/{seller}/approve', [\App\Http\Controllers\Admin\SellerManagementController::class, 'approve'])->name('sellers.approve');
        Route::post('sellers/{seller}/reject', [\App\Http\Controllers\Admin\SellerManagementController::class, 'reject'])->name('sellers.reject');
        Route::post('sellers/{seller}/suspend', [\App\Http\Controllers\Admin\SellerManagementController::class, 'suspend'])->name('sellers.suspend');
        Route::post('sellers/{seller}/reactivate', [\App\Http\Controllers\Admin\SellerManagementController::class, 'reactivate'])->name('sellers.reactivate');
        Route::post('sellers/{seller}/generate-setup-link', [\App\Http\Controllers\Admin\SellerManagementController::class, 'generateSetupLink'])->name('sellers.generate-link');
        Route::post('sellers/{seller}/verify-kyc', [\App\Http\Controllers\Admin\SellerManagementController::class, 'verifyKyc'])->name('sellers.verify-kyc');

        // Scoped Inventory & Stock
        Route::get('/stock', [StockManagementController::class, 'dashboard'])->name('stock.dashboard');
        Route::prefix('stock')->name('stock.')->group(function () {
            Route::get('/history', [StockManagementController::class, 'history'])->name('history');
            Route::get('/add/{product}', [StockManagementController::class, 'addStockForm'])->name('add-form');
            Route::post('/add/{product}', [StockManagementController::class, 'addStock'])->name('add');
            Route::get('/reduce/{product}', [StockManagementController::class, 'reduceStockForm'])->name('reduce-form');
            Route::post('/reduce/{product}', [StockManagementController::class, 'reduceStock'])->name('reduce');
            Route::get('/adjust/{product}', [StockManagementController::class, 'adjustStockForm'])->name('adjust-form');
            Route::post('/adjust/{product}', [StockManagementController::class, 'adjustStock'])->name('adjust');
            Route::get('/{product}', [StockManagementController::class, 'show'])->name('show');
        });

        // Scoped Orders & Reports
        Route::get('orders', [AdminOrderController::class, 'index'])->name('orders.index');
        Route::get('orders/{order}', [AdminOrderController::class, 'show'])->name('orders.show');
        Route::post('orders/{order}/cancel', [AdminOrderController::class, 'cancelOrder'])->name('orders.cancel');
        Route::get('orders/{order}/invoice', [AdminOrderController::class, 'invoice'])->name('orders.invoice');
        Route::get('orders/{order}/packing-slip', [AdminOrderController::class, 'packingSlip'])->name('orders.packing-slip');
        Route::get('live-orders', [\App\Http\Controllers\StaffNotificationController::class, 'liveOrders'])->name('live-orders');
        Route::get('replacements', [AdminOrderController::class, 'replacements'])->name('replacements.index');
        Route::get('/reports', [ReportController::class, 'index'])->name('reports.index');

        // Scoped Product Reviews
        Route::get('reviews', [\App\Http\Controllers\Admin\ReviewController::class, 'index'])->name('reviews.index');
        Route::patch('reviews/{review}', [\App\Http\Controllers\Admin\ReviewController::class, 'update'])->name('reviews.update');
        Route::delete('reviews/{review}', [\App\Http\Controllers\Admin\ReviewController::class, 'destroy'])->name('reviews.destroy');
        Route::post('reviews/bulk-action', [\App\Http\Controllers\Admin\ReviewController::class, 'bulkAction'])->name('reviews.bulk-action');

        // Admin Self Profile
        Route::get('/profile', [AdminProfileController::class, 'index'])->name('profile.index');
        Route::patch('/profile', [AdminProfileController::class, 'update'])->name('profile.update');
        Route::patch('/profile/password', [AdminProfileController::class, 'updatePassword'])->name('profile.password');
        Route::patch('/profile/avatar', [AdminProfileController::class, 'updateAvatar'])->name('profile.avatar');

        // Strictly Super Admin Only Platform Modules
        Route::middleware('super.admin')->group(function () {
            Route::resource('categories', CategoryController::class)->except(['show']);
            Route::resource('brands', BrandController::class)->except(['show']);
            Route::resource('coupons', CouponController::class);
            Route::resource('offers', \App\Http\Controllers\Admin\OfferController::class)->except(['show']);
            Route::resource('banners', BannerController::class)->except(['show']);
            Route::resource('pages', AdminPageController::class)->only(['index', 'edit', 'update']);
            Route::get('enquiries', fn() => redirect()->route('support.enquiries.index'))->name('enquiries.index');
            Route::get('customers', fn() => redirect()->route('support.customers.index'))->name('customers.index');
            Route::get('subscribers', fn() => redirect()->route('support.subscribers.index'))->name('subscribers.index');

            Route::post('roles/{role}/toggle-status', [RoleController::class, 'toggleStatus'])->name('roles.toggle-status');
            Route::resource('roles', RoleController::class);
            Route::get('/finance', [\App\Http\Controllers\Admin\FinanceController::class, 'index'])->name('finance.index');

            // Serviceable Pincodes Management
            Route::post('pincodes/bulk-import', [\App\Http\Controllers\Admin\PincodeController::class, 'bulkImport'])->name('pincodes.bulk-import');
            Route::post('pincodes/{pincode}/toggle-serviceable', [\App\Http\Controllers\Admin\PincodeController::class, 'toggleServiceable'])->name('pincodes.toggle-serviceable');
            Route::post('pincodes/{pincode}/toggle-cod', [\App\Http\Controllers\Admin\PincodeController::class, 'toggleCod'])->name('pincodes.toggle-cod');
            Route::resource('pincodes', \App\Http\Controllers\Admin\PincodeController::class)->except(['show']);

            // Customer Wallets & Referral Management
            Route::get('wallets', [\App\Http\Controllers\Admin\WalletController::class, 'index'])->name('wallets.index');
            Route::post('wallets/rules', [\App\Http\Controllers\Admin\WalletController::class, 'updateRules'])->name('wallets.update-rules');
            Route::post('wallets/{wallet}/adjust', [\App\Http\Controllers\Admin\WalletController::class, 'adjust'])->name('wallets.adjust');
            Route::post('wallets/{wallet}/toggle-status', [\App\Http\Controllers\Admin\WalletController::class, 'toggleStatus'])->name('wallets.toggle-status');

            // Customer Refunds Management
            Route::get('refunds', [\App\Http\Controllers\Admin\RefundController::class, 'index'])->name('refunds.index');
            Route::post('refunds/{cancellation}/process', [\App\Http\Controllers\Admin\RefundController::class, 'processRefund'])->name('refunds.process');
            Route::post('refunds/{cancellation}/sync-razorpay', [\App\Http\Controllers\Admin\RefundController::class, 'syncRazorpay'])->name('refunds.sync-razorpay');
            Route::post('refunds/{cancellation}/trigger-razorpay', [\App\Http\Controllers\Admin\RefundController::class, 'triggerRazorpay'])->name('refunds.trigger-razorpay');

            Route::get('settings', [SettingController::class, 'index'])->name('settings.index');
            Route::patch('settings', [SettingController::class, 'update'])->name('settings.update');
            Route::get('settings/brevo-credits', [SettingController::class, 'getBrevoCredits'])->name('settings.brevo-credits');
            Route::post('settings/test-email', [SettingController::class, 'sendTestEmail'])->name('settings.test-email');

            // Dedicated Integrations & API Hub Dashboards
            Route::prefix('integrations')->name('integrations.')->group(function () {
                Route::get('/', [\App\Http\Controllers\Admin\IntegrationController::class, 'index'])->name('index');
                Route::get('brevo', [\App\Http\Controllers\Admin\IntegrationController::class, 'brevo'])->name('brevo');
                Route::post('brevo/update', [\App\Http\Controllers\Admin\IntegrationController::class, 'updateBrevo'])->name('brevo.update');
                Route::get('whatsapp', [\App\Http\Controllers\Admin\IntegrationController::class, 'whatsapp'])->name('whatsapp');
                Route::post('whatsapp/update', [\App\Http\Controllers\Admin\IntegrationController::class, 'updateWhatsApp'])->name('whatsapp.update');
                Route::get('razorpay', [\App\Http\Controllers\Admin\IntegrationController::class, 'razorpay'])->name('razorpay');
                Route::post('razorpay/update', [\App\Http\Controllers\Admin\IntegrationController::class, 'updateRazorpay'])->name('razorpay.update');
                Route::get('locationiq', [\App\Http\Controllers\Admin\IntegrationController::class, 'locationiq'])->name('locationiq');
                Route::post('locationiq/update', [\App\Http\Controllers\Admin\IntegrationController::class, 'updateLocationiq'])->name('locationiq.update');
                Route::post('locationiq/test', [\App\Http\Controllers\Admin\IntegrationController::class, 'testLocationiq'])->name('locationiq.test');
                Route::post('locationiq/test-osm', [\App\Http\Controllers\Admin\IntegrationController::class, 'testOsm'])->name('locationiq.test-osm');
                Route::post('locationiq/keys/add', [\App\Http\Controllers\Admin\IntegrationController::class, 'addLocationiqKey'])->name('locationiq.keys.add');
                Route::post('locationiq/keys/delete', [\App\Http\Controllers\Admin\IntegrationController::class, 'deleteLocationiqKey'])->name('locationiq.keys.delete');
                Route::post('locationiq/keys/toggle', [\App\Http\Controllers\Admin\IntegrationController::class, 'toggleLocationiqKey'])->name('locationiq.keys.toggle');
                Route::get('pincodes', [\App\Http\Controllers\Admin\IntegrationController::class, 'pincodes'])->name('pincodes');
                Route::post('pincodes/test-lookup', [\App\Http\Controllers\Admin\IntegrationController::class, 'testPincodeLookup'])->name('pincodes.test-lookup');
                Route::get('firebase', [\App\Http\Controllers\Admin\IntegrationController::class, 'firebase'])->name('firebase');
                Route::post('firebase/update', [\App\Http\Controllers\Admin\IntegrationController::class, 'updateFirebase'])->name('firebase.update');
                Route::post('firebase/test', [\App\Http\Controllers\Admin\IntegrationController::class, 'testFirebase'])->name('firebase.test');
            });

            // App Push Notifications Broadcast Console (Super Admin)
            Route::prefix('notifications')->name('notifications.')->group(function () {
                Route::get('/', [\App\Http\Controllers\Admin\AppNotificationController::class, 'index'])->name('index');
                Route::get('/create', [\App\Http\Controllers\Admin\AppNotificationController::class, 'create'])->name('create');
                Route::post('/send', [\App\Http\Controllers\Admin\AppNotificationController::class, 'send'])->name('send');
                Route::post('/{notification}/approve', [\App\Http\Controllers\Admin\AppNotificationController::class, 'approve'])->name('approve');
                Route::post('/{notification}/reject', [\App\Http\Controllers\Admin\AppNotificationController::class, 'reject'])->name('reject');
                Route::post('/automations/{automation}/toggle', [\App\Http\Controllers\Admin\AppNotificationController::class, 'toggleAutomation'])->name('automations.toggle');
                Route::put('/automations/{automation}', [\App\Http\Controllers\Admin\AppNotificationController::class, 'updateAutomation'])->name('automations.update');
            });
        });
    });

    // Dedicated Order Manager Portal Routes
    Route::prefix('order-manager')->name('order-manager.')->group(function () {
        Route::middleware('guest.admin:order_manager')->group(function () {
            Route::get('login', [\App\Http\Controllers\OrderManager\AuthController::class, 'create'])->name('login');
            Route::post('login', [\App\Http\Controllers\OrderManager\AuthController::class, 'store'])->middleware('throttle:10,1')->name('login.submit');
        });

        Route::post('logout', [\App\Http\Controllers\OrderManager\AuthController::class, 'destroy'])->name('logout');

        Route::middleware(['order.manager'])->group(function () {
            Route::get('/', [\App\Http\Controllers\OrderManager\DashboardController::class, 'index']);
            Route::get('dashboard', [\App\Http\Controllers\OrderManager\DashboardController::class, 'index'])->name('dashboard');
            Route::get('alerts', [\App\Http\Controllers\OrderManager\DashboardController::class, 'alerts'])->name('alerts');
            Route::get('rider-performance', [\App\Http\Controllers\OrderManager\RiderPerformanceController::class, 'index'])->name('rider-performance.index');
            Route::get('settlements', [\App\Http\Controllers\OrderManager\SettlementController::class, 'index'])->name('settlements.index');
            Route::get('settlements-lookup', [\App\Http\Controllers\OrderManager\SettlementController::class, 'lookup'])->name('settlements.lookup');
            Route::post('settlements/receive-box', [\App\Http\Controllers\OrderManager\SettlementController::class, 'receiveReturnBox'])->name('settlements.receive-box');
            Route::post('settlements', [\App\Http\Controllers\OrderManager\SettlementController::class, 'store'])->name('settlements.store');
            Route::get('settlements/{settlement}', [\App\Http\Controllers\OrderManager\SettlementController::class, 'show'])->name('settlements.show');

            // Reverse Logistics & Item Replacements
            Route::get('replacements', [\App\Http\Controllers\OrderManager\ReplacementController::class, 'index'])->name('replacements.index');
            Route::get('replacements/live-poll', [\App\Http\Controllers\OrderManager\ReplacementController::class, 'livePoll'])->name('replacements.live-poll');
            Route::post('replacements/{replacement}/approve-and-assign', [\App\Http\Controllers\OrderManager\ReplacementController::class, 'approveAndAssign'])->name('replacements.approve-and-assign');
            Route::post('replacements/{replacement}/reject', [\App\Http\Controllers\OrderManager\ReplacementController::class, 'reject'])->name('replacements.reject');
            Route::post('replacements/{replacement}/complete', [\App\Http\Controllers\OrderManager\ReplacementController::class, 'complete'])->name('replacements.complete');

            // Orders Lifecycle Management
            Route::get('orders', [\App\Http\Controllers\OrderManager\OrderController::class, 'index'])->name('orders.index');
            Route::get('orders/today', [\App\Http\Controllers\OrderManager\OrderController::class, 'todayOrders'])->name('orders.today');
            Route::get('orders/export/csv', [\App\Http\Controllers\OrderManager\OrderController::class, 'exportCsv'])->name('orders.export-csv');
            Route::get('orders/manifest/daily', [\App\Http\Controllers\OrderManager\OrderController::class, 'dailyManifest'])->name('orders.daily-manifest');
            Route::post('orders/bulk/update-status', [\App\Http\Controllers\OrderManager\OrderController::class, 'bulkUpdateStatus'])->name('orders.bulk-update-status');
            Route::post('orders/bulk/assign-rider', [\App\Http\Controllers\OrderManager\OrderController::class, 'bulkAssignRider'])->name('orders.bulk-assign-rider');
            Route::match(['get', 'post'], 'orders/bulk/shipping-labels', [\App\Http\Controllers\OrderManager\OrderController::class, 'bulkShippingLabels'])->name('orders.bulk-shipping-labels');
            Route::post('orders/auto-assign-riders', [\App\Http\Controllers\OrderManager\OrderController::class, 'autoAssignRiders'])->name('orders.auto-assign-riders');

            Route::get('orders/{order}', [\App\Http\Controllers\OrderManager\OrderController::class, 'show'])->name('orders.show');
            Route::match(['get', 'post'], 'orders/{order}/status', function (\Illuminate\Http\Request $request, \App\Models\Order $order) {
                if ($request->isMethod('get')) {
                    return redirect()->route('order-manager.orders.show', $order);
                }
                return app(\App\Http\Controllers\OrderManager\OrderController::class)->updateStatus($request, $order);
            })->name('orders.update-status');
            Route::match(['get', 'post'], 'orders/{order}/assign-rider', function (\Illuminate\Http\Request $request, \App\Models\Order $order) {
                if ($request->isMethod('get')) {
                    return redirect()->route('order-manager.orders.show', $order);
                }
                return app(\App\Http\Controllers\OrderManager\OrderController::class)->assignRider($request, $order);
            })->name('orders.assign-rider');
            Route::match(['get', 'post'], 'orders/{order}/tracking', function (\Illuminate\Http\Request $request, \App\Models\Order $order) {
                if ($request->isMethod('get')) {
                    return redirect()->route('order-manager.orders.show', $order);
                }
                return app(\App\Http\Controllers\OrderManager\OrderController::class)->updateTracking($request, $order);
            })->name('orders.update-tracking');
            Route::post('orders/{order}/resolve-exception', [\App\Http\Controllers\OrderManager\OrderController::class, 'resolveException'])->name('orders.resolve-exception');
            Route::get('orders/{order}/manifest', [\App\Http\Controllers\OrderManager\OrderController::class, 'manifest'])->name('orders.manifest');
            Route::get('orders/{order}/invoice', [\App\Http\Controllers\OrderManager\OrderController::class, 'invoice'])->name('orders.invoice');
            Route::get('orders/{order}/packing-slip', [\App\Http\Controllers\OrderManager\OrderController::class, 'packingSlip'])->name('orders.packing-slip');
            Route::get('orders/{order}/shipping-label', [\App\Http\Controllers\OrderManager\OrderController::class, 'shippingLabel'])->name('orders.shipping-label');
            Route::post('orders/{order}/send-otp-whatsapp', [\App\Http\Controllers\OrderManager\OrderController::class, 'sendOtpWhatsApp'])->name('orders.send-otp-whatsapp');
            Route::get('live-orders', [\App\Http\Controllers\StaffNotificationController::class, 'liveOrders'])->name('live-orders');

            // Order Manager Refund Processing
            Route::get('refunds', [\App\Http\Controllers\Admin\RefundController::class, 'index'])->name('refunds.index');
            Route::post('refunds/{cancellation}/process', [\App\Http\Controllers\Admin\RefundController::class, 'processRefund'])->name('refunds.process');
            Route::post('refunds/{cancellation}/sync-razorpay', [\App\Http\Controllers\Admin\RefundController::class, 'syncRazorpay'])->name('refunds.sync-razorpay');
            Route::post('refunds/{cancellation}/trigger-razorpay', [\App\Http\Controllers\Admin\RefundController::class, 'triggerRazorpay'])->name('refunds.trigger-razorpay');
        });
    });

    // Dedicated Customer Support Portal Routes
    Route::prefix('support')->name('support.')->group(function () {
        Route::middleware('guest.admin:support')->group(function () {
            Route::get('login', [\App\Http\Controllers\Support\AuthController::class, 'create'])->name('login');
            Route::post('login', [\App\Http\Controllers\Support\AuthController::class, 'store'])->middleware('throttle:10,1')->name('login.submit');
        });

        Route::post('logout', [\App\Http\Controllers\Support\AuthController::class, 'destroy'])->name('logout');

        Route::middleware(['support.agent'])->group(function () {
            Route::get('/', [\App\Http\Controllers\Support\DashboardController::class, 'index']);
            Route::get('dashboard', [\App\Http\Controllers\Support\DashboardController::class, 'index'])->name('dashboard');

            // Customer Inquiries
            Route::get('enquiries', [\App\Http\Controllers\Support\EnquiryController::class, 'index'])->name('enquiries.index');
            Route::post('enquiries/bulk-action', [\App\Http\Controllers\Support\EnquiryController::class, 'bulkAction'])->name('enquiries.bulk-action');
            Route::get('enquiries/{enquiry}', [\App\Http\Controllers\Support\EnquiryController::class, 'show'])->name('enquiries.show');
            Route::patch('enquiries/{enquiry}', [\App\Http\Controllers\Support\EnquiryController::class, 'update'])->name('enquiries.update');
            Route::delete('enquiries/{enquiry}', [\App\Http\Controllers\Support\EnquiryController::class, 'destroy'])->name('enquiries.destroy');

            // Customer 360 Profiles & Account Status Control
            Route::get('customers', [\App\Http\Controllers\Support\CustomerController::class, 'index'])->name('customers.index');
            Route::get('customers/{customer}', [\App\Http\Controllers\Support\CustomerController::class, 'show'])->name('customers.show');
            Route::post('customers/{customer}/toggle-status', [\App\Http\Controllers\Support\CustomerController::class, 'toggleStatus'])->name('customers.toggle-status');

            // Newsletter Subscribers Directory & CSV Export
            Route::get('subscribers/export', [\App\Http\Controllers\Support\SubscriberController::class, 'exportCsv'])->name('subscribers.export');
            Route::post('subscribers/bulk-action', [\App\Http\Controllers\Support\SubscriberController::class, 'bulkAction'])->name('subscribers.bulk-action');
            Route::patch('subscribers/{subscriber}/toggle', [\App\Http\Controllers\Support\SubscriberController::class, 'toggleStatus'])->name('subscribers.toggle');
            Route::resource('subscribers', \App\Http\Controllers\Support\SubscriberController::class)->only(['index', 'destroy']);

            // Live Alerts Poller Heartbeat
            Route::get('live-alerts', [\App\Http\Controllers\StaffNotificationController::class, 'liveOrders'])->name('live-alerts');
        });
    });

    // Dedicated Delivery Partner / Rider Portal Routes
    Route::prefix('delivery')->name('delivery.')->group(function () {
        Route::middleware('guest.admin:delivery_partner')->group(function () {
            Route::get('login', [\App\Http\Controllers\Delivery\DeliveryDashboardController::class, 'login'])->name('login');
            Route::post('login', [\App\Http\Controllers\Delivery\DeliveryDashboardController::class, 'authenticate'])->middleware('throttle:10,1')->name('login.submit');
        });

        Route::post('logout', [\App\Http\Controllers\Delivery\DeliveryDashboardController::class, 'logout'])->name('logout');

        Route::middleware(['delivery.partner'])->group(function () {
            Route::get('/', [\App\Http\Controllers\Delivery\DeliveryDashboardController::class, 'index']);
            Route::get('dashboard', [\App\Http\Controllers\Delivery\DeliveryDashboardController::class, 'index'])->name('dashboard');
            Route::get('completed', [\App\Http\Controllers\Delivery\DeliveryDashboardController::class, 'completed'])->name('completed');
            Route::get('settlements', [\App\Http\Controllers\Delivery\DeliveryDashboardController::class, 'settlements'])->name('settlements');
            Route::get('orders/{order}', [\App\Http\Controllers\Delivery\DeliveryDashboardController::class, 'show'])->name('orders.show');
            Route::get('orders/{order}/check-payment', [\App\Http\Controllers\Delivery\DeliveryDashboardController::class, 'checkPayment'])->name('orders.check-payment');
            Route::post('orders/{order}/confirm-doorstep-upi', [\App\Http\Controllers\Delivery\DeliveryDashboardController::class, 'confirmDoorstepUpi'])->name('orders.confirm-doorstep-upi');
            Route::post('orders/{order}/send-otp-whatsapp', [\App\Http\Controllers\Delivery\DeliveryDashboardController::class, 'sendOtpWhatsApp'])->name('orders.send-otp-whatsapp');
            Route::post('orders/{order}/complete', [\App\Http\Controllers\Delivery\DeliveryDashboardController::class, 'completeDelivery'])->name('orders.complete');
            Route::post('orders/{order}/report-issue', [\App\Http\Controllers\Delivery\DeliveryDashboardController::class, 'reportIssue'])->name('orders.report-issue');

            // Live Alerts Poller Heartbeat (Order assignment alerts)
            Route::get('live-alerts', [\App\Http\Controllers\StaffNotificationController::class, 'liveOrders'])->name('live-alerts');
        });
    });

    // Dedicated Marketing & Growth Portal Routes
    Route::prefix('marketing')->name('marketing.')->group(function () {
        Route::middleware('guest.admin:marketing')->group(function () {
            Route::get('login', [\App\Http\Controllers\Marketing\AuthController::class, 'create'])->name('login');
            Route::post('login', [\App\Http\Controllers\Marketing\AuthController::class, 'store'])->middleware('throttle:10,1')->name('login.submit');
        });

        Route::post('logout', [\App\Http\Controllers\Marketing\AuthController::class, 'destroy'])->name('logout');

        Route::middleware(['marketing.staff'])->group(function () {
            Route::get('/', [\App\Http\Controllers\Marketing\DashboardController::class, 'index']);
            Route::get('dashboard', [\App\Http\Controllers\Marketing\DashboardController::class, 'index'])->name('dashboard');
            Route::get('notifications', [\App\Http\Controllers\Marketing\DashboardController::class, 'notifications'])->name('notifications.index');
            Route::post('notifications/send', [\App\Http\Controllers\Marketing\DashboardController::class, 'send'])->name('notifications.send');

            // Marketing Automation Engine & Playbooks
            Route::get('automations', [\App\Http\Controllers\Marketing\AutomationController::class, 'index'])->name('automations.index');
            Route::post('automations/{automation}/toggle', [\App\Http\Controllers\Marketing\AutomationController::class, 'toggle'])->name('automations.toggle');
            Route::put('automations/{automation}', [\App\Http\Controllers\Marketing\AutomationController::class, 'update'])->name('automations.update');
        });
    });

    // ─── 1.7 SELLER PARTNER PORTAL ──────────────────────────────────────────────
    Route::prefix('seller')->name('seller.')->group(function () {
        // Guest Auth
        Route::get('login', [\App\Http\Controllers\Seller\SellerAuthController::class, 'showLogin'])->name('login');
        Route::post('login', [\App\Http\Controllers\Seller\SellerAuthController::class, 'login'])->middleware('throttle:10,1')->name('login.post');
        Route::get('register', [\App\Http\Controllers\Seller\SellerAuthController::class, 'showRegister'])->name('register');
        Route::post('register', [\App\Http\Controllers\Seller\SellerAuthController::class, 'register'])->middleware('throttle:10,1')->name('register.post');
        Route::get('setup/{token}', [\App\Http\Controllers\Seller\SellerAuthController::class, 'showSetupByToken'])->name('setup');
        Route::post('setup/{token}', [\App\Http\Controllers\Seller\SellerAuthController::class, 'completeSetupByToken'])->middleware('throttle:10,1')->name('setup.post');
        Route::post('logout', [\App\Http\Controllers\Seller\SellerAuthController::class, 'logout'])->name('logout');

        // Status & Application Verification
        Route::middleware(['auth:seller'])->group(function () {
            Route::get('status', [\App\Http\Controllers\Seller\SellerAuthController::class, 'showStatus'])->name('status');
            Route::post('resubmit', [\App\Http\Controllers\Seller\SellerAuthController::class, 'resubmit'])->name('resubmit');
        });

        // Authenticated & Approved Seller Operations
        Route::middleware(['auth:seller', 'seller'])->group(function () {
            Route::get('/', [\App\Http\Controllers\Seller\SellerDashboardController::class, 'index']);
            Route::get('dashboard', [\App\Http\Controllers\Seller\SellerDashboardController::class, 'index'])->name('dashboard');
            Route::get('profile', [\App\Http\Controllers\Seller\SellerDashboardController::class, 'profile'])->name('profile');
            Route::put('profile', [\App\Http\Controllers\Seller\SellerDashboardController::class, 'updateProfile'])->name('profile.update');
            Route::put('profile/password', [\App\Http\Controllers\Seller\SellerDashboardController::class, 'updatePassword'])->name('profile.password');

            Route::get('live-notifications', [\App\Http\Controllers\Seller\SellerDashboardController::class, 'liveNotifications'])->name('live-notifications');
            Route::get('stock', [\App\Http\Controllers\Seller\SellerProductController::class, 'stockIndex'])->name('stock.index');
            Route::post('stock/{product}', [\App\Http\Controllers\Seller\SellerProductController::class, 'stockUpdate'])->name('stock.update');
            Route::delete('products/gallery/{id}', [\App\Http\Controllers\Seller\SellerProductController::class, 'deleteGalleryImage'])->name('products.gallery.destroy');
            Route::resource('products', \App\Http\Controllers\Seller\SellerProductController::class)->except(['show']);
            Route::resource('orders', \App\Http\Controllers\Seller\SellerOrderController::class)->only(['index', 'show']);
            Route::post('orders/{fulfillment}/ready-pickup', [\App\Http\Controllers\Seller\SellerOrderController::class, 'markReadyForPickup'])->name('orders.ready-pickup');
            Route::get('orders/{fulfillment}/packing-slip', [\App\Http\Controllers\Seller\SellerOrderController::class, 'packingSlip'])->name('orders.packing-slip');
            Route::get('orders/{fulfillment}/shipping-label', [\App\Http\Controllers\Seller\SellerOrderController::class, 'shippingLabel'])->name('orders.shipping-label');
            Route::get('replacements', [\App\Http\Controllers\Seller\SellerOrderController::class, 'replacements'])->name('replacements.index');
            Route::post('replacements/{replacement}/ready-dispatch', [\App\Http\Controllers\Seller\SellerOrderController::class, 'markReplacementReady'])->name('replacements.ready');
            Route::get('settlements', [\App\Http\Controllers\Seller\SellerOrderController::class, 'settlements'])->name('settlements.index');
            Route::get('settlements/export', [\App\Http\Controllers\Seller\SellerOrderController::class, 'exportSettlements'])->name('settlements.export');
            Route::get('reports', [\App\Http\Controllers\Seller\SellerOrderController::class, 'reports'])->name('reports.index');
        });
    });

    Route::get('/become-a-seller', fn() => redirect()->route('seller.register'))->name('become-a-seller');
};

// ─── 2. STOREFRONT CUSTOMER ROUTES ───────────────────────────────────────────
$registerCustomerRoutes = function () {
    Route::get('/', [ShopController::class, 'home'])->name('home');
    Route::get('/home/explore-more', [ShopController::class, 'exploreMoreHomeProducts'])->name('home.explore-more');
    Route::get('/shop', [ShopController::class, 'shop'])->name('shop');
    Route::get('/offers', [CustomerOfferController::class, 'index'])->name('offers.index');
    Route::get('/shop/brands-by-category', [ShopController::class, 'getBrandsByCategory'])->name('shop.brands-by-category');
    Route::get('/product/{product:slug}', [ShopController::class, 'productDetails'])->name('product.show');
    Route::get('/product/{product:slug}/reviews', [ShopController::class, 'loadMoreReviews'])->name('product.reviews.load-more');
    Route::get('/categories', [ShopController::class, 'categories'])->name('categories.index');
    Route::get('/brands', [ShopController::class, 'brands'])->name('brands.index');
    Route::get('/category/{category:slug}', [ShopController::class, 'categoryProducts'])->name('category.products');
    Route::get('/brand/{brand:slug}', [ShopController::class, 'brandProducts'])->name('brand.products');
    Route::get('/store/{slug}', [ShopController::class, 'sellerStore'])->name('store.show');
    Route::get('/sitemap.xml', [\App\Http\Controllers\SitemapController::class, 'index'])->name('sitemap');

    // Cart Routes
    Route::get('/cart', [CartController::class, 'index'])->name('cart.index');
    Route::post('/cart/add', [CartController::class, 'add'])->name('cart.add');
    Route::patch('/cart/update/{itemId}', [CartController::class, 'update'])->name('cart.update');
    Route::post('/cart/toggle-select/{itemId}', [CartController::class, 'toggleSelect'])->name('cart.toggle-select');
    Route::post('/cart/toggle-select-all', [CartController::class, 'toggleSelectAll'])->name('cart.toggle-select-all');
    Route::delete('/cart/remove/{itemId}', [CartController::class, 'remove'])->name('cart.remove');
    Route::post('/cart/move-to-wishlist/{itemId}', [CartController::class, 'moveToWishlist'])->name('cart.move-to-wishlist');
    Route::get('/cart/validate-stock', [CartController::class, 'validateStock'])->name('cart.validate-stock');
    Route::delete('/cart/clear-all', [CartController::class, 'clear'])->name('cart.clear');

    // Delivery & Pincode Checker Routes
    Route::post('/delivery/check-pincode', [\App\Http\Controllers\Customer\DeliveryController::class, 'checkPincode'])->name('delivery.check');
    Route::post('/delivery/save-location', [\App\Http\Controllers\Customer\DeliveryController::class, 'saveLocation'])->name('delivery.save');
    Route::get('/delivery/saved-addresses', [\App\Http\Controllers\Customer\DeliveryController::class, 'getSavedAddresses'])->name('delivery.addresses');

    // Static Pages
    Route::get('/about-us', [PageController::class, 'show'])->defaults('slug', 'about-us')->name('page.about');
    Route::get('/contact-us', [ContactController::class, 'show'])->name('page.contact');
    Route::get('/contact', fn() => redirect()->route('page.contact'))->name('contact');
    Route::post('/contact-us', [ContactController::class, 'submit'])->name('page.contact.submit');
    Route::get('/faq', [PageController::class, 'show'])->defaults('slug', 'faq')->name('page.faq');
    Route::get('/shipping-policy', [PageController::class, 'show'])->defaults('slug', 'shipping-policy')->name('page.shipping');
    Route::get('/return-refund-policy', [PageController::class, 'show'])->defaults('slug', 'return-refund-policy')->name('page.return');
    Route::get('/orders/{order}/tax-invoice', [\App\Http\Controllers\Customer\AccountController::class, 'publicInvoice'])->name('orders.public-invoice');
    Route::get('/cancellation-policy', [PageController::class, 'show'])->defaults('slug', 'cancellation-policy')->name('page.cancellation');
    Route::get('/terms-and-conditions', [PageController::class, 'show'])->defaults('slug', 'terms-and-conditions')->name('page.terms');
    Route::get('/privacy-policy', [PageController::class, 'show'])->defaults('slug', 'privacy-policy')->name('page.privacy');
    Route::get('/cookie-policy', [PageController::class, 'show'])->defaults('slug', 'cookie-policy')->name('page.cookie');
    Route::get('/disclaimer', [PageController::class, 'show'])->defaults('slug', 'disclaimer')->name('page.disclaimer');

    // Newsletter Routes
    Route::post('/newsletter/subscribe', [NewsletterController::class, 'subscribe'])->name('newsletter.subscribe');
    Route::middleware(['auth:customer'])->post('/newsletter/toggle', [NewsletterController::class, 'toggle'])->name('newsletter.toggle');

    // Wishlist Toggle (Zero reload AJAX toggle for both auth and guest handling)
    Route::post('/wishlist/toggle', [WishlistController::class, 'toggle'])->name('wishlist.toggle');

    // Profile Setup
    Route::middleware(['auth:customer'])->prefix('account/setup')->name('profile.setup')->group(function () {
        Route::get('/', [ProfileSetupController::class, 'show']);
        Route::post('/update', [ProfileSetupController::class, 'update'])->name('.update');
        Route::post('/skip', [ProfileSetupController::class, 'skip'])->name('.skip');
    });

    Route::get('/dashboard', [DashboardController::class, 'index'])->middleware(['auth:customer', 'profile.setup'])->name('dashboard');

    Route::middleware(['auth:customer', 'profile.setup'])->group(function () {
        Route::get('/profile', [ProfileController::class, 'edit'])->name('profile.edit');
        Route::patch('/profile', [ProfileController::class, 'update'])->name('profile.update');
        Route::get('/profile/export-data', [ProfileController::class, 'exportData'])->name('profile.export');
        Route::delete('/profile/delete-account', [ProfileController::class, 'destroy'])->name('profile.destroy');

        // Wishlist Routes
        Route::get('/wishlist', [WishlistController::class, 'index'])->name('wishlist.index');
        Route::post('/wishlist/add', [WishlistController::class, 'add'])->name('wishlist.add');
        Route::delete('/wishlist/remove/{wishlistItem}', [WishlistController::class, 'remove'])->name('wishlist.remove');
        Route::post('/wishlist/move-to-cart/{wishlistItem}', [WishlistController::class, 'moveToCart'])->name('wishlist.move-to-cart');

        // Review Routes
        Route::post('/products/{product}/reviews', [ProductReviewController::class, 'store'])->middleware('throttle:5,1')->name('reviews.store');
        Route::delete('/reviews/{review}', [ProductReviewController::class, 'destroy'])->name('reviews.destroy');

        // Checkout Routes
        Route::get('/checkout', [CheckoutController::class, 'index'])->name('checkout.index');
        Route::post('/checkout/save-address', [CheckoutController::class, 'saveAddress'])->name('checkout.save-address');
        Route::post('/checkout/apply-coupon', [CheckoutController::class, 'applyCoupon'])->middleware('throttle:15,1')->name('checkout.apply-coupon');
        Route::post('/checkout/remove-coupon', [CheckoutController::class, 'removeCoupon'])->name('checkout.remove-coupon');
        Route::post('/checkout/toggle-wallet', [CheckoutController::class, 'toggleWallet'])->name('checkout.toggle-wallet');
        Route::post('/checkout', [CheckoutController::class, 'placeOrder'])->middleware('throttle:10,1')->name('checkout.place-order');
        Route::post('/checkout/razorpay/verify', [CheckoutController::class, 'verifyRazorpayPayment'])->middleware('throttle:15,1')->name('checkout.razorpay.verify');
        Route::get('/order-success/{order}', [CheckoutController::class, 'success'])->name('checkout.success');
        Route::get('/checkout/payment-failed/{order}', [CheckoutController::class, 'paymentFailed'])->name('checkout.payment_failed');
        Route::post('/checkout/orders/{order}/retry-payment', [CheckoutController::class, 'retryPayment'])->middleware('throttle:10,1')->name('checkout.retry_payment');
        Route::post('/checkout/orders/{order}/switch-to-cod', [CheckoutController::class, 'switchToCod'])->middleware('throttle:10,1')->name('checkout.switch_to_cod');

        // Customer Account
        Route::prefix('account')->name('account.')->group(function () {
            Route::get('/orders', [CustomerOrderController::class, 'index'])->name('orders.index');
            Route::get('/orders/{order}/cancellation-summary', [CustomerOrderController::class, 'cancellationSummary'])->name('orders.cancellation-summary');
            Route::post('/orders/{order}/cancel', [CustomerOrderController::class, 'cancel'])->middleware('throttle:10,1')->name('orders.cancel');
            Route::get('/orders/{order}', [AccountController::class, 'showOrder'])->name('orders.show');
            Route::post('/orders/{order}/feedback', [\App\Http\Controllers\Customer\OrderFeedbackController::class, 'store'])->name('orders.feedback.store');
            Route::post('/orders/{order}/delivery-decision', [CustomerOrderController::class, 'deliveryDecision'])->name('orders.delivery-decision');
            Route::get('/orders/{order}/status-poll', [CustomerOrderController::class, 'statusPoll'])->name('orders.status-poll');
            Route::post('/orders/{order}/reorder', [CustomerOrderController::class, 'reorder'])->name('orders.reorder');
            Route::post('/orders/{order}/items/{orderItem}/replacement', [CustomerOrderController::class, 'requestReplacement'])->middleware('throttle:10,1')->name('orders.replacement.store');
            Route::post('/replacements/{replacement}/cancel', [CustomerOrderController::class, 'cancelReplacement'])->name('replacements.cancel');
            Route::get('/orders/{order}/invoice', [AccountController::class, 'invoice'])->name('orders.invoice');
            Route::get('/wallet', [\App\Http\Controllers\Customer\WalletController::class, 'index'])->name('wallet');
            Route::get('/reviews', [AccountController::class, 'reviews'])->name('reviews');
            Route::get('/tickets', [AccountController::class, 'tickets'])->name('tickets');
            Route::get('/change-password', [AccountController::class, 'changePassword'])->name('change-password');
            Route::resource('addresses', AddressController::class);
        });
    });

    // Unified Auth Routes (Rate limited against brute-force & OTP bombing)
    Route::post('/auth/check-user', [OtpController::class, 'checkUser'])->name('auth.check')->middleware('throttle:20,1');
    Route::post('/auth/send-otp', [OtpController::class, 'sendOtp'])->name('auth.otp.send')->middleware('throttle:auth-otp-send');
    Route::post('/auth/verify-otp', [OtpController::class, 'verifyOtp'])->name('auth.otp.verify')->middleware('throttle:auth-attempt');

    // Webhook Routes (Exempt from Session Auth)
    Route::post('/checkout/razorpay/webhook', [\App\Http\Controllers\Customer\CheckoutController::class, 'razorpayWebhook'])->name('checkout.razorpay.webhook');

    require __DIR__.'/auth.php';
};

// ─── 3. REGISTER ALL ROUTES DEFINITIONS ─────────────────────────────────────
$registerStaffRoutes();
$registerCustomerRoutes();

// ─── EMAIL TEST ROUTE (Local Development Only) ───────────────
if (app()->environment('local')) {
    Route::get('/test-email', function () {
        $to      = config('services.brevo.sender_email');
        $subject = 'ShopCalm Test Email';
        $html    = '<h2 style="font-family:sans-serif;">Hello from ShopCalm 👋</h2><p style="font-family:sans-serif;">Brevo integration is working successfully.</p>';
        $text    = "Hello from ShopCalm.\nBrevo integration is working successfully.";

        app(\App\Services\EmailService::class)->sendEmail($to, $subject, $html, $text);

        return response()->json([
            'status'  => 'sent',
            'message' => "Test email dispatched to {$to}.",
        ]);
    });
}
