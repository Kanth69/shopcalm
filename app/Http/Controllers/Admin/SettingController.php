<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Setting;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;

class SettingController extends Controller
{
    public function index()
    {
        $user = auth('admin')->user() ?? auth()->user();
        if (!$user || !$user->isSuperAdmin()) {
            abort(403, 'Unauthorized. Super Admin access required for Store Settings.');
        }

        $settings = Setting::getAll();
        $brevoQuota = app(\App\Services\EmailService::class)->getAccountQuota();

        return view('admin.settings.index', compact('settings', 'brevoQuota'));
    }

    public function update(Request $request)
    {
        $user = auth('admin')->user() ?? auth()->user();
        if (!$user || !$user->isSuperAdmin()) {
            abort(403, 'Unauthorized. Super Admin access required for Store Settings.');
        }

        // Check if PHP rejected the uploaded file before validation (e.g. exceeds upload_max_filesize)
        foreach (['logo' => 'Main Storefront Logo', 'favicon' => 'Browser Tab Favicon'] as $fileKey => $label) {
            if (isset($_FILES[$fileKey]) && ($_FILES[$fileKey]['error'] ?? UPLOAD_ERR_OK) !== UPLOAD_ERR_OK && ($_FILES[$fileKey]['error'] ?? UPLOAD_ERR_NO_FILE) !== UPLOAD_ERR_NO_FILE) {
                $errCode = $_FILES[$fileKey]['error'];
                $errMsg = match ($errCode) {
                    UPLOAD_ERR_INI_SIZE, UPLOAD_ERR_FORM_SIZE => "{$label} upload failed: The selected file exceeds the server maximum upload size limit (" . ini_get('upload_max_filesize') . "). Please choose a smaller image (under 5 MB).",
                    UPLOAD_ERR_PARTIAL => "{$label} upload failed: The file was only partially uploaded. Please try again.",
                    default => "{$label} upload failed (PHP upload error code {$errCode}). Please try another image file.",
                };
                \App\Http\Controllers\Api\V1\HomeController::clearCache();

        return back()->withInput()->withErrors([$fileKey => $errMsg])->with('error', $errMsg);
            }
        }

        $validated = $request->validate([
            'store_name'                  => 'nullable|string|max:255',
            'invoice_company_name'        => 'nullable|string|max:255',
            'invoice_gstin'               => 'nullable|string|max:50',
            'invoice_cin'                 => 'nullable|string|max:50',
            'tagline'                     => 'nullable|string|max:500',
            'copyright_text'              => 'nullable|string|max:255',
            'support_hours'               => 'nullable|string|max:255',
            'contact_email'               => 'nullable|email|max:255',
            'contact_phone'               => 'nullable|string|max:50',
            'address'                     => 'nullable|string|max:500',
            'currency'                    => 'nullable|string|max:10',
            'currency_symbol'             => 'nullable|string|max:5',
            'logo'                        => 'nullable|file|mimes:jpeg,png,jpg,gif,svg,webp,ico,bmp,jfif,avif|max:10240',
            'favicon'                     => 'nullable|file|mimes:jpeg,png,jpg,gif,svg,webp,ico,bmp,jfif,avif|max:5120',
            'enable_trust_badges'         => 'nullable|string',
            'enable_cod'                         => 'nullable|string',
            'cod_block_active_order'             => 'nullable|string',
            'cod_max_consecutive_cancellations'  => 'nullable|integer|min:0|max:20',
            'free_shipping_min'           => 'nullable|numeric',
            'default_shipping_fee'        => 'nullable|numeric|min:0',
            'cod_flat_fee'                => 'nullable|numeric|min:0',
            'enable_flash_sale'           => 'nullable|string',
            'flash_sale_end_time'         => 'nullable|string',
            'flash_sale_title'            => 'nullable|string|max:255',
            'trust_badge_1_title'         => 'nullable|string|max:100',
            'trust_badge_1_desc'          => 'nullable|string|max:150',
            'trust_badge_2_title'         => 'nullable|string|max:100',
            'trust_badge_2_desc'          => 'nullable|string|max:150',
            'trust_badge_3_title'         => 'nullable|string|max:100',
            'trust_badge_3_desc'          => 'nullable|string|max:150',
            'trust_badge_4_title'         => 'nullable|string|max:100',
            'trust_badge_4_desc'          => 'nullable|string|max:150',
            'allow_customer_cancellation' => 'nullable|string',
            'facebook_url'                => 'nullable|url|max:255',
            'instagram_url'               => 'nullable|url|max:255',
            'twitter_url'                 => 'nullable|url|max:255',
            'linkedin_url'                => 'nullable|url|max:255',
            'youtube_url'                 => 'nullable|url|max:255',
            'sticker_welcome_hug'         => 'nullable|file|mimes:webp,png,jpg,jpeg,gif|max:2048',
            'sticker_empty_cart'          => 'nullable|file|mimes:webp,png,jpg,jpeg,gif|max:2048',
            'sticker_no_orders'           => 'nullable|file|mimes:webp,png,jpg,jpeg,gif|max:2048',
            'sticker_empty_wishlist'      => 'nullable|file|mimes:webp,png,jpg,jpeg,gif|max:2048',
            'sticker_no_results'          => 'nullable|file|mimes:webp,png,jpg,jpeg,gif|max:2048',
            'sticker_order_confirmed'     => 'nullable|file|mimes:webp,png,jpg,jpeg,gif|max:2048',
            'sticker_forgot_password'     => 'nullable|file|mimes:webp,png,jpg,jpeg,gif|max:2048',
            'sticker_payment_failed'      => 'nullable|file|mimes:webp,png,jpg,jpeg,gif|max:2048',
            'sticker_no_offers'           => 'nullable|file|mimes:webp,png,jpg,jpeg,gif|max:2048',
        ], [
            'favicon.mimes' => 'Browser Tab Favicon must be a valid image or icon file (PNG, JPG, JPEG, ICO, WEBP, SVG, or GIF).',
            'favicon.max'   => 'Browser Tab Favicon is too large (:max KB max / 5 MB). Please upload an image under 5 MB.',
            'favicon.uploaded' => 'Browser Tab Favicon failed to upload. Please check that the file is under 5 MB and in PNG, JPG, ICO, WEBP, or SVG format.',
            'logo.mimes'    => 'Main Storefront Logo must be a valid image file (PNG, JPG, JPEG, SVG, WEBP, or GIF).',
            'logo.max'      => 'Main Storefront Logo is too large (maximum 10 MB allowed).',
            'logo.uploaded' => 'Main Storefront Logo failed to upload. Please check the file size (max 10 MB) and format.',
        ]);

        $changedFields = [];
        foreach ($validated as $key => $value) {
            if (str_starts_with($key, 'sticker_')) {
                if ($request->hasFile($key)) {
                    $disk = \App\Support\Media::disk();
                    $oldValue = Setting::get($key);
                    if ($oldValue && Storage::disk($disk)->exists($oldValue)) {
                        Storage::disk($disk)->delete($oldValue);
                    }
                    $storedPath = $request->file($key)->store('stickers/custom', $disk);
                    Setting::set($key, $storedPath);
                    $changedFields[] = ucwords(str_replace('_', ' ', $key));
                }
                continue;
            }
            if (in_array($key, ['logo', 'favicon'], true)) {
                if ($request->hasFile($key)) {
                    $oldValue = Setting::get($key);
                    if ($oldValue && Storage::disk(\App\Support\Media::disk())->exists($oldValue)) {
                        Storage::disk(\App\Support\Media::disk())->delete($oldValue);
                    }
                    $storedPath = $request->file($key)->store('settings', \App\Support\Media::disk());
                    Setting::set($key, $storedPath);
                    $changedFields[] = ucfirst($key) . ' Image';

                    if ($key === 'favicon') {
                        try {
                            @copy(Storage::disk(\App\Support\Media::disk())->path($storedPath), public_path('favicon.ico'));
                            @copy(Storage::disk(\App\Support\Media::disk())->path($storedPath), public_path('favicon.png'));
                        } catch (\Throwable $e) {
                            // Ignore if public/favicon is not writable
                        }
                    }
                }
                continue;
            }
            if ($value !== Setting::get($key)) {
                Setting::set($key, $value);
                $changedFields[] = ucwords(str_replace('_', ' ', $key));
            }
        }

        // Record security audit if sensitive store configurations changed
        if (!empty($changedFields)) {
            $adminUser = auth('admin')->user() ?? auth()->user();
            $adminName = $adminUser ? $adminUser->name : 'Super Admin';
            $adminEmail = $adminUser ? $adminUser->email : 'superadmin@shopcalm.in';
            $ip = $request->ip();

            \Illuminate\Support\Facades\Log::warning("[SECURITY AUDIT] Store Settings modified by {$adminName} ({$adminEmail}) from IP: {$ip}", [
                'admin_id'    => $adminUser?->id,
                'admin_email' => $adminEmail,
                'ip'          => $ip,
                'fields'      => $changedFields,
                'timestamp'   => now()->toIso8601String(),
            ]);

            try {
                app(\App\Services\EmailService::class)->sendSecurityAlert('Store Settings & Business Details Updated', [
                    'admin_name'  => $adminName,
                    'admin_email' => $adminEmail,
                    'ip_address'  => $ip,
                    'user_agent'  => $request->userAgent() ?? 'Unknown Agent',
                    'timestamp'   => now()->format('d M Y, h:i A T'),
                    'changes'     => $changedFields,
                ]);
            } catch (\Throwable $e) {
                // Non-blocking
            }
        }

        \App\Http\Controllers\Api\V1\HomeController::clearCache();

        return back()
            ->with('toast', ['type' => 'success', 'title' => 'Settings Saved', 'message' => 'Store settings updated successfully.'])
            ->with('success', 'Store settings updated successfully.');
    }

    /**
     * Real-Time AJAX endpoint to query Brevo credits & plan metrics.
     */
    public function getBrevoCredits()
    {
        $quota = app(\App\Services\EmailService::class)->getAccountQuota();
        return response()->json($quota);
    }

    /**
     * AJAX endpoint to trigger a Brevo REST API verification test email.
     */
    public function sendTestEmail(Request $request)
    {
        $request->validate([
            'email' => 'required|email|max:255',
        ]);

        $result = app(\App\Services\EmailService::class)->sendTestEmail($request->email);

        if ($result['success'] ?? false) {
            return response()->json([
                'success' => true,
                'message' => "Verification test email sent to {$request->email} via " . strtoupper($result['driver'] ?? 'BREVO API') . "!",
                'driver'  => $result['driver'] ?? 'brevo',
            ]);
        }

        return response()->json([
            'success' => false,
            'message' => "Failed to dispatch test email. Error code: " . ($result['status'] ?? '500'),
        ], 422);
    }
}
