<?php

namespace App\Providers;

use App\Models\User;
use App\Models\Division;
use App\Models\Office;
use App\Models\Position;
use App\Observers\DivisionObserver;
use App\Observers\OfficeObserver;
use App\Observers\PositionObserver;
use App\Services\ApprovalAuthority;
use App\Services\WhatsApp\WhatsAppManager;
use App\Services\Holiday\HolidayProviderManager;
use Carbon\Carbon;
use Illuminate\Cache\RateLimiting\Limit;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Facades\URL;
use Illuminate\Support\ServiceProvider;
use Illuminate\Support\Facades\Gate;

class AppServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        // Singleton memastikan driver hanya diinisialisasi sekali per request.
        $this->app->singleton('whatsapp', fn() => new WhatsAppManager());
        $this->app->singleton('holiday', fn() => new HolidayProviderManager());
    }

    public function boot(): void
    {
        RateLimiter::for('api', function () {
            return Limit::perMinute(60)->by(request()->ip());
        });

        RateLimiter::for('login-ip', function (\Illuminate\Http\Request $request) {
            return Limit::perMinute(20)->by($request->ip());
        });

        if (app()->environment('local')) {
            URL::forceScheme('http');
        }

        // Set timezone ke WIB (Asia/Jakarta)
        config(['app.timezone' => 'Asia/Jakarta']);
        date_default_timezone_set('Asia/Jakarta');

        Carbon::setLocale('id');

        Division::observe(DivisionObserver::class);
        Position::observe(PositionObserver::class);
        Office::observe(OfficeObserver::class);

        $this->defineAccessGates();
    }

    /**
     * Gate akses halaman. Dipakai oleh route (`can:`) dan menu (config/menu.php, kunci 'can').
     */
    private function defineAccessGates(): void
    {
        // Halaman approval kehadiran: role approver, atau penerima delegasi aktif
        Gate::define(
            'view-attendance-approvals',
            fn(User $user) =>
            $user->hasAnyRole(config('access.attendance_approval', []))
                || app(ApprovalAuthority::class)->hasIncomingDelegation($user)
        );

        Gate::define(
            'view-attendance-approval-history',
            fn(User $user) =>
            $user->hasAnyRole(config('access.attendance_approval_history', []))
                || app(ApprovalAuthority::class)->hasIncomingDelegation($user)
        );

        // Kelola data yang sudah disetujui: murni berbasis role (tidak didelegasikan)
        Gate::define(
            'manage-approved-attendance',
            fn(User $user) =>
            $user->hasAnyRole(config('access.approved_attendance_manage', []))
        );

        Gate::define(
            'manage-approved-leave',
            fn(User $user) =>
            $user->hasAnyRole(config('access.approved_leave_manage', []))
        );

        Gate::define(
            'manage-master-users',
            fn(User $user) =>
            $user->hasAnyRole(config('access.master_user_access', []))
        );
    }
}
