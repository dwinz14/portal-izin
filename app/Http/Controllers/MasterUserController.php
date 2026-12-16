<?php

namespace App\Http\Controllers;

use App\Http\Controllers\Controller;
use App\Models\User;
use App\Models\Division;
use App\Models\Position;
use App\Models\Office;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\DB;
use App\Services\LeaveQuotaService;
use App\Models\QuotaSetting;
use App\Services\ActivityLogger;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Str;

class MasterUserController extends Controller
{
    public function index(Request $request)
    {
        $search     = $request->get('search');
        $role       = $request->get('role');
        $divisionId = $request->get('division_id');
        $positionId = $request->get('position_id');
        $officeId   = $request->get('office_id');

        $users = User::with(['division', 'position', 'office'])
            ->when($search, fn($q) => $q->where(function ($sub) use ($search) {
                $sub->where('name', 'like', "%{$search}%")
                    ->orWhere('nik', 'like', "%{$search}%");
            }))
            ->when($role, fn($q) => $q->where('role', $role))
            ->when($divisionId, fn($q) => $q->where('division_id', $divisionId))
            ->when($positionId, fn($q) => $q->where('position_id', $positionId))
            ->when($officeId, fn($q) => $q->where('office_id', $officeId))
            ->orderBy('name')
            ->paginate(8)
            ->withQueryString();

        $divisions = Cache::remember('divisions_all', 3600, fn() => Division::all());
        $positions = Cache::remember('positions_all', 3600, fn() => Position::all());
        $offices = Cache::remember('offices_all', 3600, fn() => Office::all());

        // // Convert user names to title case for display
        // $users->getCollection()->transform(function ($user) {
        //     $user->name = ucwords(strtolower($user->name));
        //     return $user;
        // });
        // $divisions->getCollection()->transform(function ($division) {
        //     $division->nama_divisi = ucwords(strtolower($division->nama_divisi));
        //     return $divisions;
        // });

        return view('admin.users.index', compact('users', 'divisions', 'positions', 'offices', 'search', 'role', 'divisionId', 'positionId', 'officeId'));
    }

    public function create()
    {
        $divisions = Cache::remember('divisions_all', 3600, fn() => Division::all());
        $positions = Cache::remember('positions_all', 3600, fn() => Position::all());
        $offices = Cache::remember('offices_all', 3600, fn() => Office::all());
        return view('admin.users.create', compact('divisions', 'positions', 'offices'));
    }

    public function store(Request $request)
    {
        $validated = $request->validate([
            'nik'        => [
                'required',
                'string',
                'size:11',
                'regex:/^[A-Z]{2}[0-9]{9}$/',
                'unique:users,nik',
            ],
            'name'        => ['bail', 'required', 'string', 'max:255', 'regex:/^[a-zA-Z\\s]+$/'],
            'email'       => ['required', 'email', 'unique:users,email'],
            'gender'      => ['nullable', 'in:L,P'],
            'tanggal_aktif_kerja' => ['nullable', 'date', 'before_or_equal:today'],
            'role'        => ['required', 'in:super_admin,hrd,kabag-pincab,kasie,staff,direksi'],
            'division_id' => ['nullable', 'exists:divisions,id'],
            'position_id' => ['nullable', 'exists:positions,id'],
            'office_id'   => ['nullable', 'exists:offices,id'],
            'phone' => ['nullable', 'string', 'regex:/^(\+62|62|0)[0-9]{8,13}$/'],
        ]);

        $validated['name']               = strtolower(sanitize_name($validated['name']));
        $validated['email']              = strtolower(trim($validated['email']));
        $validated['phone'] = isset($validated['phone']) ? preg_replace('/\s+/', '', $validated['phone']) : null;
        $validated['password']           = Hash::make(config('app.default_user_password', 'password123'));
        $validated['must_change_password'] = true;
        $validated['status']             = 'approved'; // Admin buat user → langsung approved

        $user = User::create($validated);

        // Generate kuota cuti untuk user baru (sudah approved)
        if (\App\Models\QuotaSetting::getValue('auto_generate_leave_balances', true)) {
            app(\App\Services\LeaveQuotaService::class)
                ->generateForUser($user, now()->year);
        }

        ActivityLogger::log(
            'admin.user_created',
            "Menambahkan user baru: {$user->name} ({$user->nik}), role {$user->role}",
            $user,
            ['nik' => $user->nik, 'role' => $user->role]
        );

        return redirect()->route('admin.users.index')
            ->with('success', 'User berhasil ditambahkan dengan password default.');
    }

    public function edit(User $user)
    {
        $divisions = Cache::remember('divisions_all', 3600, fn() => Division::all());
        $positions = Cache::remember('positions_all', 3600, fn() => Position::all());
        $offices = Cache::remember('offices_all', 3600, fn() => Office::all());
        return view('admin.users.edit', compact('user', 'divisions', 'positions', 'offices'));
    }

    public function update(Request $request, User $user)
    {
        $validated = $request->validate([
            'nik'        => [
                'required',
                'string',
                'size:11',
                'regex:/^[A-Z]{2}[0-9]{9}$/',
                'unique:users,nik,' . $user->id,
            ],
            'name'        => ['bail', 'required', 'string', 'max:255', 'regex:/^[a-zA-Z\\s]+$/'],
            'email'       => ['required', 'email', 'unique:users,email,' . $user->id],
            'gender'      => ['nullable', 'in:L,P'],
            'tanggal_aktif_kerja' => ['nullable', 'date', 'before_or_equal:today'],
            'role'        => ['required', 'in:super_admin,hrd,kabag-pincab,kasie,staff,direksi'],
            'division_id' => ['nullable', 'exists:divisions,id'],
            'position_id' => ['nullable', 'exists:positions,id'],
            'office_id'   => ['nullable', 'exists:offices,id'],
            'phone' => ['nullable', 'string', 'regex:/^(\+62|62|0)[0-9]{8,13}$/'],

            // Pesan error kustom (opsional)
            'nik.regex' => 'Format NIK salah.',
            'tanggal_aktif_kerja.before_or_equal' => 'Tanggal aktif kerja tidak boleh lebih dari hari ini.',
        ]);

        $validated['name'] = strtolower(sanitize_name($validated['name']));
        $validated['email'] = strtolower(trim($validated['email']));
        $validated['phone'] = isset($validated['phone']) ? preg_replace('/\s+/', '', $validated['phone']) : null;

        $tanggalLama = $user->tanggal_aktif_kerja
            ? \Carbon\Carbon::parse($user->tanggal_aktif_kerja)->toDateString()
            : null;

        $tanggalBaru = $validated['tanggal_aktif_kerja'] ?? null;

        $user->fill($validated)->save();

        // Jika tanggal aktif kerja berubah → re-generate kuota tahun berjalan
        // supaya masa kerja yang dikoreksi langsung tercermin di kuota
        if ($tanggalLama !== $tanggalBaru && $user->status === 'approved') {
            try {
                if (QuotaSetting::getValue('auto_generate_leave_balances', true)) {
                    $result = app(LeaveQuotaService::class)
                        ->generateForUser($user->fresh(), now()->year);

                    Log::info("Re-generate kuota setelah edit tanggal aktif: "
                        . "user [{$user->id}] {$user->name} — "
                        . "dibuat: {$result['created']}, diperbarui: {$result['updated']}.");
                }
            } catch (\Throwable $e) {
                Log::error("Re-generate kuota gagal setelah edit user [{$user->id}]: "
                    . $e->getMessage());
            }
        }

        ActivityLogger::log(
            'admin.user_updated',
            "Memperbarui data user: {$user->name} ({$user->nik})",
            $user,
            ['nik' => $user->nik, 'role' => $user->role]
        );

        return redirect()->route('admin.users.index')
            ->with('success', 'User berhasil diperbarui.'
                . ($tanggalLama !== $tanggalBaru ? ' Kuota cuti otomatis disinkronkan.' : ''));
    }

    /**
     * Sync kuota cuti satu user untuk tahun berjalan.
     * Dipakai sebagai manual fallback oleh admin.
     */
    public function syncQuota(User $user)
    {
        if ($user->role === 'super_admin') {
            return back()->with('error', 'Super admin tidak memerlukan kuota cuti.');
        }

        if ($user->status !== 'approved') {
            return back()->with('error', 'User belum berstatus approved — kuota tidak bisa di-generate.');
        }

        try {
            $result = app(LeaveQuotaService::class)
                ->generateForUser($user, now()->year);

            $message = "Kuota cuti {$user->name} berhasil disinkronkan: "
                . "{$result['created']} dibuat, {$result['updated']} diperbarui, "
                . "{$result['skipped']} dilewati.";

            ActivityLogger::log(
                'admin.quota_sync_user',
                "Sync kuota cuti manual: {$user->name} tahun " . now()->year,
                $user,
                ['tahun' => now()->year, 'result' => $result]
            );

            return back()->with('success', $message);
        } catch (\Throwable $e) {
            Log::error("Sync kuota manual gagal: user [{$user->id}] — " . $e->getMessage());
            return back()->with('error', 'Gagal sync kuota. Coba beberapa saat lagi.');
        }
    }

    public function destroy(User $user)
    {
        ActivityLogger::log(
            'admin.user_deleted',
            "Menghapus user: {$user->name} ({$user->nik})",
            $user,
            ['nik' => $user->nik, 'role' => $user->role]
        );

        $user->delete();

        return redirect()->route('admin.users.index')->with('success', 'User berhasil dihapus.');
    }

    public function resetPassword(User $user)
    {
        try {
            $defaultPassword = config('app.default_user_password', 'password123');
            $user->update([
                'password' => Hash::make($defaultPassword),
                'must_change_password' => true
            ]);

            ActivityLogger::log(
                'admin.user_password_reset',
                "Reset password user: {$user->name} ({$user->nik})",
                $user,
                ['nik' => $user->nik]
            );

            return back()->with('success', "Password user berhasil direset ke default. User akan dipaksa mengganti password saat login berikutnya.");
        } catch (\Exception $e) {
            return back()->with('error', 'Terjadi kesalahan saat mereset password. Silakan coba lagi.');
        }
    }

    public function resetAllPasswords(Request $request)
    {
        try {
            $defaultPassword = config('app.default_user_password', 'password123');
            $updatedCount = User::whereNotIn('role', ['super_admin'])
                ->update([
                    'password' => Hash::make($defaultPassword),
                    'must_change_password' => true
                ]);

            ActivityLogger::log(
                'admin.user_passwords_reset_all',
                "Reset password massal untuk {$updatedCount} user (semua non-super admin)",
                null,
                ['updated_count' => $updatedCount]
            );


            return redirect()->route('admin.users.index')->with('success', "Berhasil mereset password {$updatedCount} user ke default. Semua user akan dipaksa mengganti password saat login berikutnya.");
        } catch (\Exception $e) {
            return redirect()->route('admin.users.index')->with('error', 'Terjadi kesalahan saat mereset semua password. Silakan coba lagi.');
        }
    }
    public function destroyAll(Request $request)
    {
        try {
            DB::beginTransaction();

            $deletedCount = User::whereNotIn('role', ['super_admin'])->delete();

            ActivityLogger::log(
                'admin.users_deleted_all',
                "Menghapus semua user non-super admin ({$deletedCount} user)",
                null,
                ['deleted_count' => $deletedCount]
            );

            DB::commit();

            if ($deletedCount > 0) {
                return redirect()->route('admin.users.index')->with('success', "Berhasil menghapus {$deletedCount} user. Super admin tetap aman.");
            } else {
                return redirect()->route('admin.users.index')->with('info', 'Tidak ada user yang dihapus. Hanya super admin yang tersisa.');
            }
        } catch (\Exception $e) {
            DB::rollBack();
            return redirect()->route('admin.users.index')->with('error', 'Terjadi kesalahan saat menghapus user. Silakan coba lagi.');
        }
    }
}
