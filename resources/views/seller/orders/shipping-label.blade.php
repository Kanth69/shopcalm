<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Shipping Label {{ $fulfillment->sub_order_number ?? $order->order_number }} - ShopCalm</title>
    <script src="https://cdn.jsdelivr.net/npm/jsbarcode@3.11.5/dist/JsBarcode.all.min.js"></script>
    <style>
        * {
            box-sizing: border-box;
            margin: 0;
            padding: 0;
            -webkit-print-color-adjust: exact !important;
            print-color-adjust: exact !important;
        }
        body {
            font-family: -apple-system, BlinkMacSystemFont, "Segoe UI", Roboto, Arial, sans-serif;
            background-color: #f1f5f9;
            color: #000000;
            display: flex;
            flex-direction: column;
            align-items: center;
            padding: 20px;
        }
        .toolbar {
            width: 100mm;
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-bottom: 12px;
            gap: 8px;
        }
        .btn {
            display: inline-flex;
            align-items: center;
            gap: 6px;
            padding: 6px 14px;
            font-size: 13px;
            font-weight: 700;
            border-radius: 20px;
            cursor: pointer;
            border: 1px solid #cbd5e1;
            text-decoration: none;
        }
        .btn-print { background: #0f172a; color: #ffffff; border-color: #0f172a; }
        .btn-close { background: #ffffff; color: #475569; }
        .thermal-label {
            width: 100mm;
            min-height: 148mm;
            max-height: 150mm;
            background: #ffffff;
            border: 2px solid #000000;
            padding: 4mm 5mm;
            display: flex;
            flex-direction: column;
            justify-content: space-between;
            overflow: hidden;
            box-shadow: 0 4px 15px rgba(0,0,0,0.1);
        }
        .header-row {
            display: flex;
            justify-content: space-between;
            align-items: center;
            border-bottom: 2px solid #000000;
            padding-bottom: 2.5mm;
            margin-bottom: 2mm;
        }
        .brand-title {
            font-size: 13pt;
            font-weight: 900;
            letter-spacing: -0.5px;
            text-transform: uppercase;
        }
        .hub-badge {
            border: 1.5px solid #000000;
            padding: 1px 6px;
            font-size: 7.5pt;
            font-weight: 800;
            text-transform: uppercase;
        }
        .barcode-section {
            text-align: center;
            border-bottom: 2px solid #000000;
            padding-bottom: 2mm;
            margin-bottom: 2mm;
        }
        .barcode-svg {
            max-width: 100%;
            height: 40px;
        }
        .barcode-text {
            font-family: monospace;
            font-size: 9.5pt;
            font-weight: 800;
            letter-spacing: 1px;
            margin-top: 2px;
        }
        .payment-banner {
            border: 2px solid #000000;
            padding: 2.5mm;
            text-align: center;
            margin-bottom: 2.5mm;
        }
        .payment-cod {
            background: #000000;
            color: #ffffff;
        }
        .payment-prepaid {
            background: #ffffff;
            color: #000000;
        }
        .payment-title {
            font-size: 11.5pt;
            font-weight: 900;
            letter-spacing: 0.4px;
            text-transform: uppercase;
        }
        .payment-sub {
            font-size: 8pt;
            font-weight: 700;
        }
        .routing-row {
            display: flex;
            border-bottom: 1.5px solid #000000;
            padding-bottom: 2mm;
            margin-bottom: 2mm;
            font-size: 7.5pt;
        }
        .routing-col { flex: 1; }
        .routing-col:last-child {
            text-align: right;
            border-left: 1.5px solid #000000;
            padding-left: 3mm;
        }
        .ship-to-box {
            border: 2px solid #000000;
            padding: 3mm;
            margin-bottom: 2mm;
            background: #ffffff;
        }
        .section-label {
            font-size: 7pt;
            font-weight: 900;
            text-transform: uppercase;
            letter-spacing: 0.5px;
            margin-bottom: 1.5mm;
            border-bottom: 1px solid #000000;
            padding-bottom: 1mm;
        }
        .customer-name {
            font-size: 11.5pt;
            font-weight: 900;
            line-height: 1.2;
            margin-bottom: 1mm;
        }
        .customer-address {
            font-size: 8.5pt;
            line-height: 1.3;
            font-weight: 600;
        }
        .customer-city-zip {
            font-size: 10pt;
            font-weight: 900;
            margin-top: 1.5mm;
            text-transform: uppercase;
        }
        .customer-phone {
            font-size: 10pt;
            font-weight: 900;
            margin-top: 2mm;
            background: #000000;
            color: #ffffff;
            padding: 1mm 2.5mm;
            display: inline-block;
        }
        .items-section {
            border-bottom: 1.5px solid #000000;
            padding-bottom: 2mm;
            margin-bottom: 2mm;
            flex-grow: 1;
        }
        .items-table {
            width: 100%;
            border-collapse: collapse;
            font-size: 7.5pt;
        }
        .items-table th {
            text-align: left;
            border-bottom: 1px solid #000000;
            font-weight: 800;
            padding-bottom: 1mm;
            text-transform: uppercase;
        }
        .items-table td {
            padding-top: 1mm;
            vertical-align: top;
        }
        .footer-row {
            font-size: 7pt;
            padding-top: 1.5mm;
            border-top: 1.5px dashed #000000;
            line-height: 1.35;
        }
        @media print {
            body { background: none; padding: 0; margin: 0; }
            .toolbar { display: none !important; }
            .thermal-label {
                border: 1.5px solid #000000;
                box-shadow: none;
                width: 100mm;
                height: 148mm;
                page-break-after: avoid;
                page-break-inside: avoid;
            }
            @page { size: 100mm 150mm; margin: 0mm; }
        }
    </style>
</head>
<body>
    @php
        $subNumber = $fulfillment->sub_order_number ?? $order->order_number;
        $collectible = (float) ($fulfillment->collectible_amount ?? 0);
        $isCod = strtolower((string) $order->payment_method) === 'cod' && $collectible > 0 && strtolower((string) $order->payment_status) !== 'paid';
    @endphp

    <div class="toolbar">
        <button onclick="window.print()" class="btn btn-print">Print 4x6 Label</button>
        <button onclick="window.close()" class="btn btn-close">Close</button>
    </div>

    <div class="thermal-label">
        <div>
            <div class="header-row">
                <span class="brand-title">ShopCalm</span>
                <span class="hub-badge">BLR Pickup Parcel</span>
            </div>

            <div class="barcode-section">
                <svg id="subOrderBarcode" class="barcode-svg"></svg>
                <div class="barcode-text">{{ $subNumber }}</div>
            </div>

            <div class="payment-banner {{ $isCod ? 'payment-cod' : 'payment-prepaid' }}">
                @if($isCod)
                    <div class="payment-title">COD COLLECT: RS. {{ number_format($collectible, 2) }}</div>
                    <div class="payment-sub">Collect cash/UPI for this parcel</div>
                @else
                    <div class="payment-title">PREPAID ORDER - DO NOT COLLECT CASH</div>
                    <div class="payment-sub">Parcel Value: Rs. {{ number_format($fulfillment->subtotal_amount ?? $sellerItems->sum('total_price'), 2) }}</div>
                @endif
            </div>

            <div class="routing-row">
                <div class="routing-col">
                    <strong>Parent Order:</strong> {{ $order->order_number }}<br>
                    <strong>Date:</strong> {{ $order->created_at->format('d M Y') }}
                </div>
                <div class="routing-col">
                    <strong>Rider:</strong> {{ $fulfillment->rider_name ?? 'Pending Assign' }}<br>
                    <strong>Slot:</strong> {{ $fulfillment->delivery_slot ?? 'Express BLR' }}
                </div>
            </div>

            <div class="ship-to-box">
                <div class="section-label">Deliver To (Customer)</div>
                <div class="customer-name">{{ $order->shipping_name }}</div>
                <div class="customer-address">
                    {{ trim(($order->shipping_house_no ?? '') . ' ' . ($order->shipping_street ?? '')) }}<br>
                    {{ $order->shipping_address }}
                </div>
                <div class="customer-city-zip">
                    {{ $order->shipping_city }} - {{ $order->shipping_zip }}
                </div>
                <div class="customer-phone">MOB: {{ $order->shipping_phone }}</div>
            </div>
        </div>

        <div class="items-section">
            <div class="section-label">Items in This Parcel ({{ $sellerItems->sum('quantity') }} Units)</div>
            <table class="items-table">
                <thead>
                    <tr>
                        <th>Item</th>
                        <th style="text-align: center; width: 35px;">Qty</th>
                    </tr>
                </thead>
                <tbody>
                    @foreach($sellerItems as $item)
                        <tr>
                            <td>
                                <strong>{{ $item->product_name }}</strong>
                                @if($item->selected_option) ({{ $item->selected_option }}) @endif
                            </td>
                            <td style="text-align: center;"><strong>x{{ $item->quantity }}</strong></td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>

        <div class="footer-row">
            <strong>Pickup &amp; Return Shop:</strong> {{ $profile->shop_name }},
            {{ $profile->pickup_address_line1 }},
            @if($profile->pickup_address_line2) {{ $profile->pickup_address_line2 }}, @endif
            {{ $profile->pickup_city }} - {{ $profile->pickup_pincode }} | Ph: {{ $profile->pickup_mobile }}
        </div>
    </div>

    <script>
        if (typeof JsBarcode !== 'undefined') {
            JsBarcode('#subOrderBarcode', '{{ $subNumber }}', {
                format: 'CODE128',
                width: 1.6,
                height: 36,
                displayValue: false,
                margin: 0
            });
        }
    </script>
</body>
</html>
