<?php

namespace App\Services;

use Illuminate\Database\Eloquent\Model;

class ActivityLogger
{
    /**
     * Catat satu aktivitas user ke Spatie ActivityLog.
     *
     * @param string     $eventType   Kode event: 'auth.login', 'leave.submitted', dll.
     * @param string     $description Deskripsi human-readable yang tampil di timeline.
     * @param Model|null $subject     Model terkait (Leave, AttendanceRequest, dll.) — opsional.
     * @param array      $metadata    Data konteks tambahan disimpan di properties JSON.
     */
    public static function log(
        string $eventType,
        string $description,
        ?Model $subject  = null,
        array  $metadata = [],
    ): void {
        try {
            $meta = self::getEventMeta($eventType);

            $builder = activity('user_activity')
                ->causedBy(auth()->user())
                ->withProperties(array_merge([
                    'event_type' => $eventType,
                    'category'   => $meta['category'],
                    'color'      => $meta['color'],
                ], $metadata));

            if ($subject !== null) {
                $builder->performedOn($subject);
            }

            $builder->log($description);
        } catch (\Throwable $e) {
            \Illuminate\Support\Facades\Log::warning(
                '[ActivityLogger] Gagal mencatat aktivitas: ' . $e->getMessage(),
                ['event_type' => $eventType]
            );
        }
    }

    /**
     * Log perubahan field relasi yang benar-benar berubah.
     *
     * @param Model $subject Model setelah disimpan dan relasi di-refresh.
     * @param array<string, array{id: int|null, label: string|null}> $before
     * @param array<string, array{label: string, relation: string, column: string, event: string}> $fieldsMeta
     */

    public static function logRelationChanges(Model $subject, array $before, array $fieldsMeta): void
    {
        foreach ($fieldsMeta as $field => $meta) {
            $oldId = $before[$field]['id'] ?? null;
            $newId = $subject->{$field} ?? null;

            if ((int) $oldId === (int) $newId) {
                continue;
            }

            $oldLabel = $before[$field]['label'] ?? 'belum diatur';
            $newLabel = $subject->{$meta['relation']}?->{$meta['column']} ?? 'belum diatur';

            self::log(
                $meta['event'],
                "Mengganti {$meta['label']} dari \"{$oldLabel}\" menjadi \"{$newLabel}\"",
                $subject,
                ['old_id' => $oldId, 'new_id' => $newId]
            );
        }
    }

    /**
     * Log percobaan login gagal (NIK tidak ditemukan atau password salah).
     */
    public static function logFailedLogin(string $nik, string $reason): void
    {
        try {
            $meta = self::getEventMeta('auth.login_failed');

            activity('user_activity')
                ->withProperties([
                    'event_type' => 'auth.login_failed',
                    'category'   => $meta['category'],
                    'color'      => $meta['color'],
                    'nik'        => $nik,
                    'ip'         => request()?->ip(),
                    'reason'     => $reason,
                ])
                ->log("Percobaan login gagal untuk NIK \"{$nik}\" ({$reason})");
        } catch (\Throwable $e) {
            \Illuminate\Support\Facades\Log::warning(
                '[ActivityLogger] Gagal mencatat percobaan login gagal: ' . $e->getMessage()
            );
        }
    }

    /**
     * Versi log tanpa auth()->user() — untuk event yang terjadi di luar request HTTP
     * (misal: scheduler, queue job). Memerlukan causer eksplisit.
     */
    public static function logAs(
        Model  $causer,
        string $eventType,
        string $description,
        ?Model $subject  = null,
        array  $metadata = [],
    ): void {
        try {
            $meta = self::getEventMeta($eventType);

            $builder = activity('user_activity')
                ->causedBy($causer)
                ->withProperties(array_merge([
                    'event_type' => $eventType,
                    'category'   => $meta['category'],
                    'color'      => $meta['color'],
                ], $metadata));

            if ($subject !== null) {
                $builder->performedOn($subject);
            }

            $builder->log($description);
        } catch (\Throwable $e) {
            \Illuminate\Support\Facades\Log::warning(
                '[ActivityLogger] Gagal mencatat aktivitas: ' . $e->getMessage(),
                ['event_type' => $eventType]
            );
        }
    }

    /** Kembalikan metadata (category + color) berdasarkan event_type. */
    public static function getEventMeta(string $eventType): array
    {
        return match ($eventType) {
            'auth.login'                   => ['category' => 'auth',       'color' => 'blue'],
            'auth.login_failed'            => ['category' => 'auth',       'color' => 'red'],
            'auth.logout'                  => ['category' => 'auth',       'color' => 'slate'],
            'auth.password_reset'          => ['category' => 'auth',       'color' => 'amber'],
            'auth.password_changed'        => ['category' => 'auth',       'color' => 'amber'],
            'auth.otp_verified'            => ['category' => 'auth',       'color' => 'green'],
            'leave.submitted'              => ['category' => 'leave',      'color' => 'indigo'],
            'leave.cancelled'              => ['category' => 'leave',      'color' => 'red'],
            'leave.revision_accepted'      => ['category' => 'leave',      'color' => 'green'],
            'leave.revision_rejected'      => ['category' => 'leave',      'color' => 'red'],
            'approval.leave_approved'      => ['category' => 'approval',   'color' => 'green'],
            'approval.leave_rejected'      => ['category' => 'approval',   'color' => 'red'],
            'approval.revision_requested'  => ['category' => 'approval',   'color' => 'amber'],
            'approval.pengganti_changed'   => ['category' => 'approval',   'color' => 'amber'],
            'approval.attendance_approved' => ['category' => 'approval',   'color' => 'green'],
            'approval.attendance_rejected' => ['category' => 'approval',   'color' => 'red'],
            'delegation.created' => ['category' => 'approval', 'color' => 'indigo'],
            'delegation.revoked' => ['category' => 'approval', 'color' => 'amber'],
            'attendance.submitted'         => ['category' => 'attendance', 'color' => 'purple'],
            'attendance.cancelled'         => ['category' => 'attendance', 'color' => 'red'],
            'attendance.deleted_by_approver' => ['category' => 'attendance', 'color' => 'red'],
            'profile.updated'              => ['category' => 'profile',    'color' => 'slate'],
            'profile.position_changed'     => ['category' => 'profile',    'color' => 'blue'],
            'profile.division_changed'     => ['category' => 'profile',    'color' => 'blue'],
            'profile.office_changed'       => ['category' => 'profile',    'color' => 'blue'],
            'admin.user_approved'          => ['category' => 'admin',      'color' => 'green'],
            'admin.user_rejected'          => ['category' => 'admin',      'color' => 'red'],
            'admin.quota_generated'        => ['category' => 'admin',      'color' => 'blue'],
            'leave.cancelled_by_approver'   => ['category' => 'leave', 'color' => 'red'],
            'leave.rescheduled_by_approver' => ['category' => 'leave', 'color' => 'amber'],
            'admin.position_schedule_changed' => ['category' => 'admin', 'color' => 'amber'],
            'admin.leave_type_notice_changed' => ['category' => 'admin', 'color' => 'amber'],
            'admin.leave_type_day_count_changed' => ['category' => 'admin', 'color' => 'amber'],
            'admin.user_created'              => ['category' => 'admin', 'color' => 'green'],
            'admin.user_updated'              => ['category' => 'admin', 'color' => 'blue'],
            'admin.user_deleted'              => ['category' => 'admin', 'color' => 'red'],
            'admin.user_password_reset'       => ['category' => 'admin', 'color' => 'amber'],
            'admin.user_passwords_reset_all'  => ['category' => 'admin', 'color' => 'amber'],
            'admin.users_deleted_all'         => ['category' => 'admin', 'color' => 'red'],
            default                        => ['category' => 'other',      'color' => 'gray'],
        };
    }
}
