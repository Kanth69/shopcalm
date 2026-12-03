<?php

namespace App\Http\Controllers\Marketing;

use App\Http\Controllers\Controller;
use App\Models\AppNotification;
use App\Models\Category;
use App\Models\UserDevice;
use App\Services\FcmNotificationService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class DashboardController extends Controller
{
    /**
     * Display the Marketing Analytics Overview Dashboard.
     */
    public function index(): View
    {
        $user = auth('marketing')->user() ?? auth('admin')->user() ?? auth()->user();
        $isSuperAdmin = $user && method_exists($user, 'isSuperAdmin') && $user->isSuperAdmin();

        $totalActiveDevices = UserDevice::where('is_active', true)->whereNotNull('fcm_token')->count();
        $maleDevices = UserDevice::where('is_active', true)
            ->whereHas('user.profile', fn($q) => $q->where('gender', 'Male'))
            ->count();
        $femaleDevices = UserDevice::where('is_active', true)
            ->whereHas('user.profile', fn($q) => $q->where('gender', 'Female'))
            ->count();
        $totalBroadcasts = AppNotification::where('status', 'Approved')->count();
        $totalDelivered = (int) AppNotification::where('status', 'Approved')->sum('recipient_count');
        $pendingApprovals = AppNotification::where('status', 'Pending_Approval')->count();

        // Recent campaigns preview
        $recentNotifications = AppNotification::with(['sender', 'category', 'approver'])
            ->latest()
            ->take(6)
            ->get();

        // Breakdown stats
        $typeStats = AppNotification::selectRaw('campaign_type, count(*) as count, sum(recipient_count) as total_delivered')
            ->groupBy('campaign_type')
            ->get();

        // Localized template & active device language breakdown (en, te, hi, kn)
        $allNotifications = AppNotification::where('status', 'Approved')->get(['id', 'target_language', 'translations', 'recipient_count', 'created_at']);
        $activeDevices = UserDevice::where('is_active', true)
            ->whereNotNull('fcm_token')
            ->with(['user.profile:id,user_id,preferred_language', 'user.addresses:id,user_id,state,zip'])
            ->get()
            ->unique('fcm_token');

        $deviceLangCounts = ['en' => 0, 'te' => 0, 'hi' => 0, 'kn' => 0];
        foreach ($activeDevices as $dev) {
            $l = $dev->resolveLanguage();
            $deviceLangCounts[$l] = ($deviceLangCounts[$l] ?? 0) + 1;
        }

        $localizedLanguageStats = [
            'en' => [
                'label'     => 'English (Default)',
                'region'    => 'Global / Fallback',
                'color'     => '#0284c7',
                'devices'   => $deviceLangCounts['en'],
                'campaigns' => $allNotifications->count(),
            ],
            'te' => [
                'label'     => 'Telugu (Telenglish)',
                'region'    => 'AP & Telangana (50-53xxx)',
                'color'     => '#7c3aed',
                'devices'   => $deviceLangCounts['te'],
                'campaigns' => $allNotifications->filter(fn($n) => $n->target_language === 'te' || !empty($n->translations['te']['title']) || !empty($n->translations['te']['body']))->count(),
            ],
            'hi' => [
                'label'     => 'Hindi (Hinglish)',
                'region'    => 'North & Central India',
                'color'     => '#ea580c',
                'devices'   => $deviceLangCounts['hi'],
                'campaigns' => $allNotifications->filter(fn($n) => $n->target_language === 'hi' || !empty($n->translations['hi']['title']) || !empty($n->translations['hi']['body']))->count(),
            ],
            'kn' => [
                'label'     => 'Kannada (Kanglish)',
                'region'    => 'Karnataka (56-59xxx)',
                'color'     => '#d97706',
                'devices'   => $deviceLangCounts['kn'],
                'campaigns' => $allNotifications->filter(fn($n) => $n->target_language === 'kn' || !empty($n->translations['kn']['title']) || !empty($n->translations['kn']['body']))->count(),
            ],
        ];

        // 7-day push delivery trend
        $dailyTrend = [];
        for ($i = 6; $i >= 0; $i--) {
            $day = now()->subDays($i);
            $dayKey = $day->format('Y-m-d');
            $dayRows = $allNotifications->filter(fn($n) => $n->created_at && $n->created_at->format('Y-m-d') === $dayKey);
            $dailyTrend[] = [
                'label'      => $day->format('M d'),
                'broadcasts' => $dayRows->count(),
                'delivered'  => (int) $dayRows->sum('recipient_count'),
            ];
        }

        return view('marketing.dashboard', compact(
            'totalActiveDevices',
            'maleDevices',
            'femaleDevices',
            'totalBroadcasts',
            'totalDelivered',
            'pendingApprovals',
            'recentNotifications',
            'typeStats',
            'localizedLanguageStats',
            'dailyTrend',
            'isSuperAdmin'
        ));
    }

    /**
     * Display the Push Notifications Workspace (Composer & Sent Logs).
     */
    public function notifications(): View
    {
        $user = auth('marketing')->user() ?? auth('admin')->user() ?? auth()->user();
        $isSuperAdmin = $user && method_exists($user, 'isSuperAdmin') && $user->isSuperAdmin();

        $notifications = AppNotification::with(['sender', 'category', 'approver'])
            ->latest()
            ->paginate(15);

        $totalActiveDevices = UserDevice::where('is_active', true)->whereNotNull('fcm_token')->count();
        $categories = Category::orderBy('name')->get(['id', 'name']);

        return view('marketing.notifications', compact(
            'notifications',
            'totalActiveDevices',
            'categories',
            'isSuperAdmin'
        ));
    }

    /**
     * Broadcast an app push notification with audience filtration,
     * or submit it for Super Admin review if logged in as Marketing Staff.
     */
    public function send(Request $request, FcmNotificationService $fcmService): RedirectResponse
    {
        $request->validate([
            'title'                  => 'required|string|max:255',
            'body'                   => 'required|string|max:1000',
            'translations'           => 'nullable|array',
            'translations.*.title'   => 'nullable|string|max:255',
            'translations.*.body'    => 'nullable|string|max:1000',
            'banner_image'           => 'nullable|url|max:500',
            'destination_type'       => 'required|string|in:home,offers,category,cart',
            'category_id'            => 'nullable|required_if:destination_type,category|exists:categories,id',
            'campaign_type'          => 'nullable|string|in:custom,seasonal,flash_sale,new_arrivals,birthday,dormant,wallet_expiry',
            'target_gender'          => 'nullable|string|in:all,Male,Female',
            'target_age_group'       => 'nullable|string|in:all,birthday_month,under_25,25_40,over_40',
            'target_activity'        => 'nullable|string|in:all,dormant',
            'target_language'        => 'nullable|string|in:all,en,te,hi,kn',
        ]);

        $translations = [];
        foreach (['te', 'hi', 'kn'] as $lang) {
            $tTitle = trim((string) data_get($request->input('translations', []), "{$lang}.title", ''));
            $tBody  = trim((string) data_get($request->input('translations', []), "{$lang}.body", ''));
            if ($tTitle !== '' || $tBody !== '') {
                $translations[$lang] = [
                    'title' => $tTitle,
                    'body'  => $tBody,
                ];
            }
        }

        $user = auth('marketing')->user() ?? auth('admin')->user() ?? auth()->user();
        $isSuperAdmin = $user && method_exists($user, 'isSuperAdmin') && $user->isSuperAdmin();
        $actorId = $user ? $user->id : null;

        if ($isSuperAdmin) {
            $notification = AppNotification::create([
                'title'            => $request->title,
                'body'             => $request->body,
                'translations'     => !empty($translations) ? $translations : null,
                'banner_image'     => $request->banner_image,
                'destination_type' => $request->destination_type,
                'destination_id'   => $request->category_id,
                'campaign_type'    => $request->campaign_type ?? 'custom',
                'target_gender'    => $request->input('target_gender', 'all'),
                'target_age_group' => $request->input('target_age_group', 'all'),
                'target_activity'  => $request->input('target_activity', 'all'),
                'target_language'  => $request->input('target_language', 'all'),
                'recipient_count'  => 0,
                'status'           => 'Approved',
                'approved_by'      => $actorId,
                'approved_at'      => now(),
                'sent_by'          => $actorId,
            ]);

            $sentCount = $fcmService->broadcastAppNotification($notification);
            $notification->update(['recipient_count' => $sentCount]);

            return redirect()->route('marketing.notifications.index')
                ->with('success', "Push alert successfully broadcast to {$sentCount} active device(s)!");
        }

        // Non-super-admin (Marketing Staff): save as draft awaiting Super Admin approval
        AppNotification::create([
            'title'            => $request->title,
            'body'             => $request->body,
            'translations'     => !empty($translations) ? $translations : null,
            'banner_image'     => $request->banner_image,
            'destination_type' => $request->destination_type,
            'destination_id'   => $request->category_id,
            'campaign_type'    => $request->campaign_type ?? 'custom',
            'target_gender'    => $request->input('target_gender', 'all'),
            'target_age_group' => $request->input('target_age_group', 'all'),
            'target_activity'  => $request->input('target_activity', 'all'),
            'target_language'  => $request->input('target_language', 'all'),
            'recipient_count'  => 0,
            'status'           => 'Pending_Approval',
            'sent_by'          => $actorId,
        ]);

        return redirect()->route('marketing.notifications.index')
            ->with('success', 'Push notification draft submitted for Super Admin review & approval. Once approved, it will be broadcast to customer devices.');
    }
}
