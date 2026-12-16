<?php

use App\Http\Controllers\ApprovalController;
use App\Http\Controllers\AttendanceApprovalController;
use App\Http\Controllers\AttendanceManagementController;
use App\Http\Controllers\AttendanceReportController;
use App\Http\Controllers\AttendanceRequestController;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\DatabaseMaintenanceController;
use App\Http\Controllers\DivisionController;
use App\Http\Controllers\LeaveAdjustmentController;
use App\Http\Controllers\LeaveController;
use App\Http\Controllers\LeavePrintController;
use App\Http\Controllers\MasterLeaveTypeController;
use App\Http\Controllers\MasterOfficeController;
use App\Http\Controllers\MasterPositionController;
use App\Http\Controllers\MasterUserController;
use App\Http\Controllers\NotificationController;
use App\Http\Controllers\ProfileController;
use App\Http\Controllers\PublicHolidayController;
use App\Http\Controllers\QuotaController;
use App\Http\Controllers\RekapController;
use App\Http\Controllers\UserManagementController;
use App\Http\Controllers\UserActivityController;
use App\Http\Controllers\LeaveReplacementController;
use App\Http\Controllers\LeaveMonitoringController;
use App\Http\Controllers\ApprovalDelegationController;
use App\Http\Controllers\DelegationMonitoringController;
use Illuminate\Support\Facades\Route;

Route::get('/', function () {
    return redirect()->route('login');
});

// Route::get('/dashboard', function () {
//     return view('dashboard');
// })->middleware(['auth', 'verified'])->name('dashboard');

Route::get('/dashboard', [DashboardController::class, 'index'])->middleware(['auth', 'verified'])->name('dashboard');

// route cuti & approve
Route::middleware(['auth'])->group(function () {

    Route::prefix('cuti')->name('cuti.')->group(function () {
        Route::resource('', LeaveController::class)
            ->parameters(['' => 'leave'])
            ->only(['index', 'create', 'store', 'destroy']); // tambah edit/update/destroy kalau perlu
        Route::patch('/{leave}/accept-revision', [LeaveController::class, 'acceptRevision'])->name('accept-revision');
        Route::patch('/{leave}/reject-revision', [LeaveController::class, 'rejectRevision'])->name('reject-revision');

        // Kelola izin/cuti yang sudah final approved: hanya role approver (aksi tetap dijaga LeavePolicy)
        Route::middleware('can:manage-approved-leave')->group(function () {
            // Ganti pengganti (oleh atasan, setelah cuti final approved)
            Route::get('/pengganti/kelola', [LeaveReplacementController::class, 'index'])->name('replacement.index');
            Route::get('/{leave}/pengganti/eligible', [LeaveReplacementController::class, 'eligiblePengganti'])->name('replacement.eligible');
            Route::patch('/{leave}/replace-pengganti', [LeaveReplacementController::class, 'update'])->name('replace-pengganti');
            // Batalkan / ubah tanggal cuti yang sudah final approved (oleh atasan; wajib ketik konfirmasi)
            Route::delete('/{leave}/approver-cancel', [LeaveAdjustmentController::class, 'cancel'])->name('approver-cancel');
            Route::patch('/{leave}/reschedule', [LeaveAdjustmentController::class, 'reschedule'])->name('reschedule');
        });
    });

    Route::get('cuti/{leave}/print', [LeavePrintController::class, 'print'])
        ->name('cuti.print');

    Route::get('/replacements', [LeaveController::class, 'replacements'])->name('replacements.index');

    Route::prefix('kehadiran')->name('kehadiran.')->group(function () {
        Route::resource('', AttendanceRequestController::class)
            ->parameters(['' => 'kehadiran'])
            ->only(['index', 'create', 'store', 'destroy']);
    });

    Route::prefix('approval')->name('approval.')->group(function () {
        Route::get('/', [ApprovalController::class, 'index'])->name('index');
        Route::get('/history', [ApprovalController::class, 'history'])->name('history');
        Route::patch('/{approval}/approve', [ApprovalController::class, 'approve'])->name('approve');
        Route::patch('/{approval}/reject', [ApprovalController::class, 'reject'])->name('reject');
        Route::patch('/{approval}/request-revision', [ApprovalController::class, 'requestRevision'])->name('request-revision');
    });

    Route::prefix('approval-kehadiran')->name('approval-kehadiran.')->group(function () {
        Route::get('/', [AttendanceApprovalController::class, 'index'])
            ->middleware('can:view-attendance-approvals')->name('index');
        Route::get('/history', [AttendanceApprovalController::class, 'history'])
            ->middleware('can:view-attendance-approval-history')->name('history');

        // Kelola kehadiran yang sudah disetujui: hanya role approver (tidak didelegasikan)
        Route::middleware('can:manage-approved-attendance')->group(function () {
            Route::get('/kelola', [AttendanceManagementController::class, 'index'])->name('manage');
            Route::delete('/{attendanceRequest}', [AttendanceManagementController::class, 'destroy'])->name('destroy');
        });

        // Aksi approve/reject dijaga ApprovalAuthority di controller (approver langsung atau penerima delegasi)
        Route::patch('/{attendanceRequest}/approve', [AttendanceApprovalController::class, 'approve'])->name('approve');
        Route::patch('/{attendanceRequest}/reject', [AttendanceApprovalController::class, 'reject'])->name('reject');
    });

    Route::prefix('delegasi')->name('delegation.')->group(function () {
        Route::get('/', [ApprovalDelegationController::class, 'index'])->name('index');
        Route::get('/buat', [ApprovalDelegationController::class, 'create'])->name('create');
        Route::post('/', [ApprovalDelegationController::class, 'store'])->name('store');
        Route::patch('/{delegation}/cabut', [ApprovalDelegationController::class, 'revoke'])->name('revoke');
    });

    // Routes untuk notifikasi
    Route::prefix('notifications')->name('notifications.')->group(function () {
        Route::get('/', [NotificationController::class, 'index'])->name('index');
        Route::patch('/{notification}/read', [NotificationController::class, 'markAsRead'])->name('markAsRead');
        Route::patch('/mark-all-read', [NotificationController::class, 'markAllAsRead'])->name('markAllAsRead');
        Route::get('/unread-count', [NotificationController::class, 'getUnreadCount'])->name('unreadCount');
        Route::get('/latest', [NotificationController::class, 'getLatest'])->name('latest');
    });
});

Route::middleware('auth')->group(function () {
    Route::get('/profile', [ProfileController::class, 'edit'])->name('profile.edit');
    Route::patch('/profile', [ProfileController::class, 'update'])->name('profile.update');
    Route::delete('/profile', [ProfileController::class, 'destroy'])->name('profile.destroy');
    Route::get('/force-change-password', function () {
        return view('auth.force-change-password');
    })->name('password.force-change');
});

// route master for super admin
Route::middleware(['auth', 'role:super_admin'])->prefix('admin')->name('admin.')->group(function () {
    // Sync master dari DB karyawan
    Route::get('positions/sync', [MasterPositionController::class, 'sync'])
        ->name('positions.sync');
    Route::post('positions/insert-from-external', [MasterPositionController::class, 'insertFromExternal'])
        ->name('positions.insertFromExternal');
    Route::post('positions/insert-all-from-external', [MasterPositionController::class, 'insertAllFromExternal'])
        ->name('positions.insertAllFromExternal');
    Route::get('divisions/sync', [DivisionController::class, 'sync'])
        ->name('divisions.sync');
    Route::post('divisions/insert-from-external', [DivisionController::class, 'insertFromExternal'])
        ->name('divisions.insertFromExternal');
    Route::post('divisions/insert-all-from-external', [DivisionController::class, 'insertAllFromExternal'])
        ->name('divisions.insertAllFromExternal');
    Route::get('offices/sync', [MasterOfficeController::class, 'sync'])
        ->name('offices.sync');
    Route::post('offices/insert-from-external', [MasterOfficeController::class, 'insertFromExternal'])
        ->name('offices.insertFromExternal');
    Route::post('offices/insert-all-from-external', [MasterOfficeController::class, 'insertAllFromExternal'])
        ->name('offices.insertAllFromExternal');

    Route::resource('divisions', DivisionController::class);
    Route::resource('positions', MasterPositionController::class);
    Route::resource('offices', MasterOfficeController::class);
    Route::resource('leave-types', MasterLeaveTypeController::class);
    Route::patch('leave-types/{leaveType}/toggle', [MasterLeaveTypeController::class, 'toggle'])->name('leave-types.toggle');
    Route::post('/users/reset-passwords', [MasterUserController::class, 'resetAllPasswords'])
        ->name('users.resetAllPasswords');
    Route::delete('/destroy-all', [MasterUserController::class, 'destroyAll'])->name('users.destroyAll');
    // Monitoring Aktivitas Pengguna
    Route::get('user-activity',        [UserActivityController::class,  'index'])->name('user-activity.index');
    Route::get('user-activity/{user}', [UserActivityController::class,  'show'])->name('user-activity.show');
    Route::patch('user-activity/{id}/approve', [UserManagementController::class, 'approve'])->name('user-activity.approve');
    Route::patch('user-activity/{id}/reject',  [UserManagementController::class, 'reject'])->name('user-activity.reject');
    Route::get('user-management', [UserManagementController::class, 'index'])->name('user-management.index');
});

// Master Data User: bisa diakses super_admin DAN hrd (lihat config/access.php → master_user_access)
Route::middleware(['auth', 'can:manage-master-users'])->prefix('admin')->name('admin.')->group(function () {
    Route::post('users/{user}/sync-quota', [MasterUserController::class, 'syncQuota'])
        ->name('users.syncQuota');
    Route::resource('users', MasterUserController::class);
    Route::post('users/{user}/reset-password', [MasterUserController::class, 'resetPassword'])->name('users.resetPassword');
});

// route rekap cuti
Route::middleware(['auth', 'role:hrd,super_admin'])->group(function () {

    Route::prefix('hrd')->name('hrd.')->group(function () {
        Route::get('rekap', [RekapController::class, 'index'])->name('rekap.index');
        Route::get('rekap/export', [\App\Http\Controllers\RekapController::class, 'export'])->name('rekap.export');
        Route::get('kehadiran', [AttendanceReportController::class, 'index'])->name('kehadiran.index');
        Route::get('kehadiran/export', [AttendanceReportController::class, 'export'])->name('kehadiran.export');
        Route::get('monitoring', [LeaveMonitoringController::class, 'index'])->name('monitoring.index');
        Route::get('monitoring/{user}', [LeaveMonitoringController::class, 'show'])->name('monitoring.show');
        Route::get('delegasi', [DelegationMonitoringController::class, 'index'])->name('delegations.index');
    });

    // database maintenance
    Route::prefix('database')->name('database.')->group(function () {
        Route::get('/', [DatabaseMaintenanceController::class, 'index'])->name('index');
        Route::post('/backup', [DatabaseMaintenanceController::class, 'backup'])->name('backup');
        Route::get('/backup/{filename}/download', [DatabaseMaintenanceController::class, 'download'])->name('download')
            ->where('filename', '[a-zA-Z0-9._-]+');
        Route::delete('/backup/{filename}', [DatabaseMaintenanceController::class, 'deleteBackup'])->name('delete-backup')
            ->where('filename', '[a-zA-Z0-9._-]+');
        Route::post('/restore/upload', [DatabaseMaintenanceController::class, 'uploadRestore'])->name('restore.upload');
        Route::post('/restore/confirm', [DatabaseMaintenanceController::class, 'confirmRestore'])->name('restore.confirm');
        Route::post('/restore/dismiss', [DatabaseMaintenanceController::class, 'dismissRestore'])->name('restore.dismiss');
    });
});

// route set kuota cuti
Route::middleware(['auth', 'role:hrd,super_admin'])->prefix('hrd')->name('hrd.')->group(function () {
    Route::get('quota', [QuotaController::class, 'index'])->name('quota.index');
    Route::post('quota/reset', [QuotaController::class, 'resetAll'])->name('quota.reset');
    Route::post('quota/reset-division', [QuotaController::class, 'resetDivision'])->name('quota.resetDivision');
    Route::post('quota/reset-position', [QuotaController::class, 'resetPosition'])->name('quota.resetPosition');
    Route::post('quota/bulk-update', [QuotaController::class, 'bulkUpdate'])->name('quota.bulkUpdate');
    Route::post('quota/{user}/{leaveType}', [QuotaController::class, 'update'])->name('quota.update');
    Route::post('quota/settings', [QuotaController::class, 'updateSettings'])->name('quota.settings');
    Route::post('quota/generate-annual', [QuotaController::class, 'generateAnnualBalances'])->name('quota.generateAnnual');

    Route::prefix('holidays')->name('holidays.')->group(function () {
        Route::get('/', [PublicHolidayController::class, 'index'])->name('index');
        Route::get('/create', [PublicHolidayController::class, 'create'])->name('create');
        Route::post('/', [PublicHolidayController::class, 'store'])->name('store');
        Route::get('/{publicHoliday}/edit', [PublicHolidayController::class, 'edit'])->name('edit');
        Route::put('/{publicHoliday}', [PublicHolidayController::class, 'update'])->name('update');
        Route::delete('/{publicHoliday}', [PublicHolidayController::class, 'destroy'])->name('destroy');
        Route::patch('/{publicHoliday}/toggle', [PublicHolidayController::class, 'toggle'])->name('toggle');
        Route::post('/import', [PublicHolidayController::class, 'import'])->name('import');
        Route::get('/import/template', [PublicHolidayController::class, 'template'])->name('import.template');
        Route::post('/import/excel-preview', [PublicHolidayController::class, 'importExcelPreview'])->name('import.excelPreview');
        Route::post('/import/api-preview', [PublicHolidayController::class, 'importApiPreview'])->name('import.apiPreview');
        Route::post('/import/confirm', [PublicHolidayController::class, 'importConfirm'])->name('import.confirm');
        Route::post('/import/cancel', [PublicHolidayController::class, 'importCancel'])->name('import.cancel');
    });
});

require __DIR__ . '/auth.php';
