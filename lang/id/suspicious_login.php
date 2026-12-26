<?php

return [
    'subject' => 'Login baru ke akun :app Anda',
    'greeting' => 'Halo :name,',
    'intro' => 'Akun Anda baru saja diakses dari perangkat atau lokasi baru.',
    'details' => 'Waktu: :time. Alamat IP: :ip. Negara: :country. Peramban: :browser.',
    'action' => 'Ini bukan saya',
    'warning' => 'Jika ini Anda, abaikan email ini. Jika bukan, gunakan tombol di atas (berlaku 7 hari), lalu atur ulang kata sandi Anda.',
    'report' => [
        'title' => 'Login ini bukan Anda?',
        'summary' => 'Login pada :time dari alamat IP :ip (:country).',
        'explain' => 'Konfirmasi akan mengeluarkan sesi tersebut, membatalkan "ingat saya", dan memblokir alamat IP selama :hours jam.',
        'own_ip' => 'Ini jaringan yang sedang Anda pakai: konfirmasi juga akan memblokir Anda.',
        'confirm' => 'Ya, itu bukan saya',
        'done' => 'Sesi tersebut sudah dikeluarkan dan alamat IP-nya diblokir.',
        'reset' => 'Orang yang login tersebut mengetahui kata sandi Anda. Atur ulang sekarang.',
        'reset_button' => 'Atur ulang kata sandi',
    ],
];
