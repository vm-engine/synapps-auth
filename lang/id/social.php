<?php

declare(strict_types=1);

return [
    'divider' => 'atau',
    'continue_with' => 'Lanjutkan dengan :provider',
    'errors' => [
        'failed' => 'Login dengan penyedia tersebut tidak selesai. Silakan coba lagi.',
        'email_unverified' => 'Akun tersebut tidak memiliki alamat email terverifikasi yang bisa digunakan. Masuk dengan kata sandi, lalu hubungkan dari profil Anda.',
        'link_required' => 'Akun dengan email ini sudah ada. Masuk dengan kata sandi, lalu hubungkan penyedia ini dari profil Anda.',
        'no_account' => 'Tidak ada akun untuk alamat email ini, dan pendaftaran ditutup.',
        'refused' => 'Akun ini tidak bisa masuk dengan cara ini.',
    ],
    'profile' => [
        'heading' => 'Akun terhubung',
        'description' => 'Masuk dengan penyedia berikut selain dengan kata sandi.',
        'password' => 'Kata sandi saat ini',
        'password_hint' => 'Diperlukan untuk menghubungkan atau memutuskan. Mendaftar lewat penyedia? Atur kata sandi dulu lewat "Lupa kata sandi".',
        'connected' => 'Terhubung :date',
        'not_connected' => 'Belum terhubung',
        'connect' => 'Hubungkan',
        'disconnect' => 'Putuskan',
        'disconnect_title' => 'Putuskan :provider?',
        'disconnect_message' => 'Anda tidak bisa lagi masuk dengan akun tersebut.',
        'wrong_password' => 'Kata sandi saat ini salah.',
        'throttled' => 'Terlalu banyak percobaan. Coba lagi dalam :seconds detik.',
        'linked' => ':provider sekarang terhubung.',
        'unlinked' => ':provider telah diputuskan.',
        'taken' => 'Akun :provider itu milik pengguna lain, atau akun lain sudah terhubung.',
        'invalid_token' => 'Token hapus tidak valid.',
    ],
];
