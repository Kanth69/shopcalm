@extends('marketing.layouts.app')

@section('title', 'Push Notifications')
@section('header', 'Push Notifications & Campaign Manager')
@section('subheader', 'Compose mobile push alerts, test live lock-screen previews, and broadcast to customer devices.')

@section('actions')
    <a href="{{ route('marketing.dashboard') }}" class="btn btn-sm btn-outline-secondary rounded-pill px-3 py-1.5 fw-semibold d-inline-flex align-items-center gap-1.5" style="font-size: 0.82rem;">
        <i class="bi bi-speedometer2"></i>
        <span>Analytics Dashboard</span>
    </a>
@endsection

@push('styles')
<style>
    /* 📱 Interactive iPhone Mockup */
    .phone-mockup-wrapper {
        width: 100%;
        max-width: 320px;
        margin: 0 auto;
    }
    .phone-frame {
        background: #0f172a;
        border: 10px solid #1e293b;
        border-radius: 44px;
        box-shadow: 0 25px 60px -15px rgba(0, 0, 0, 0.35), 0 0 0 1px rgba(255, 255, 255, 0.08);
        overflow: hidden;
        position: relative;
    }
    .phone-notch {
        position: absolute;
        top: 0;
        left: 50%;
        transform: translateX(-50%);
        width: 120px;
        height: 18px;
        background: #1e293b;
        border-bottom-left-radius: 12px;
        border-bottom-right-radius: 12px;
        z-index: 20;
    }
    .phone-screen {
        background: linear-gradient(180deg, #1e293b 0%, #334155 50%, #0f172a 100%);
        min-height: 500px;
        position: relative;
        padding-top: 22px;
        padding-bottom: 22px;
    }
    .phone-notification-card {
        background: rgba(255, 255, 255, 0.95);
        backdrop-filter: blur(16px);
        -webkit-backdrop-filter: blur(16px);
        border: 1px solid rgba(255, 255, 255, 0.85);
        box-shadow: 0 10px 25px -5px rgba(0, 0, 0, 0.25);
        border-radius: 16px;
        padding: 12px 14px;
    }
    .phone-home-indicator {
        position: absolute;
        bottom: 8px;
        left: 50%;
        transform: translateX(-50%);
        width: 100px;
        height: 4px;
        background: rgba(255, 255, 255, 0.7);
        border-radius: 2px;
    }

    /* ⚡ Preset Pill Buttons */
    .preset-pill-btn {
        transition: all 0.2s cubic-bezier(.4,0,.2,1);
        border: 1.5px solid var(--border);
        background: #ffffff;
        color: var(--slate-600);
        font-size: 0.83rem;
        font-weight: 600;
        padding: 8px 16px;
        border-radius: var(--radius-pill);
        display: inline-flex;
        align-items: center;
        gap: 6px;
        cursor: pointer;
    }
    .preset-pill-btn:hover {
        border-color: var(--primary);
        color: #be185d;
        background: var(--primary-subtle);
        transform: translateY(-1px);
        box-shadow: 0 4px 10px rgba(236, 72, 153, 0.12);
    }
    .preset-pill-btn.active {
        background: var(--primary);
        border-color: var(--primary);
        color: #ffffff !important;
        box-shadow: 0 4px 14px rgba(236, 72, 153, 0.35) !important;
    }

    /* Form & Spacing refinements */
    .form-control-custom {
        padding: 9px 14px;
        font-size: 0.9rem;
        border-radius: var(--radius-sm);
        border: 1px solid var(--border);
    }
    .form-control-custom:focus {
        border-color: var(--primary);
        box-shadow: 0 0 0 3px rgba(236, 72, 153, 0.15);
    }
</style>
@endpush

@section('content')

<form action="{{ route('marketing.notifications.send') }}" method="POST" id="pushBroadcastForm">
    @csrf

    <input type="hidden" name="campaign_type" id="campaignTypeInput" value="seasonal">

    <!-- 1. Campaign Preset Pills -->
    <div class="card border-0 shadow-sm rounded-4 mb-4 bg-white">
        <div class="card-body p-4">
            <label class="form-label fw-bold text-dark small text-uppercase mb-3" style="font-size: 0.72rem; letter-spacing: 0.5px;">
                Step 1: Choose Campaign Type
            </label>
            <div class="d-flex flex-wrap gap-2.5" id="presetButtons">
                <button type="button" class="preset-pill-btn active" data-preset="seasonal">
                    Festive &amp; Seasonal
                </button>
                <button type="button" class="preset-pill-btn" data-preset="flash_sale">
                    Flash Sale (40% OFF)
                </button>
                <button type="button" class="preset-pill-btn" data-preset="new_arrivals">
                    New Arrivals
                </button>
                <button type="button" class="preset-pill-btn" data-preset="custom">
                    <i class="bi bi-pencil-square"></i> Custom Campaign
                </button>
            </div>
        </div>
    </div>

    <div class="row g-4 mb-4">
        <!-- Composer Left Column -->
        <div class="col-lg-7">
            <!-- 2. Multi-Language Content Composer -->
            <div class="card border-0 shadow-sm rounded-4 mb-4 bg-white">
                <div class="card-header bg-white py-3 px-4 border-bottom d-flex align-items-center justify-content-between flex-wrap gap-2">
                    <h6 class="mb-0 fw-bold text-dark">Step 2: Notification Copy (Multi-Language)</h6>
                    <span class="badge bg-indigo-subtle text-primary border rounded-pill px-3 py-1" style="font-size: 11px;">
                        1 Broadcast &rarr; Auto-matched per User
                    </span>
                </div>
                <div class="card-body p-4">
                    <input type="hidden" name="target_language" id="languageSelect" value="all">

                    <div class="alert alert-light border rounded-3 py-2 px-3 mb-3 small text-muted" style="font-size: 0.78rem;">
                        English is the default fallback for everyone. Optionally add Telenglish, Hinglish, or Kanglish copy in the tabs below &mdash; empty tabs automatically fall back to English.
                    </div>

                    <!-- Language Variant Tabs -->
                    <ul class="nav nav-pills gap-2 mb-3" id="langTabs" role="tablist">
                        <li class="nav-item" role="presentation">
                            <button class="nav-link active rounded-pill px-3 py-2 fw-semibold small" id="tab-en" data-bs-toggle="pill" data-bs-target="#pane-en" data-lang="en" type="button" role="tab">
                                English (Default) <span class="text-warning">*</span>
                            </button>
                        </li>
                        <li class="nav-item" role="presentation">
                            <button class="nav-link rounded-pill px-3 py-2 fw-semibold small border" id="tab-te" data-bs-toggle="pill" data-bs-target="#pane-te" data-lang="te" type="button" role="tab">
                                Telugu (Telenglish)
                            </button>
                        </li>
                        <li class="nav-item" role="presentation">
                            <button class="nav-link rounded-pill px-3 py-2 fw-semibold small border" id="tab-hi" data-bs-toggle="pill" data-bs-target="#pane-hi" data-lang="hi" type="button" role="tab">
                                Hindi (Hinglish)
                            </button>
                        </li>
                        <li class="nav-item" role="presentation">
                            <button class="nav-link rounded-pill px-3 py-2 fw-semibold small border" id="tab-kn" data-bs-toggle="pill" data-bs-target="#pane-kn" data-lang="kn" type="button" role="tab">
                                Kannada (Kanglish)
                            </button>
                        </li>
                    </ul>

                    <div class="tab-content mb-3">
                        <!-- English (Default Required) -->
                        <div class="tab-pane fade show active" id="pane-en" role="tabpanel">
                            <div class="mb-3">
                                <label class="form-label fw-semibold text-dark small mb-2">English Title (Default) <span class="text-danger">*</span></label>
                                <input type="text" name="title" id="pushTitleInput" class="form-control form-control-custom lang-title-input" data-lang="en" placeholder="e.g. Festive Season Mega Deals Are Live!" value="Festive Season Mega Deals Are Live!" required maxlength="255">
                            </div>
                            <div>
                                <label class="form-label fw-semibold text-dark small mb-2">English Message Body (Default) <span class="text-danger">*</span></label>
                                <textarea name="body" id="pushBodyInput" class="form-control form-control-custom lang-body-input" data-lang="en" rows="3" placeholder="Explore trending styles and exclusive bundle offers. Tap to shop now!" required maxlength="1000">Explore trending styles and exclusive bundle offers. Tap to shop now!</textarea>
                            </div>
                        </div>

                        <!-- Telugu (Optional Telenglish) -->
                        <div class="tab-pane fade" id="pane-te" role="tabpanel">
                            <div class="mb-3">
                                <label class="form-label fw-semibold text-dark small mb-2">Telugu / Telenglish Title (Optional)</label>
                                <input type="text" name="translations[te][title]" id="pushTitleTe" class="form-control form-control-custom lang-title-input" data-lang="te" placeholder="e.g. Festive Mega Deals Live Ayyayi! (Optional)" maxlength="255">
                            </div>
                            <div>
                                <label class="form-label fw-semibold text-dark small mb-2">Telugu / Telenglish Body (Optional)</label>
                                <textarea name="translations[te][body]" id="pushBodyTe" class="form-control form-control-custom lang-body-input" data-lang="te" rows="3" placeholder="e.g. Trending collections &amp; special combo offers stock ayipoye lopu ipude order cheyyandi!" maxlength="1000"></textarea>
                            </div>
                        </div>

                        <!-- Hindi (Optional Hinglish) -->
                        <div class="tab-pane fade" id="pane-hi" role="tabpanel">
                            <div class="mb-3">
                                <label class="form-label fw-semibold text-dark small mb-2">Hindi / Hinglish Title (Optional)</label>
                                <input type="text" name="translations[hi][title]" id="pushTitleHi" class="form-control form-control-custom lang-title-input" data-lang="hi" placeholder="e.g. Festive Mega Deals Live Ho Chuke Hain! (Optional)" maxlength="255">
                            </div>
                            <div>
                                <label class="form-label fw-semibold text-dark small mb-2">Hindi / Hinglish Body (Optional)</label>
                                <textarea name="translations[hi][body]" id="pushBodyHi" class="form-control form-control-custom lang-body-input" data-lang="hi" rows="3" placeholder="e.g. Trending styles aur special combo offers par heavy discount. Abhi tap karein!" maxlength="1000"></textarea>
                            </div>
                        </div>

                        <!-- Kannada (Optional Kanglish) -->
                        <div class="tab-pane fade" id="pane-kn" role="tabpanel">
                            <div class="mb-3">
                                <label class="form-label fw-semibold text-dark small mb-2">Kannada / Kanglish Title (Optional)</label>
                                <input type="text" name="translations[kn][title]" id="pushTitleKn" class="form-control form-control-custom lang-title-input" data-lang="kn" placeholder="e.g. Festive Mega Deals Live Aagide! (Optional)" maxlength="255">
                            </div>
                            <div>
                                <label class="form-label fw-semibold text-dark small mb-2">Kannada / Kanglish Body (Optional)</label>
                                <textarea name="translations[kn][body]" id="pushBodyKn" class="form-control form-control-custom lang-body-input" data-lang="kn" rows="3" placeholder="e.g. Trending collections mattu special combo offers stock mugiyuva munche eegale shop maadi!" maxlength="1000"></textarea>
                            </div>
                        </div>
                    </div>

                    <!-- Rich Banner Image URL -->
                    <div class="mb-1">
                        <label class="form-label fw-semibold text-dark small mb-2">Banner Image URL (Optional)</label>
                        <input type="url" name="banner_image" id="pushImageInput" class="form-control form-control-custom" placeholder="https://shopcalm.in/storage/banners/festive-sale.webp" value="{{ old('banner_image') }}">
                        <div class="form-text small text-muted mt-2" style="font-size: 0.78rem;">Optional image shown on Android &amp; iOS expanded push alerts.</div>
                    </div>
                </div>
            </div>

            <!-- 3. Automated Routing & Target Audience Summary -->
            <div class="card border-0 shadow-sm rounded-4 mb-4 bg-white">
                <div class="card-header bg-white py-3 px-4 border-bottom d-flex align-items-center justify-content-between">
                    <h6 class="mb-0 fw-bold text-dark">Step 3: Audience &amp; In-App Destination</h6>
                    <span class="badge bg-success-subtle text-success border border-success-subtle rounded-pill px-3 py-1 small">
                        Auto-Configured
                    </span>
                </div>
                <div class="card-body p-4">
                    <!-- Auto-Configured Summary Box -->
                    <div class="p-3 rounded-4 bg-light border d-flex flex-wrap align-items-center justify-content-between gap-3 mb-2">
                        <div>
                            <div class="fw-bold text-dark small mb-1" id="autoPresetSummaryTitle">
                                Festive &amp; Seasonal Broadcast
                            </div>
                            <div class="text-muted small" style="font-size: 0.8rem;" id="autoPresetSummaryDesc">
                                Targeting: <strong>All Active Devices (Localized)</strong> &bull; Tapping opens: <strong>Offers Hub</strong>
                            </div>
                        </div>
                        <button type="button" class="btn btn-sm btn-outline-secondary rounded-pill px-3 py-2 fw-semibold d-flex align-items-center gap-2" id="toggleAdvancedBtn" style="font-size: 0.8rem;">
                            <i class="bi bi-sliders"></i>
                            <span id="toggleBtnText">Customize Manually</span>
                        </button>
                    </div>

                    <!-- Hidden Manual Override Section (Collapsible) -->
                    <div id="advancedSection" class="d-none pt-3">
                        <div class="row g-3 mb-3">
                            <div class="col-md-6">
                                <label class="form-label fw-semibold text-dark small mb-2">Gender</label>
                                <select name="target_gender" id="genderSelect" class="form-select rounded-3">
                                    <option value="all" selected>All Genders</option>
                                    <option value="Female">Female Only</option>
                                    <option value="Male">Male Only</option>
                                </select>
                            </div>

                            <div class="col-md-6">
                                <label class="form-label fw-semibold text-dark small mb-2">Age Filter</label>
                                <select name="target_age_group" id="ageSelect" class="form-select rounded-3">
                                    <option value="all" selected>All Ages</option>
                                    <option value="under_25">Under 25 Yrs</option>
                                    <option value="25_40">25 - 40 Yrs</option>
                                    <option value="over_40">40+ Yrs</option>
                                </select>
                            </div>
                        </div>

                        <input type="hidden" name="target_activity" id="activitySelect" value="all">
                        <div class="row g-3 mb-3">
                            <div class="col-md-12">
                                <label class="form-label fw-semibold text-dark small mb-2">Tapping Opens</label>
                                <select name="destination_type" id="destinationType" class="form-select rounded-3" required>
                                    <option value="offers" selected>Offers &amp; Deals Hub</option>
                                    <option value="home">App Home Screen</option>
                                    <option value="category">Specific Category</option>
                                    <option value="cart">Cart Screen</option>
                                </select>
                            </div>
                        </div>

                        <div class="mb-2 d-none" id="categoryGroup">
                            <label class="form-label fw-semibold text-dark small mb-2">Category</label>
                            <select name="category_id" id="categorySelect" class="form-select rounded-3">
                                <option value="" disabled selected>-- Choose Category --</option>
                                @foreach($categories as $cat)
                                    <option value="{{ $cat->id }}">{{ $cat->name }}</option>
                                @endforeach
                            </select>
                        </div>
                    </div>
                </div>
            </div>

            <!-- 4. Submit Broadcast Box -->
            <div class="card border-0 shadow-sm rounded-4 mb-4 bg-white">
                <div class="card-body p-4 d-flex flex-wrap align-items-center justify-content-between gap-3">
                    <div>
                        @if(isset($isSuperAdmin) && $isSuperAdmin)
                            <div class="fw-bold text-dark d-flex align-items-center gap-2 mb-0.5">
                                <i class="bi bi-shield-check text-success fs-5"></i>
                                <span>Super Admin Broadcast</span>
                            </div>
                            <small class="text-muted" style="font-size: 0.78rem;">Push alert will be dispatched to all matching active phones instantly.</small>
                        @else
                            <div class="fw-bold text-dark d-flex align-items-center gap-2 mb-0.5">
                                <i class="bi bi-shield-exclamation text-warning fs-5"></i>
                                <span>Submit for Admin Review</span>
                            </div>
                            <small class="text-muted" style="font-size: 0.78rem;">Push draft will be queued for Super Admin approval before broadcast.</small>
                        @endif
                    </div>

                    <div>
                        @if(isset($isSuperAdmin) && $isSuperAdmin)
                            <button type="submit" class="btn btn-primary rounded-pill px-4 py-2 fw-bold shadow-sm d-flex align-items-center gap-2" id="pushSubmitBtn" data-confirm-title="Broadcast Push Now?" data-confirm-text="This push notification will be sent to all matching customer devices right away." data-confirm-btn="Yes, Broadcast Now">
                                <i class="bi bi-send-fill"></i>
                                <span>Broadcast Push Now</span>
                            </button>
                        @else
                            <button type="submit" class="btn btn-primary rounded-pill px-4 py-2 fw-bold shadow-sm d-flex align-items-center gap-2" id="pushSubmitBtn" data-confirm-title="Submit for Approval?" data-confirm-text="This push notification draft will be queued for Super Admin approval." data-confirm-btn="Yes, Submit Draft">
                                <i class="bi bi-send-check-fill"></i>
                                <span>Submit for Approval</span>
                            </button>
                        @endif
                    </div>
                </div>
            </div>
        </div>

        <!-- Right Column: Clean Phone Mockup Preview -->
        <div class="col-lg-5">
            <div class="sticky-top" style="top: 88px; z-index: 10;">
                <div class="d-flex align-items-center justify-content-between mb-3 px-2">
                    <span class="text-muted small fw-semibold text-uppercase" style="font-size: 0.72rem; letter-spacing: 0.5px;">Live Lock-Screen Preview</span>
                    <div class="btn-group btn-group-sm" role="group" aria-label="Preview OS Toggle">
                        <button type="button" class="btn btn-primary rounded-start-pill px-3 py-1 fw-semibold active" id="previewOsIos" data-os="ios" style="font-size: 0.72rem;">iOS</button>
                        <button type="button" class="btn btn-outline-secondary rounded-end-pill px-3 py-1 fw-semibold" id="previewOsAndroid" data-os="android" style="font-size: 0.72rem;">Android</button>
                    </div>
                </div>

                <!-- Phone Frame -->
                <div class="phone-mockup-wrapper mx-auto">
                    <div class="phone-frame shadow-lg">
                        <div class="phone-notch"></div>
                        <div class="phone-screen">
                            <!-- Status Bar -->
                            <div class="phone-status-bar d-flex justify-content-between px-4 pt-3 text-white small">
                                <span class="fw-bold" id="phoneTime">09:41</span>
                                <div class="d-flex gap-2 align-items-center">
                                    <i class="bi bi-reception-4" style="font-size: 11px;"></i>
                                    <i class="bi bi-wifi" style="font-size: 11px;"></i>
                                    <i class="bi bi-battery-full" style="font-size: 13px;"></i>
                                </div>
                            </div>

                            <!-- Lock Screen Clock -->
                            <div class="text-center text-white my-3">
                                <div class="display-5 fw-bold" id="phoneClock" style="letter-spacing: -1px;">09:41</div>
                                <div class="small opacity-75 mt-1" style="font-size: 11px;">{{ date('l, F j') }}</div>
                            </div>

                            <!-- Floating Push Banner Preview -->
                            <div class="mx-3 phone-notification-card text-dark shadow-sm" id="phoneNotificationCard">
                                <div class="d-flex align-items-center justify-content-between mb-2">
                                    <div class="d-flex align-items-center gap-2">
                                        <div class="shadow-xs d-flex align-items-center justify-content-center overflow-hidden flex-shrink-0 bg-white border" style="width: 24px; height: 24px; border-radius: 6px;">
                                            <img src="{{ asset('images/logo-icon.png') }}" alt="ShopCalm" class="w-100 h-100" style="object-fit: contain; padding: 1px;">
                                        </div>
                                        <span class="fw-bold text-dark" id="previewAppName" style="font-size: 11.5px; letter-spacing: 0.4px;">SHOPCALM</span>
                                        <span class="text-muted d-none" id="previewAndroidMeta" style="font-size: 10.5px;">&bull; now</span>
                                    </div>
                                    <span class="text-muted" id="previewIosTime" style="font-size: 10.5px;">now</span>
                                    <i class="bi bi-chevron-down text-muted d-none" id="previewAndroidChevron" style="font-size: 11px;"></i>
                                </div>

                                <div class="fw-bold text-dark mb-1" id="previewTitle" style="font-size: 13px; line-height: 1.35; display: -webkit-box; -webkit-line-clamp: 2; -webkit-box-orient: vertical; overflow: hidden;">
                                    Festive Season Mega Deals Are Live!
                                </div>

                                <div class="text-secondary small mb-2" id="previewBody" style="font-size: 12px; line-height: 1.4; display: -webkit-box; -webkit-line-clamp: 3; -webkit-box-orient: vertical; overflow: hidden;">
                                    Explore trending styles and exclusive bundle offers. Tap to shop now!
                                </div>

                                <div class="notification-banner-preview rounded-3 overflow-hidden d-none mt-2" id="previewBannerContainer">
                                    <img src="" id="previewBannerImg" class="w-100" style="max-height: 125px; object-fit: cover;" alt="Notification Banner" onerror="document.getElementById('previewBannerContainer').classList.add('d-none');">
                                </div>
                            </div>

                            <div class="phone-home-indicator"></div>
                        </div>
                    </div>
                </div>

                <div class="text-center mt-3">
                    <span class="badge bg-light text-secondary border rounded-pill px-3 py-1 fw-semibold" id="previewCharCounter" style="font-size: 0.72rem;">
                        Title: 0/50 &bull; Body: 0/120
                    </span>
                </div>
                <div class="text-center mt-2 text-muted small" style="font-size: 0.75rem;">
                    <i class="bi bi-info-circle me-1"></i> Renders accurately across Android 12+ and iOS 16+ lock-screens.
                </div>
            </div>
        </div>
    </div>
</form>

<!-- Full Campaign History Table -->
<div class="card border-0 shadow-sm rounded-4 overflow-hidden mb-5 bg-white">
    <div class="card-header bg-white py-3 px-4 border-bottom d-flex align-items-center justify-content-between flex-wrap gap-3">
        <div class="d-flex align-items-center gap-2">
            <i class="bi bi-clock-history text-primary fs-5"></i>
            <h6 class="mb-0 fw-bold text-dark">Campaign Submission &amp; Sent Log</h6>
        </div>
        <span class="badge bg-light text-dark border px-2.5 py-1 rounded-pill font-monospace small">
            Total Campaigns: {{ $notifications->total() }}
        </span>
    </div>

    <div class="table-responsive">
        <table class="table table-hover align-middle mb-0">
            <thead class="table-light text-muted small text-uppercase">
                <tr>
                    <th class="ps-4 py-2.5" style="width: 32%; font-size: 0.72rem; letter-spacing: 0.5px;">Notification Message</th>
                    <th class="py-2.5" style="font-size: 0.72rem; letter-spacing: 0.5px;">Type</th>
                    <th class="py-2.5" style="font-size: 0.72rem; letter-spacing: 0.5px;">Audience &amp; Lang</th>
                    <th class="py-2.5" style="font-size: 0.72rem; letter-spacing: 0.5px;">Destination</th>
                    <th class="text-center py-2.5" style="font-size: 0.72rem; letter-spacing: 0.5px;">Status</th>
                    <th class="text-center py-2.5" style="font-size: 0.72rem; letter-spacing: 0.5px;">Delivered</th>
                    <th class="py-2.5" style="font-size: 0.72rem; letter-spacing: 0.5px;">Submitted By</th>
                    <th class="text-end pe-4 py-2.5" style="font-size: 0.72rem; letter-spacing: 0.5px;">Date</th>
                </tr>
            </thead>
            <tbody>
                @forelse($notifications as $item)
                    <tr>
                        <td class="ps-4 py-3">
                            <div class="d-flex align-items-start gap-2.5">
                                @if($item->banner_image)
                                    <img src="{{ $item->banner_image }}" class="rounded-3 border flex-shrink-0" style="width: 42px; height: 42px; object-fit: cover;" alt="Banner">
                                @else
                                    <div class="rounded-3 bg-light border d-flex align-items-center justify-content-center text-primary flex-shrink-0" style="width: 42px; height: 42px; min-width: 42px;">
                                        <i class="bi bi-bell fs-5"></i>
                                    </div>
                                @endif
                                <div>
                                    <div class="fw-bold text-dark mb-0.5" style="font-size: 0.85rem;">{{ $item->title }}</div>
                                    <div class="text-secondary small text-truncate" style="max-width: 300px; font-size: 0.78rem;" title="{{ $item->body }}">
                                        {{ $item->body }}
                                    </div>
                                </div>
                            </div>
                        </td>

                        <td class="py-3">
                            @if($item->campaign_type === 'birthday')
                                <span class="badge bg-warning-subtle text-dark border border-warning-subtle rounded-pill small px-2.5 py-1">🎂 Birthday</span>
                            @elseif($item->campaign_type === 'seasonal')
                                <span class="badge bg-danger-subtle text-danger border border-danger-subtle rounded-pill small px-2.5 py-1" style="background:#ffe4e6;">🌸 Festive</span>
                            @elseif($item->campaign_type === 'flash_sale')
                                <span class="badge bg-danger text-white rounded-pill small px-2.5 py-1">⚡ Flash Sale</span>
                            @elseif($item->campaign_type === 'dormant')
                                <span class="badge bg-dark text-white rounded-pill small px-2.5 py-1">👋 Win-Back</span>
                            @elseif($item->campaign_type === 'wallet_expiry')
                                <span class="badge bg-success-subtle text-success border border-success-subtle rounded-pill small px-2.5 py-1">💰 Wallet</span>
                            @else
                                <span class="badge bg-light text-secondary border rounded-pill small px-2.5 py-1">🎯 Custom</span>
                            @endif
                        </td>

                        <td class="py-3">
                            <div class="d-flex flex-wrap gap-1">
                                <!-- Language Tag -->
                                @if($item->target_language === 'te')
                                    <span class="badge bg-primary text-white rounded-pill small px-2 py-0.5">తెలుగు</span>
                                @elseif($item->target_language === 'hi')
                                    <span class="badge bg-warning text-dark rounded-pill small px-2 py-0.5">हिंदी</span>
                                @elseif($item->target_language === 'ta')
                                    <span class="badge bg-info text-dark rounded-pill small px-2 py-0.5">தமிழ்</span>
                                @elseif($item->target_language === 'kn')
                                    <span class="badge bg-secondary text-white rounded-pill small px-2 py-0.5">ಕನ್ನಡ</span>
                                @else
                                    <span class="badge bg-light text-dark border rounded-pill small px-2 py-0.5">🌐 All</span>
                                @endif

                                @if($item->target_gender === 'Male')
                                    <span class="badge bg-info-subtle text-info rounded-pill small px-2 py-0.5">Male</span>
                                @elseif($item->target_gender === 'Female')
                                    <span class="badge bg-danger-subtle text-danger rounded-pill small px-2 py-0.5">Female</span>
                                @endif

                                @if($item->target_age_group === 'birthday_month')
                                    <span class="badge bg-warning-subtle text-warning rounded-pill small px-2 py-0.5">Birthday</span>
                                @endif

                                @if($item->target_activity === 'dormant')
                                    <span class="badge bg-dark text-white rounded-pill small px-2 py-0.5">Dormant</span>
                                @endif
                            </div>
                        </td>

                        <td class="py-3">
                            @if($item->destination_type === 'category' && $item->category)
                                <span class="badge bg-primary-subtle text-primary rounded-pill px-2.5 py-1">📁 {{ $item->category->name }}</span>
                            @elseif($item->destination_type === 'offers')
                                <span class="badge bg-warning-subtle text-warning rounded-pill px-2.5 py-1">🏷️ Offers Hub</span>
                            @elseif($item->destination_type === 'cart')
                                <span class="badge bg-success-subtle text-success rounded-pill px-2.5 py-1">🛒 Cart Screen</span>
                            @else
                                <span class="badge bg-light text-dark border rounded-pill px-2.5 py-1">🏠 App Home</span>
                            @endif
                        </td>

                        <td class="text-center py-3">
                            @if($item->isPending())
                                <span class="badge bg-warning-subtle text-warning border border-warning-subtle rounded-pill small px-2.5 py-1">
                                    <i class="bi bi-hourglass-split me-1"></i> Pending
                                </span>
                            @elseif($item->isApproved())
                                <span class="badge bg-success-subtle text-success border border-success-subtle rounded-pill small px-2.5 py-1">
                                    <i class="bi bi-check2-circle me-1"></i> Broadcast
                                </span>
                            @elseif($item->isRejected())
                                <span class="badge bg-danger-subtle text-danger border border-danger-subtle rounded-pill small px-2.5 py-1" title="{{ $item->rejection_reason }}">
                                    <i class="bi bi-x-circle me-1"></i> Rejected
                                </span>
                            @endif
                        </td>

                        <td class="text-center py-3">
                            @if($item->isApproved())
                                <span class="fw-bold text-dark small">{{ number_format($item->recipient_count) }}</span>
                                <small class="text-muted d-block" style="font-size: 11px;">phones</small>
                            @else
                                <span class="text-muted small">—</span>
                            @endif
                        </td>

                        <td class="py-3">
                            <small class="fw-semibold text-dark" style="font-size: 0.8rem;">{{ optional($item->sender)->name ?? 'Marketing Staff' }}</small>
                            @if($item->isApproved() && $item->approver)
                                <small class="text-muted d-block" style="font-size: 10px;">Approved by {{ $item->approver->name }}</small>
                            @endif
                        </td>

                        <td class="text-end pe-4 py-3 text-nowrap">
                            <span class="text-dark small fw-semibold" style="font-size: 0.8rem;">{{ $item->created_at->format('d M Y') }}</span>
                            <small class="text-muted d-block" style="font-size: 11px;">{{ $item->created_at->format('h:i A') }}</small>
                        </td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="8" class="text-center py-5 text-muted">
                            <i class="bi bi-bell-slash fs-3 d-block mb-2 text-muted"></i>
                            No push campaigns recorded yet. Use the composer above to launch your first push alert!
                        </td>
                    </tr>
                @endforelse
            </tbody>
        </table>
    </div>

    @if($notifications->hasPages())
        <div class="card-footer bg-white border-top py-3 px-4">
            {{ $notifications->links() }}
        </div>
    @endif
</div>
@endsection

@push('scripts')
<script>
document.addEventListener('DOMContentLoaded', function () {
    const pushTitleInput = document.getElementById('pushTitleInput');
    const pushBodyInput = document.getElementById('pushBodyInput');
    const pushImageInput = document.getElementById('pushImageInput');
    const campaignTypeInput = document.getElementById('campaignTypeInput');
    const languageSelect = document.getElementById('languageSelect');
    const genderSelect = document.getElementById('genderSelect');
    const pushTitleTe = document.getElementById('pushTitleTe');
    const pushBodyTe = document.getElementById('pushBodyTe');
    const pushTitleHi = document.getElementById('pushTitleHi');
    const pushBodyHi = document.getElementById('pushBodyHi');
    const pushTitleKn = document.getElementById('pushTitleKn');
    const pushBodyKn = document.getElementById('pushBodyKn');
    const ageSelect = document.getElementById('ageSelect');
    const activitySelect = document.getElementById('activitySelect');
    const destinationType = document.getElementById('destinationType');
    const categoryGroup = document.getElementById('categoryGroup');
    const categorySelect = document.getElementById('categorySelect');

    const autoPresetSummaryTitle = document.getElementById('autoPresetSummaryTitle');
    const autoPresetSummaryDesc = document.getElementById('autoPresetSummaryDesc');
    const toggleAdvancedBtn = document.getElementById('toggleAdvancedBtn');
    const advancedSection = document.getElementById('advancedSection');
    const toggleBtnText = document.getElementById('toggleBtnText');

    const previewTitle = document.getElementById('previewTitle');
    const previewBody = document.getElementById('previewBody');
    const previewBannerContainer = document.getElementById('previewBannerContainer');
    const previewBannerImg = document.getElementById('previewBannerImg');

    // Campaign Presets (Broadcast only; lifecycle automations live in /marketing/automations)
    const presets = {
        seasonal: {
            title_label: 'Festive & Seasonal Broadcast',
            desc_label: 'Targeting: All Active Devices (Localized) • Tapping opens: Offers Hub',
            en: { title: 'Festive Season Mega Deals Are Live!', body: 'Explore trending styles and exclusive bundle offers. Tap to shop now!' },
            te: { title: 'Festive Mega Deals Live Ayyayi!', body: 'Trending styles & special combo offers stock ayipoye lopu ipude shop cheyyandi!' },
            hi: { title: 'Festive Mega Deals Live Ho Chuke Hain!', body: 'Trending styles aur special combo offers par heavy discount. Abhi tap karein!' },
            kn: { title: 'Festive Mega Deals Live Aagide!', body: 'Trending collections mattu special combo offers stock mugiyuva munche eegale shop maadi!' },
            gender: 'all', age: 'all', activity: 'all', destination: 'offers'
        },
        flash_sale: {
            title_label: 'Flash Sale Broadcast',
            desc_label: 'Targeting: All Active Devices (Localized) • Tapping opens: Offers Hub',
            en: { title: '3-Hour Lightning Flash Sale - Flat 40% OFF!', body: 'Limited stock flash sale is live now across top categories. Grab yours before it ends!' },
            te: { title: '3 Hours Flash Sale - Flat 40% OFF!', body: 'Limited stock matrame undi! Offer aipoye lopu ipude order cheskondi.' },
            hi: { title: '3 Ghante Ki Flash Sale - Flat 40% OFF!', body: 'Limited stock bacha hai! Offer khatam hone se pehle abhi order karein.' },
            kn: { title: '3 Gante Flash Sale - Flat 40% OFF!', body: 'Limited stock maatra ide! Offer mugiyuva munche eegale order maadi.' },
            gender: 'all', age: 'all', activity: 'all', destination: 'offers'
        },
        new_arrivals: {
            title_label: 'New Arrivals Broadcast',
            desc_label: 'Targeting: All Active Devices (Localized) • Tapping opens: Home Screen',
            en: { title: 'Fresh New Arrivals Just Landed!', body: 'Check out our newest collection handpicked for you. Tap to explore now!' },
            te: { title: 'Fresh New Arrivals Vachesayi!', body: 'Mee kosam kotha collections ready ga unnayi. Ipude open chesi chudandi!' },
            hi: { title: 'Fresh New Arrivals Aa Chuke Hain!', body: 'Aapke liye bilkul naya collection ready hai. Abhi tap karke dekhein!' },
            kn: { title: 'Fresh New Arrivals Bandide!', body: 'Nimmagaagi hosa collection ready ide. Eegale open maadi nodi!' },
            gender: 'all', age: 'all', activity: 'all', destination: 'home'
        },
        custom: {
            title_label: 'Custom Broadcast Campaign',
            desc_label: 'Manual Filters Active • Configure audience & copy below',
            en: { title: 'Special Storewide Offer - Today Only!', body: 'Shop your favorites with exclusive savings today. Tap to open ShopCalm!' },
            te: { title: 'Special Storewide Offer - Today Only!', body: 'Ee roju matrame special discount undi. Ipude ShopCalm open cheyyandi!' },
            hi: { title: 'Special Storewide Offer - Sirf Aaj!', body: 'Sirf aaj ke liye special discount hai. Abhi ShopCalm open karein!' },
            kn: { title: 'Special Storewide Offer - Ivattu Maatra!', body: 'Ivattu maatra special discount ide. Eegale ShopCalm open maadi!' },
            gender: 'all', age: 'all', activity: 'all', destination: 'home'
        }
    };

    let activePresetKey = 'seasonal';
    let activeLangTab = 'en';

    function updatePreviewFromActiveTab() {
        const titleMap = {
            en: pushTitleInput.value.trim(),
            te: pushTitleTe ? pushTitleTe.value.trim() : '',
            hi: pushTitleHi ? pushTitleHi.value.trim() : '',
            kn: pushTitleKn ? pushTitleKn.value.trim() : '',
        };
        const bodyMap = {
            en: pushBodyInput.value.trim(),
            te: pushBodyTe ? pushBodyTe.value.trim() : '',
            hi: pushBodyHi ? pushBodyHi.value.trim() : '',
            kn: pushBodyKn ? pushBodyKn.value.trim() : '',
        };
        const resolvedTitle = titleMap[activeLangTab] || titleMap.en || 'Festive Season Mega Deals Are Live!';
        const resolvedBody = bodyMap[activeLangTab] || bodyMap.en || 'Explore trending styles and exclusive bundle offers. Tap to shop now!';
        previewTitle.textContent = resolvedTitle;
        previewBody.textContent = resolvedBody;

        const charCounter = document.getElementById('previewCharCounter');
        if (charCounter) {
            const tLen = resolvedTitle.length;
            const bLen = resolvedBody.length;
            charCounter.textContent = `Title: ${tLen}/50 • Body: ${bLen}/120`;
            charCounter.className = (tLen > 50 || bLen > 120)
                ? 'badge bg-warning-subtle text-warning-emphasis border border-warning-subtle rounded-pill px-3 py-1 fw-semibold'
                : 'badge bg-light text-secondary border rounded-pill px-3 py-1 fw-semibold';
        }
    }

    // iOS / Android Preview Toggle
    const previewOsIos = document.getElementById('previewOsIos');
    const previewOsAndroid = document.getElementById('previewOsAndroid');
    const previewAppName = document.getElementById('previewAppName');
    const previewIosTime = document.getElementById('previewIosTime');
    const previewAndroidMeta = document.getElementById('previewAndroidMeta');
    const previewAndroidChevron = document.getElementById('previewAndroidChevron');
    const phoneNotificationCard = document.getElementById('phoneNotificationCard');

    function setPreviewOs(os) {
        const isAndroid = os === 'android';
        if (previewOsIos && previewOsAndroid) {
            previewOsIos.className = isAndroid
                ? 'btn btn-outline-secondary rounded-start-pill px-3 py-1 fw-semibold'
                : 'btn btn-primary rounded-start-pill px-3 py-1 fw-semibold active';
            previewOsAndroid.className = isAndroid
                ? 'btn btn-primary rounded-end-pill px-3 py-1 fw-semibold active'
                : 'btn btn-outline-secondary rounded-end-pill px-3 py-1 fw-semibold';
        }
        if (previewAppName) previewAppName.textContent = isAndroid ? 'ShopCalm' : 'SHOPCALM';
        if (previewIosTime) previewIosTime.classList.toggle('d-none', isAndroid);
        if (previewAndroidMeta) previewAndroidMeta.classList.toggle('d-none', !isAndroid);
        if (previewAndroidChevron) previewAndroidChevron.classList.toggle('d-none', !isAndroid);
        if (phoneNotificationCard) phoneNotificationCard.style.borderRadius = isAndroid ? '18px' : '16px';
    }
    if (previewOsIos) previewOsIos.addEventListener('click', () => setPreviewOs('ios'));
    if (previewOsAndroid) previewOsAndroid.addEventListener('click', () => setPreviewOs('android'));

    // Preset button click handling
    document.querySelectorAll('.preset-pill-btn').forEach(btn => {
        btn.addEventListener('click', function () {
            document.querySelectorAll('.preset-pill-btn').forEach(b => b.classList.remove('active'));
            this.classList.add('active');

            activePresetKey = this.dataset.preset;
            campaignTypeInput.value = activePresetKey;

            if (activePresetKey === 'custom') {
                advancedSection.classList.remove('d-none');
                toggleBtnText.textContent = 'Hide Overrides';
            } else {
                advancedSection.classList.add('d-none');
                toggleBtnText.textContent = 'Customize Manually';
            }

            applyPresetData();
        });
    });

    // Language tab switching
    document.querySelectorAll('#langTabs [data-lang]').forEach(tabBtn => {
        tabBtn.addEventListener('shown.bs.tab', function () {
            activeLangTab = this.dataset.lang || 'en';
            updatePreviewFromActiveTab();
        });
    });

    // Toggle advanced manual controls
    toggleAdvancedBtn.addEventListener('click', function () {
        const isHidden = advancedSection.classList.toggle('d-none');
        toggleBtnText.textContent = isHidden ? 'Customize Manually' : 'Hide Overrides';
    });

    function applyPresetData() {
        const preset = presets[activePresetKey] || presets.seasonal;

        pushTitleInput.value = preset.en.title;
        pushBodyInput.value = preset.en.body;
        if (pushTitleTe) pushTitleTe.value = preset.te.title;
        if (pushBodyTe) pushBodyTe.value = preset.te.body;
        if (pushTitleHi) pushTitleHi.value = preset.hi.title;
        if (pushBodyHi) pushBodyHi.value = preset.hi.body;
        if (pushTitleKn) pushTitleKn.value = preset.kn.title;
        if (pushBodyKn) pushBodyKn.value = preset.kn.body;

        genderSelect.value = preset.gender || 'all';
        ageSelect.value = preset.age || 'all';
        activitySelect.value = preset.activity || 'all';
        destinationType.value = preset.destination || 'offers';

        if (autoPresetSummaryTitle) autoPresetSummaryTitle.textContent = preset.title_label;
        if (autoPresetSummaryDesc) autoPresetSummaryDesc.innerHTML = preset.desc_label;

        categoryGroup.classList.toggle('d-none', destinationType.value !== 'category');
        updatePreviewFromActiveTab();
    }

    function updatePhoneClock() {
        const now = new Date();
        const hours = String(now.getHours()).padStart(2, '0');
        const mins = String(now.getMinutes()).padStart(2, '0');
        const timeEl = document.getElementById('phoneTime');
        const clockEl = document.getElementById('phoneClock');
        if (timeEl) timeEl.textContent = `${hours}:${mins}`;
        if (clockEl) clockEl.textContent = `${hours}:${mins}`;
    }
    updatePhoneClock();
    setInterval(updatePhoneClock, 30000);

    document.querySelectorAll('.lang-title-input, .lang-body-input').forEach(el => {
        el.addEventListener('input', updatePreviewFromActiveTab);
    });

    pushImageInput.addEventListener('input', function () {
        const url = this.value.trim();
        if (url) {
            previewBannerImg.src = url;
            previewBannerContainer.classList.remove('d-none');
        } else {
            previewBannerContainer.classList.add('d-none');
            previewBannerImg.src = '';
        }
    });

    destinationType.addEventListener('change', function () {
        categoryGroup.classList.toggle('d-none', this.value !== 'category');
    });

    // Initial setup
    applyPresetData();

    // SweetAlert2 confirmation on Broadcast / Submit
    const pushBroadcastForm = document.getElementById('pushBroadcastForm');
    const pushSubmitBtn = document.getElementById('pushSubmitBtn');
    if (pushBroadcastForm && pushSubmitBtn) {
        let confirmedSubmit = false;
        pushBroadcastForm.addEventListener('submit', function (e) {
            if (confirmedSubmit) return;
            e.preventDefault();

            if (typeof Swal === 'undefined') {
                confirmedSubmit = true;
                pushBroadcastForm.submit();
                return;
            }

            Swal.fire({
                title: pushSubmitBtn.dataset.confirmTitle || 'Confirm Action',
                text: pushSubmitBtn.dataset.confirmText || 'Proceed with this push notification?',
                icon: 'question',
                showCancelButton: true,
                confirmButtonColor: '#4f46e5',
                cancelButtonColor: '#64748b',
                confirmButtonText: pushSubmitBtn.dataset.confirmBtn || 'Confirm',
                cancelButtonText: 'Cancel',
                reverseButtons: true
            }).then((result) => {
                if (result.isConfirmed) {
                    confirmedSubmit = true;
                    pushBroadcastForm.submit();
                }
            });
        });
    }
});
</script>
@endpush
