<?php

declare(strict_types=1);

return [
    /*
    |--------------------------------------------------------------------------
    | Authentication Language Lines
    |--------------------------------------------------------------------------
    |
    | The following language lines are used during authentication for various
    | messages that we need to display to the user.
    |
    */

    'backend_access_denied' => 'Anda tidak memiliki izin untuk mengakses area admin.',

    'login' => [
        'title' => 'Masuk',
        'subtitle' => 'Masukkan email dan kata sandi Anda untuk masuk',
        'subtitle_with_register' => 'Masukkan email dan kata sandi Anda untuk masuk atau :register',
        'register_link' => 'buat akun baru',
        'email' => 'Email',
        'email_placeholder' => 'Masukkan email Anda',
        'credential_email' => 'Email',
        'credential_username' => 'Nama Pengguna',
        'credential_both' => 'Email atau Nama Pengguna',
        'credential_placeholder_email' => 'Masukkan email Anda',
        'credential_placeholder_username' => 'Masukkan nama pengguna Anda',
        'credential_placeholder_both' => 'Masukkan email atau nama pengguna Anda',
        'password' => 'Kata Sandi',
        'remember_me' => 'Tetap masuk',
        'submit' => 'Masuk',
        'submitting' => 'Sedang Masuk...',
        'forgot_password' => 'Lupa Kata Sandi?',
        'resend_verification' => 'Kirim Ulang Email Verifikasi',
        'error_title' => 'Kesalahan Autentikasi',
        'attempts_remaining' => ':count percobaan tersisa sebelum akun dikunci.',
    ],

    'register' => [
        'title' => 'Buat Akun Anda',
        'subtitle' => 'Sudah memiliki akun?',
        'login_link' => 'Masuk di sini',
        'name' => 'Nama Lengkap',
        'name_placeholder' => 'Masukkan nama lengkap Anda',
        'email' => 'Alamat Email',
        'email_placeholder' => 'Masukkan email Anda',
        'username' => 'Nama Pengguna',
        'username_placeholder' => 'Masukkan nama pengguna Anda',
        'username_hint' => ':min-:max karakter, hanya huruf, angka, garis bawah, dan tanda hubung',
        'password' => 'Kata Sandi',
        'password_confirmation' => 'Konfirmasi Kata Sandi',
        'password_requirements' => 'Kata sandi harus mengandung:',
        'password_min_length' => 'Minimal 8 karakter',
        'password_uppercase' => 'Minimal 1 huruf kapital (A-Z)',
        'password_lowercase' => 'Minimal 1 huruf kecil (a-z)',
        'password_number' => 'Minimal 1 angka (0-9)',
        'password_symbol' => 'Minimal 1 simbol (!@#$%^&*)',
        'submit' => 'Buat Akun',
        'submitting' => 'Membuat Akun...',
        'terms_notice' => 'Dengan membuat akun, Anda menyetujui',
        'terms_link' => 'Syarat Layanan',
        'privacy_link' => 'Kebijakan Privasi',
        'already_registered' => 'Sudah terdaftar? Kirim Ulang Email Verifikasi',
        'error_title' => 'Kesalahan Pendaftaran',
    ],

    'verify_email' => [
        'title' => 'Kirim Ulang Email Verifikasi',
        'subtitle' => 'Verifikasi Alamat Email Anda',
        'instructions' => 'Masukkan alamat email yang terdaftar. Anda akan menerima email berisi tautan untuk memverifikasi alamat email Anda.',
        'email_sent' => 'Email verifikasi berhasil dikirim!',
        'didnt_receive' => 'Tidak menerima email?',
        'resend' => 'Kirim Ulang Email Verifikasi',
        'resending' => 'Mengirim...',
        'back_to_login' => 'Kembali ke Login',
    ],

    '2fa' => [
        'title' => 'Autentikasi Dua Faktor',
        'subtitle' => 'Masukkan kode verifikasi 6 digit yang dikirim ke email Anda',
        'email_description' => 'Masukkan kode verifikasi 6 digit yang dikirim ke email Anda',
        'totp_description' => 'Masukkan kode 6 digit dari aplikasi autentikator Anda',
        'backup_code_description' => 'Masukkan salah satu kode cadangan Anda',
        'code' => 'Kode Verifikasi',
        'code_placeholder' => '000000',
        'backup_code' => 'Kode Cadangan',
        'backup_code_placeholder' => 'XXXX-XXXX',
        'cancel' => 'Batal',
        'verify' => 'Verifikasi',
        'verifying' => 'Memverifikasi...',
        'error_title' => 'Kesalahan Verifikasi',
        'resend_code' => 'Kirim Ulang Kode Verifikasi',
        'sending' => 'Mengirim...',
        'use_backup_code' => 'Gunakan kode cadangan',
        'use_app_code' => 'Gunakan aplikasi autentikator',
        'use_email_code' => 'Gunakan kode email',
    ],

    'password_reset' => [
        'request_title' => 'Lupa Kata Sandi',
        'request_subtitle' => 'Masukkan alamat email Anda dan kami akan mengirimkan tautan untuk mereset kata sandi',
        'reset_title' => 'Reset Kata Sandi',
        'reset_subtitle' => 'Masukkan kata sandi baru Anda di bawah ini',
        'email' => 'Alamat Email',
        'email_placeholder' => 'Masukkan email Anda',
        'credential_email' => 'Email',
        'credential_username' => 'Nama Pengguna',
        'credential_both' => 'Email atau Nama Pengguna',
        'credential_placeholder_email' => 'Masukkan email Anda',
        'credential_placeholder_username' => 'Masukkan nama pengguna Anda',
        'credential_placeholder_both' => 'Masukkan email atau nama pengguna Anda',
        'new_password' => 'Kata Sandi Baru',
        'confirm_password' => 'Konfirmasi Kata Sandi',
        'password_requirements' => 'Kata sandi minimal 8 karakter dan mengandung huruf kapital, huruf kecil, angka, dan simbol.',
        'send_link' => 'Kirim Tautan Reset',
        'sending' => 'Mengirim...',
        'reset_password' => 'Reset Kata Sandi',
        'resetting' => 'Mereset...',
        'back_to_login' => 'Kembali ke Login',
        'success_title' => 'Email Terkirim',
        'error_title' => 'Kesalahan',
        'invalid_token_title' => 'Tautan Tidak Valid atau Kedaluwarsa',
        'invalid_token_message' => 'Tautan reset kata sandi ini tidak valid atau sudah kedaluwarsa. Silakan minta tautan reset kata sandi yang baru.',
        'request_new_link' => 'Minta Tautan Baru',
    ],

    'email' => [
        'verify_subject' => 'Verifikasi Alamat Email Anda',
        'verify_greeting' => 'Halo :name!',
        'verify_line1' => 'Terima kasih telah mendaftar! Silakan klik tombol di bawah untuk memverifikasi alamat email Anda.',
        'verify_action' => 'Verifikasi Alamat Email',
        'verify_line2' => 'Tautan verifikasi ini akan kedaluwarsa dalam :minutes menit.',
        'verify_line3' => 'Jika Anda tidak membuat akun, tidak ada tindakan lebih lanjut yang diperlukan.',

        'reset_subject' => 'Reset Kata Sandi Anda',
        'reset_greeting' => 'Halo :name!',
        'reset_line1' => 'Anda menerima email ini karena kami menerima permintaan reset kata sandi untuk akun Anda.',
        'reset_action' => 'Reset Kata Sandi',
        'reset_line2' => 'Tautan reset kata sandi ini akan kedaluwarsa dalam :minutes menit.',
        'reset_line3' => 'Jika Anda tidak meminta reset kata sandi, tidak ada tindakan lebih lanjut yang diperlukan.',
    ],

    'messages' => [
        'registration_success' => 'Pendaftaran berhasil.',
        'registration_success_verify' => 'Pendaftaran berhasil. Silakan periksa email Anda untuk memverifikasi akun.',
        'verification_sent' => 'Email verifikasi telah dikirim. Silakan periksa kotak masuk Anda.',
        'verification_success' => 'Alamat email berhasil diverifikasi.',
        'verification_already' => 'Alamat email sudah diverifikasi.',
        'verification_invalid' => 'Tautan verifikasi tidak valid.',
        'login_success' => 'Login berhasil.',
        'invalid_credentials' => 'Kredensial tidak valid.',
        'account_blocked' => 'Akun Anda telah diblokir sementara karena terlalu banyak percobaan login yang gagal. Silakan coba lagi nanti.',
        'user_not_found' => 'Pengguna tidak ditemukan.',
        '2fa_required' => 'Autentikasi dua faktor diperlukan.',
        '2fa_invalid' => 'Kode verifikasi tidak valid.',
    ],
];
