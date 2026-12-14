<?php

namespace App\Support;

use App\Models\Setting;

class Media
{
    public const STICKER_DEFAULTS = [
        'welcome_hug'     => 'shopcalm-welcome-hug.webp',
        'empty_cart'      => 'shopcalm-empty-cart.webp',
        'no_orders'       => 'shopcalm-no-orders.webp',
        'empty_wishlist'  => 'shopcalm-empty-wishlist.webp',
        'no_results'      => 'shopcalm-no-results.webp',
        'order_confirmed' => 'shopcalm-order-confirmed.webp',
        'forgot_password' => 'shopcalm-forgot-password.webp',
        'payment_failed'  => 'shopcalm-payment-failed.webp',
        'no_offers'       => 'shopcalm-no-offers.webp',
    ];
    /**
     * Determine whether Cloudflare R2 is active for media uploads and delivery.
     */
    public static function isR2Enabled(): bool
    {
        return config('filesystems.default') === 'r2'
            && !empty(config('filesystems.disks.r2.key'))
            && !empty(config('filesystems.disks.r2.secret'))
            && !empty(config('filesystems.disks.r2.bucket'))
            && !empty(config('filesystems.disks.r2.endpoint'));
    }

    /**
     * Active disk for customer-facing media uploads ('r2' when configured, else 'public').
     */
    public static function disk(): string
    {
        return self::isR2Enabled() ? 'r2' : 'public';
    }

    /**
     * Resolve a stored relative media path to a public URL (R2 CDN when enabled, else local /storage).
     */
    public static function url(?string $path): ?string
    {
        if (empty($path)) {
            return null;
        }

        $trimmed = trim($path);
        if (str_starts_with($trimmed, 'http://') || str_starts_with($trimmed, 'https://')) {
            return $trimmed;
        }

        $cleanPath = ltrim($trimmed, '/');
        if (str_starts_with($cleanPath, 'storage/')) {
            $cleanPath = substr($cleanPath, strlen('storage/'));
        }

        $r2Url = rtrim((string) config('filesystems.disks.r2.url'), '/');
        if (self::isR2Enabled() && $r2Url !== '') {
            return $r2Url . '/' . $cleanPath;
        }

        return asset('storage/' . $cleanPath);
    }

    /**
     * Resolve a ShopCalm sticker filename to R2 CDN URL (respecting Admin Settings overrides).
     */
    public static function stickerUrl(string $filename): string
    {
        $cleanName = ltrim($filename, '/');
        $matchedKey = array_search($cleanName, self::STICKER_DEFAULTS, true);
        if ($matchedKey !== false) {
            $customPath = Setting::get("sticker_{$matchedKey}");
            if (!empty($customPath)) {
                $resolved = self::url($customPath);
                if ($resolved) {
                    return $resolved;
                }
            }
        }

        $r2Url = rtrim((string) config('filesystems.disks.r2.url'), '/');
        if (self::isR2Enabled() && $r2Url !== '') {
            return $r2Url . '/stickers/' . $cleanName;
        }

        return asset('images/stickers/' . $cleanName);
    }

    /**
     * Resolve a ShopCalm sticker by slot key (e.g. 'empty_cart', 'no_orders').
     */
    public static function stickerUrlByKey(string $key): string
    {
        $defaultFile = self::STICKER_DEFAULTS[$key] ?? ('shopcalm-' . str_replace('_', '-', $key) . '.webp');
        return self::stickerUrl($defaultFile);
    }
}
