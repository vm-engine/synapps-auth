<?php

declare(strict_types=1);

return [
    'title' => 'Log Aktivitas',

    'filters' => [
        'title' => 'Filter',
        'search' => 'Cari',
        'search_placeholder' => 'Cari berdasarkan pengguna, deskripsi...',
        'user' => 'Pengguna',
        'all_users' => 'Semua Pengguna',
        'search_user' => 'Cari Pengguna',
        'module' => 'Modul',
        'all_modules' => 'Semua Modul',
        'action' => 'Aksi',
        'all_actions' => 'Semua Aksi',
        'date_from' => 'Dari Tanggal',
        'date_to' => 'Sampai Tanggal',
        'select_date' => 'Pilih tanggal...',
        'clear' => 'Hapus Filter',
    ],

    'actions' => [
        'export_csv' => 'Ekspor ke CSV',
        'exporting' => 'Mengekspor...',
    ],

    'table' => [
        'user' => 'Pengguna',
        'activity' => 'Aktivitas',
        'action' => 'Aksi',
        'module' => 'Modul',
        'feature' => 'Fitur',
        'description' => 'Deskripsi',
        'details' => 'Detail',
        'ip_address' => 'Alamat IP',
        'user_agent' => 'User Agent',
        'date' => 'Tanggal & Waktu',
    ],

    'system' => 'Sistem',
    'no_results' => 'Tidak ada log aktivitas yang cocok dengan filter Anda.',
    'no_activities' => 'Tidak ada log aktivitas ditemukan.',
    'showing_results' => 'Menampilkan :count hasil',
    'per_page' => 'Per Halaman',

    'messages' => [
        'no_permission' => 'Anda tidak memiliki izin untuk melihat log aktivitas.',
        'exported' => 'Log aktivitas berhasil diekspor.',
    ],

    'labels' => [
        'actions' => [
            'profile.updated' => 'Profil Diperbarui',
            'avatar.updated' => 'Avatar Diperbarui',
            'avatar.deleted' => 'Avatar Dihapus',
            'email.change_requested' => 'Perubahan Email Diminta',
            'email.changed' => 'Email Diubah',
            'email.change_cancelled' => 'Perubahan Email Dibatalkan',
            'password.changed' => 'Kata Sandi Diubah',
            '2fa.enabled' => '2FA Diaktifkan',
            '2fa.disabled' => '2FA Dinonaktifkan',
            'login' => 'Masuk',
            'logout' => 'Keluar',
            'login.failed' => 'Percobaan Login Gagal',
            'user.created' => 'Pengguna Dibuat',
            'user.updated' => 'Pengguna Diperbarui',
            'user.activated' => 'Pengguna Diaktifkan',
            'user.deactivated' => 'Pengguna Dinonaktifkan',
            'user.banned' => 'Pengguna Diblokir',
            'user.unbanned' => 'Blokir Pengguna Dibuka',
            'user.deleted' => 'Pengguna Dihapus',
            'user.restored' => 'Pengguna Dipulihkan',
            'user.permanently_deleted' => 'Pengguna Dihapus Permanen',
            'role.created' => 'Peran Dibuat',
            'role.updated' => 'Peran Diperbarui',
            'role.deleted' => 'Peran Dihapus',
            'role.permissions_updated' => 'Izin Peran Diperbarui',
            'api_user.created' => 'Pengguna API Dibuat',
            'api_user.updated' => 'Pengguna API Diperbarui',
            'api_user.deleted' => 'Pengguna API Dihapus',
        ],
        'modules' => [
            'auth' => 'Autentikasi',
        ],
        'features' => [
            'auth.users' => 'Pengguna',
            'auth.roles' => 'Peran',
            'auth.api_users' => 'Pengguna API',
            'auth.profile' => 'Profil',
            'otp_protection' => 'Proteksi OTP',
        ],
    ],

    'metadata' => [
        'heading' => 'Detail Perubahan',
        'before' => 'Sebelum',
        'after' => 'Sesudah',
        'view' => 'Lihat',
        'close' => 'Tutup',
        'empty' => 'Tidak ada detail perubahan untuk aktivitas ini.',
    ],
];
