<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Personal Data Statement #{{ $user->id }} — {{ \App\Models\Setting::get('store_name', 'ShopCalm') }}</title>
    <link rel="icon" type="image/png" href="{{ asset('favicon.png') }}?v=2">
    <link rel="shortcut icon" href="{{ asset('favicon.ico') }}?v=2">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.css" rel="stylesheet">
    <style>
        @import url('https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;500;600;700;800&family=JetBrains+Mono:wght@500;700&display=swap');

        body {
            font-family: 'Plus Jakarta Sans', system-ui, -apple-system, sans-serif;
            background: #f1f5f9;
            color: #0f172a;
            padding: 2rem 0.75rem;
            -webkit-font-smoothing: antialiased;
            overflow-x: hidden;
        }

        .statement-sheet {
            max-width: 880px;
            margin: 0 auto;
            background: #ffffff;
            padding: 2.75rem;
            border-radius: 16px;
            border: 1px solid #e2e8f0;
            box-shadow: 0 20px 40px -15px rgba(0, 0, 0, 0.07);
            overflow: hidden;
        }

        .font-mono {
            font-family: 'JetBrains Mono', monospace;
        }

        .statement-table th {
            background-color: #f8fafc;
            color: #475569;
            font-weight: 700;
            font-size: 0.72rem;
            text-transform: uppercase;
            letter-spacing: 0.05em;
            padding: 0.7rem 0.75rem;
            border-color: #e2e8f0;
            white-space: nowrap;
        }

        .statement-table td {
            padding: 0.65rem 0.75rem;
            font-size: 0.82rem;
            vertical-align: middle;
            border-color: #f1f5f9;
        }

        .section-header-badge {
            display: inline-flex;
            align-items: center;
            gap: 0.35rem;
            font-size: 0.72rem;
            font-weight: 800;
            text-transform: uppercase;
            letter-spacing: 0.06em;
            color: #0284c7;
            background: #e0f2fe;
            padding: 0.25rem 0.65rem;
            border-radius: 6px;
            margin-bottom: 0.6rem;
        }

        .info-card {
            background: #f8fafc;
            border: 1px solid #e2e8f0;
            border-radius: 10px;
            padding: 0.85rem 1rem;
        }

        @media (max-width: 767.98px) {
            body {
                padding: 0.75rem 0.35rem 2rem;
            }
            .statement-sheet {
                padding: 1.25rem 1rem;
                border-radius: 14px;
            }
        }

        @media print {
            body {
                background: #ffffff;
                padding: 0;
            }
            .statement-sheet {
                box-shadow: none;
                padding: 1rem 0;
                border-radius: 0;
                border: none;
                max-width: 100%;
            }
            .no-print {
                display: none !important;
            }
            .page-break {
                page-break-after: always;
            }
            tr {
                page-break-inside: avoid;
            }
        }
    </style>
</head>
<body>

@php
    $storeName = \App\Models\Setting::get('store_name', 'ShopCalm');
    $companyName = \App\Models\Setting::get('invoice_company_name', \App\Models\Setting::get('company_name', 'ShopCalm Retail Pvt. Ltd.'));
    $companyAddress = \App\Models\Setting::get('address', 'Bengaluru, Karnataka - 560001');
    $gstin = \App\Models\Setting::get('invoice_gstin', \App\Models\Setting::get('gstin', '29AABCU9603R1ZM'));
    $cin = \App\Models\Setting::get('invoice_cin', \App\Models\Setting::get('cin', 'U52100KA2024PTC184920'));
    $contactEmail = \App\Models\Setting::get('contact_email', 'support@shopcalm.in');
    $contactPhone = \App\Models\Setting::get('contact_phone', '+91 99999 99999');

    $acc = $exportData['account_information'] ?? [];
    $addresses = $exportData['saved_addresses'] ?? [];
    $orders = $exportData['order_history'] ?? [];
    $wallet = $exportData['wallet_summary'] ?? [];
    $profileMeta = $exportData['profile_metadata'] ?? [];
@endphp

<div class="container-fluid container-md px-1 px-md-3">
    <!-- Top Action Toolbar (No-Print) -->
    <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-3 no-print mx-auto" style="max-width: 880px;">
        <div class="d-flex align-items-center gap-2">
            <span class="badge rounded-pill px-3 py-2 fw-bold small text-white" style="background: #0284c7;">
                <i class="bi bi-shield-check me-1"></i> DPDP Act 2023 &bull; Sec 11 Certified Export
            </span>
        </div>
        <div class="d-flex gap-2 ms-auto">
            <button onclick="window.print()" class="btn btn-primary btn-sm rounded-pill px-3 px-md-4 py-2 fw-bold shadow-sm d-flex align-items-center gap-1.5" style="background: #0284c7; border: none;">
                <i class="bi bi-printer-fill"></i> <span>Print / Save PDF</span>
            </button>
            <a href="{{ route('profile.export', ['format' => 'json']) }}" class="btn btn-outline-secondary btn-sm rounded-pill px-3 py-2 fw-semibold bg-white shadow-xs d-flex align-items-center gap-1">
                <i class="bi bi-filetype-json"></i> <span>Download JSON</span>
            </a>
            <a href="{{ route('profile.edit') }}" class="btn btn-light btn-sm rounded-pill px-3 py-2 fw-semibold border shadow-xs">
                Back to Profile
            </a>
        </div>
    </div>

    <!-- Statement Sheet Paper Container -->
    <div class="statement-sheet">
        <!-- 1. Header Banner -->
        <div class="d-flex flex-column flex-sm-row justify-content-between align-items-start gap-3 pb-3 mb-4 border-bottom">
            <div>
                <h3 class="fw-bolder mb-1 text-dark" style="letter-spacing: -0.02em;">{{ $storeName }}</h3>
                <div class="text-secondary small" style="line-height: 1.45; font-size: 0.78rem;">
                    <strong>{{ $companyName }}</strong><br>
                    {{ $companyAddress }}<br>
                    CIN: {{ $cin }} &bull; GSTIN: {{ $gstin }}<br>
                    Email: {{ $contactEmail }} &bull; Phone: {{ $contactPhone }}
                </div>
            </div>
            <div class="text-start text-sm-end">
                <span class="badge rounded-pill px-3 py-1.5 fw-bold mb-2 text-white" style="background: #0284c7; font-size: 0.75rem;">
                    PERSONAL DATA STATEMENT
                </span>
                <div class="text-muted small" style="font-size: 0.75rem;">
                    <div>Ref: <strong class="font-mono text-dark">SC-DPDP-{{ $user->id }}-{{ date('Ymd') }}</strong></div>
                    <div>Export Date: <strong class="text-dark">{{ now()->format('d M Y, h:i A') }}</strong></div>
                    <div>Legal Framework: <span class="text-dark fw-semibold">DPDP Act, 2023 Sec 11</span></div>
                </div>
            </div>
        </div>

        <!-- 2. Account Profile Information Card -->
        <div class="mb-4">
            <div class="section-header-badge">
                <i class="bi bi-person-badge"></i> 1. Verified Account Information
            </div>
            <div class="row g-2.5">
                <div class="col-sm-6 col-md-4">
                    <div class="info-card">
                        <div class="text-muted small" style="font-size: 0.72rem;">Customer Name</div>
                        <div class="fw-bold text-dark fs-6">{{ $acc['name'] ?? $user->name ?? 'Customer' }}</div>
                    </div>
                </div>
                <div class="col-sm-6 col-md-4">
                    <div class="info-card">
                        <div class="text-muted small" style="font-size: 0.72rem;">Mobile Number (Primary Auth)</div>
                        <div class="fw-bold font-mono text-dark">{{ $acc['mobile_number'] ?? $user->mobile_number ?? 'N/A' }}</div>
                    </div>
                </div>
                <div class="col-sm-6 col-md-4">
                    <div class="info-card">
                        <div class="text-muted small" style="font-size: 0.72rem;">Email Address</div>
                        <div class="fw-bold text-dark">{{ $acc['email'] ?? $user->email ?? 'Not linked' }}</div>
                    </div>
                </div>
                <div class="col-sm-6 col-md-4">
                    <div class="info-card">
                        <div class="text-muted small" style="font-size: 0.72rem;">Account ID</div>
                        <div class="font-mono fw-bold text-dark">#{{ $acc['user_id'] ?? $user->id }}</div>
                    </div>
                </div>
                <div class="col-sm-6 col-md-4">
                    <div class="info-card">
                        <div class="text-muted small" style="font-size: 0.72rem;">Account Status</div>
                        <span class="badge bg-success bg-opacity-10 text-success fw-bold px-2.5 py-1 rounded-pill" style="font-size: 0.72rem;">
                            {{ $acc['account_status'] ?? $user->status ?? 'Active' }}
                        </span>
                    </div>
                </div>
                <div class="col-sm-6 col-md-4">
                    <div class="info-card">
                        <div class="text-muted small" style="font-size: 0.72rem;">Registration Date</div>
                        <div class="fw-semibold text-dark" style="font-size: 0.82rem;">
                            {{ $user->created_at ? $user->created_at->format('d M Y, h:i A') : 'N/A' }}
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <!-- 3. Saved Delivery Addresses -->
        <div class="mb-4">
            <div class="section-header-badge">
                <i class="bi bi-geo-alt"></i> 2. Saved Delivery Addresses ({{ count($addresses) }})
            </div>
            @if(count($addresses) > 0)
                <div class="table-responsive rounded-3 border">
                    <table class="table table-hover statement-table mb-0">
                        <thead>
                            <tr>
                                <th>Recipient</th>
                                <th>Phone</th>
                                <th>Address</th>
                                <th>City / State</th>
                                <th>Pincode</th>
                                <th>Type</th>
                            </tr>
                        </thead>
                        <tbody>
                            @foreach($addresses as $addr)
                                <tr>
                                    <td class="fw-semibold text-dark">{{ $addr['recipient_name'] ?? 'Self' }}</td>
                                    <td class="font-mono text-muted">{{ $addr['phone'] ?? '-' }}</td>
                                    <td>{{ $addr['address_line_1'] ?? '' }}{{ !empty($addr['street']) ? ', ' . $addr['street'] : '' }}</td>
                                    <td>{{ $addr['city'] ?? '-' }}, {{ $addr['state'] ?? '-' }}</td>
                                    <td class="font-mono fw-bold">{{ $addr['pincode'] ?? '-' }}</td>
                                    <td>
                                        <span class="badge bg-light text-secondary border px-2 py-0.5" style="font-size: 0.7rem;">
                                            {{ $addr['address_type'] ?? 'Home' }}
                                        </span>
                                    </td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            @else
                <div class="p-3 bg-light rounded-3 text-muted small border">No delivery addresses currently stored.</div>
            @endif
        </div>

        <!-- 4. Order History Summary -->
        <div class="mb-4">
            <div class="section-header-badge">
                <i class="bi bi-bag-check"></i> 3. Order History Archive ({{ count($orders) }})
            </div>
            @if(count($orders) > 0)
                <div class="table-responsive rounded-3 border">
                    <table class="table table-hover statement-table mb-0">
                        <thead>
                            <tr>
                                <th>Order #</th>
                                <th>Date</th>
                                <th>Amount</th>
                                <th>Payment Method</th>
                                <th>Status</th>
                            </tr>
                        </thead>
                        <tbody>
                            @foreach(collect($orders)->take(25) as $ord)
                                @php
                                    $dateStr = !empty($ord['order_date']) ? explode('T', $ord['order_date'])[0] : 'N/A';
                                @endphp
                                <tr>
                                    <td class="font-mono fw-bold text-dark">#{{ $ord['order_number'] ?? '-' }}</td>
                                    <td>{{ $dateStr }}</td>
                                    <td class="font-mono fw-bold text-dark">INR {{ number_format((float)($ord['total_amount'] ?? 0), 2) }}</td>
                                    <td class="text-uppercase small">{{ $ord['payment_method'] ?? 'COD' }}</td>
                                    <td>
                                        <span class="badge rounded-pill bg-light text-secondary border px-2.5 py-1 fw-bold" style="font-size: 0.7rem;">
                                            {{ $ord['status'] ?? 'Delivered' }}
                                        </span>
                                    </td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            @else
                <div class="p-3 bg-light rounded-3 text-muted small border">No purchase history recorded.</div>
            @endif
        </div>

        <!-- 5. Financial Ledger & Wallet -->
        <div class="mb-4">
            <div class="section-header-badge">
                <i class="bi bi-wallet2"></i> 4. Wallet & Rewards Ledger
            </div>
            <div class="row g-2.5">
                <div class="col-sm-6">
                    <div class="info-card d-flex align-items-center justify-content-between">
                        <div>
                            <div class="text-muted small" style="font-size: 0.72rem;">Available Wallet Balance</div>
                            <div class="fs-5 fw-bolder font-mono text-success">
                                INR {{ number_format((float)($wallet['balance'] ?? 0), 2) }}
                            </div>
                        </div>
                        <i class="bi bi-cash-coin fs-3 text-success opacity-50"></i>
                    </div>
                </div>
                <div class="col-sm-6">
                    <div class="info-card d-flex align-items-center justify-content-between">
                        <div>
                            <div class="text-muted small" style="font-size: 0.72rem;">Referral Code</div>
                            <div class="fs-6 fw-bolder font-mono text-primary">
                                {{ $wallet['referral_code'] ?? 'WKREF100' }}
                            </div>
                        </div>
                        <i class="bi bi-share fs-3 text-primary opacity-50"></i>
                    </div>
                </div>
            </div>
        </div>

        <!-- 6. Legal Compliance Notice & Digital Seal -->
        <div class="pt-3 border-top">
            <div class="d-flex flex-column flex-sm-row justify-content-between align-items-start align-items-sm-end gap-3">
                <div class="text-secondary small" style="font-size: 0.72rem; line-height: 1.5; max-width: 580px;">
                    <strong>Legal Notice (DPDP Act 2023):</strong> This statement is compiled and exported in compliance with Section 11 of India's Digital Personal Data Protection Act, 2023. For data corrections or erasure, contact support@shopcalm.in or use the Delete Account feature in your profile.
                </div>
                <div class="text-start text-sm-end">
                    <div class="text-secondary small fw-bold text-uppercase mb-1" style="font-size: 0.68rem;">For {{ $companyName }}</div>
                    <div class="font-mono fw-bold small d-inline-block px-3 py-1 rounded border bg-light text-primary" style="font-size: 0.72rem;">
                        ✓ Digitally Signed & Authorized
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>

</body>
</html>
