<?php

declare(strict_types=1);

use VmEngine\SynAuth\Models\User;
use VmEngine\SynAuth\Notifications\SendOtpCode;

it('uses login wording by default', function () {
    $mail = (new SendOtpCode('123456', 10))->toMail(new User(['name' => 'Ada']));

    expect($mail->subject)->toBe('Two-Factor Authentication Code')
        ->and(implode(' ', $mail->introLines).' '.implode(' ', $mail->outroLines))->toContain('log in');
});

it('uses neutral action wording when the code is not for a login', function () {
    $mail = (new SendOtpCode('123456', 10, forLogin: false))->toMail(new User(['name' => 'Ada']));
    $text = implode(' ', $mail->introLines).' '.implode(' ', $mail->outroLines);

    expect($mail->subject)->toBe('Verification Code')
        ->and($text)->not->toContain('log in')
        ->and($text)->toContain('123456');
});

it('is written in the current locale', function (bool $forLogin, string $subject) {
    app()->setLocale('id');

    $mail = (new SendOtpCode('123456', 10, $forLogin))->toMail(new User(['name' => 'Ada']));
    $text = implode(' ', [$mail->greeting, ...$mail->introLines, ...$mail->outroLines, $mail->salutation]);

    expect($mail->subject)->toBe($subject)
        ->and($text)->toContain('Halo Ada,', 'Kode verifikasi Anda', '10 menit', 'Terima kasih,')
        ->not->toContain('synauth::');
})->with([
    'login' => [true, 'Kode Autentikasi Dua Faktor'],
    'action' => [false, 'Kode Verifikasi'],
]);
