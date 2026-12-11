<?php

use Illuminate\Support\Facades\Auth;
use App\Models\Approval;
use App\Models\AttendanceRequest;
use App\Models\Leave;
use Illuminate\Support\Facades\Gate;

if (!function_exists('getFilteredMenuItems')) {
    /**
     * Get menu items filtered by access rules.
     * Item ber-'can' mengikuti Gate yang sama dengan middleware route; item lain mengikuti 'roles'.
     *
     * @return array
     */
    function getFilteredMenuItems()
    {
        $user = Auth::user();
        $userRole = $user->role ?? null;

        if (!$userRole) {
            return [];
        }

        // Satu aturan untuk menu DAN route
        $gate = Gate::forUser($user);
        $isVisible = fn(array $entry) => isset($entry['can'])
            ? $gate->allows($entry['can'])
            : in_array($userRole, $entry['roles'] ?? []);

        $menuConfig = config('menu.items', []);
        $filteredItems = [];

        // Calculate badge counts
        $badgeCounts = [];

        // Badge for "Approval Cuti" - count pending approvals actionable by current user (incl. delegation)
        $badgeCounts['approval.index'] = Approval::with(['leave.approvals'])
            ->pendingActionableBy($user)
            ->get()
            ->filter(function (Approval $approval) {
                $prev = $approval->leave->approvals->where('step', '<', $approval->step);
                return $prev->every(fn($x) => $x->status === 'approved');
            })
            ->count();

        // Badge for "Pengajuan Cuti" - count leaves with pending revisions for current user
        $badgeCounts['cuti.index'] = Leave::where('user_id', $user->id)
            ->where('is_revision_pending', true)
            ->count();

        $badgeCounts['approval-kehadiran.index'] = AttendanceRequest::pendingActionableBy($user)->count();

        $badgeCounts['kehadiran.index'] = AttendanceRequest::where('user_id', $user->id)
            ->where('status', AttendanceRequest::STATUS_PENDING)
            ->count();

        foreach ($menuConfig as $item) {
            $parentAllowed = $isVisible($item);

            if (isset($item['children'])) {
                $filteredChildren = [];

                foreach ($item['children'] as $child) {
                    if (! $isVisible($child)) {
                        continue;
                    }

                    // Add badge count for children if exists
                    if (isset($child['route']) && isset($badgeCounts[$child['route']])) {
                        $child['badge_count'] = $badgeCounts[$child['route']];
                    }
                    $filteredChildren[] = $child;
                }

                // Induk tampil bila rolenya diizinkan, atau ada anak yang dibuka lewat Gate (mis. delegasi)
                $openedByGate = collect($filteredChildren)->contains(fn($c) => isset($c['can']));

                if ($filteredChildren !== [] && ($parentAllowed || $openedByGate)) {
                    // Aggregate badge count from children to parent
                    $totalBadgeCount = 0;
                    foreach ($filteredChildren as $child) {
                        $totalBadgeCount += $child['badge_count'] ?? 0;
                    }
                    if ($totalBadgeCount > 0) {
                        $item['badge_count'] = $totalBadgeCount;
                        $item['badge_tone'] = 'danger';
                    }
                    $item['children'] = $filteredChildren;
                    $filteredItems[] = $item;
                }

                continue;
            }

            if ($parentAllowed) {
                // Add badge count if exists
                if (isset($item['route']) && isset($badgeCounts[$item['route']])) {
                    $item['badge_count'] = $badgeCounts[$item['route']];
                }
                $filteredItems[] = $item;
            }
        }

        return $filteredItems;
    }
}

if (!function_exists('isMenuActive')) {
    /**
     * Check if a menu item is active based on route pattern
     *
     * @param string $pattern
     * @return bool
     */
    function isMenuActive($pattern)
    {
        return request()->routeIs($pattern);
    }
}

if (! function_exists('sanitize_name')) {
    /**
     * Bersihkan nama dari karakter non-alfabet
     */
    function sanitize_name(string $name): string
    {
        // 1. Hapus karakter non-ASCII (karakter unicode di luar latin)
        $name = preg_replace('/[^\x00-\x7F]/', '', $name);

        // 2. Hapus semua varian apostrof dan backtick
        $name = str_replace(["'", "'", "'", "`", "ʼ", "ʻ"], '', $name);

        // 3. Hapus titik (untuk singkatan seperti M. atau Abd.)
        $name = str_replace('.', '', $name);

        // 4. Ganti strip/dash dengan spasi
        $name = str_replace(['-', '_'], ' ', $name);

        // 5. Hapus karakter selain huruf dan spasi yang tersisa
        $name = preg_replace('/[^a-zA-Z\s]/', '', $name);

        // 6. Normalisasi spasi berlebih → satu spasi, lalu trim
        $name = trim(preg_replace('/\s+/', ' ', $name));

        return $name;
    }
}
