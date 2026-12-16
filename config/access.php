<?php

/*
 | Role yang boleh membuka halaman tertentu. Dipakai oleh Gate (route `can:` DAN menu),
 | sehingga aturan akses hanya ada di satu tempat.
 | Akses tambahan lewat delegasi didefinisikan di App\Providers\AppServiceProvider::defineAccessGates().
 */
return [
    // Approval Kehadiran (daftar menunggu)
    'attendance_approval' => ['direksi', 'hrd', 'kabag-pincab'],

    // Riwayat Persetujuan Kehadiran
    'attendance_approval_history' => ['direksi', 'hrd', 'kabag-pincab', 'kasie'],

    // Kelola kehadiran yang sudah disetujui (hapus)
    'approved_attendance_manage' => ['direksi', 'hrd', 'kabag-pincab'],

    // Kelola izin/cuti yang sudah disetujui (ganti pengganti, ubah tanggal, batalkan)
    'approved_leave_manage' => ['direksi', 'hrd', 'kabag-pincab'],

    // Master Data User (index, create, edit, sync kuota, reset password individual)
    'master_user_access' => ['super_admin', 'hrd'],
];
