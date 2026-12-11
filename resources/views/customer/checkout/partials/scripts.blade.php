@push('scripts')
<script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>
<script src="https://unpkg.com/leaflet@1.9.4/dist/leaflet.js" crossorigin=""></script>
@php
    $checkoutConfig = [
        'codEligibility' => $codEligibility ?? ['is_cod_allowed' => true, 'cod_block_code' => null, 'cod_block_message' => null],
        'shippingFee' => (float) ($shippingFee ?? 0),
        'resolvedCodFee' => (float) ($resolvedCodFee ?? 40),
        'csrfToken' => csrf_token(),
        'grandTotal' => (float) ($grandTotal ?? 0),
        'freeShippingMin' => (float) \App\Models\Setting::get('free_shipping_min', 499),
        'initialAddrType' => ($activeAddr ?? null) ? ($activeAddr->type ?? 'home') : 'home',
        'appName' => config('app.name', 'ShopCalm'),
        'subtotal' => (float) ($subtotal ?? 0),
        'walletBalance' => (float) (isset($userWallet) ? $userWallet->balance : 0),
        'codFlatFee' => (float) \App\Models\Setting::get('cod_flat_fee', 40),
        'totalDiscount' => (float) ($totalDiscount ?? 0),
        'offerDiscount' => (float) ($offerDiscount ?? 0),
        'userName' => auth()->user()->name ?? '',
        'userPhone' => auth()->user()->mobile_number ?? '',
        'locationiqKeys' => \App\Services\LocationiqService::getActiveKeys(),
        'locationiqFallbackKey' => \App\Models\Setting::get('locationiq_api_key') ?: (config('services.locationiq.key') ?: 'pk.8fcbbfbdafcf2d840b41ffd3c60e443f'),
        'addresses' => $addresses ?? [],
        'routes' => [
            'placeOrder' => route('checkout.place-order'),
            'razorpayVerify' => route('checkout.razorpay.verify'),
            'toggleWallet' => route('checkout.toggle-wallet'),
            'applyCoupon' => route('checkout.apply-coupon'),
            'removeCoupon' => route('checkout.remove-coupon'),
            'deliveryCheck' => route('delivery.check'),
            'saveAddress' => route('checkout.save-address'),
        ],
    ];
@endphp
<script>
window.CHECKOUT_CONFIG = @json($checkoutConfig);
</script>
<script src="{{ asset('js/checkout.js') }}?v={{ @filemtime(public_path('js/checkout.js')) ?: '1' }}"></script>
@endpush
