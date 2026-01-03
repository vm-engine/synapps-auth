<?php

declare(strict_types=1);

namespace VmEngine\SynAuth\Tests\Browser;

use Illuminate\Support\Facades\Config;
use Illuminate\Support\Facades\Notification;
use PragmaRX\Google2FA\Google2FA;
use VmEngine\SynAuth\Models\Role;
use VmEngine\SynAuth\Models\User;

test('dev user can see TOTP authenticator section', function () {
    // Enable TOTP in config
    Config::set('synapps.auth.features.totp', true);

    // Create dev user
    $devRole = Role::where('slug', 'dev')->first();
    $user = User::factory()->create([
        'email_verified_at' => now(),
    ]);
    $user->roles()->attach($devRole->id);

    // Visit security page as authenticated dev user
    $page = visit('/profile/security')
        ->actingAs($user);

    // Should see TOTP section
    $page->assertSee('Authenticator App')
        ->assertSee('Set Up Authenticator')
        ->assertNoJavascriptErrors();
});

test('user can complete TOTP setup flow', function () {
    Notification::fake();

    // Enable TOTP in config
    Config::set('synapps.auth.features.totp', true);
    Config::set('synapps.auth.two_factor.totp.enabled', true);
    Config::set('synapps.auth.two_factor.totp.issuer', 'Synapse Test');
    Config::set('synapps.auth.two_factor.totp.backup_codes_count', 8);

    // Create regular user
    $user = User::factory()->create([
        'email_verified_at' => now(),
    ]);

    $page = visit('/profile/security')
        ->actingAs($user);

    // Step 1: Click setup button
    $page->assertSee('Set Up Authenticator')
        ->click('Set Up Authenticator');

    // Should see QR code modal
    $page->assertSee('Scan QR Code')
        ->assertSee('Manual Entry Code')
        ->assertSee('Next');

    // Step 2: Click Next to proceed to verification
    $page->click('Next');

    // Should see verification input
    $page->assertSee('Enter Verification Code')
        ->assertSee('Enter the 6-digit code');

    // Generate valid TOTP code
    $user->refresh();
    $secret = decrypt($user->totp_secret);

    $google2fa = new Google2FA;
    $validCode = $google2fa->getCurrentOtp($secret);

    // Step 3: Enter valid code
    $page->fill('totpVerificationCode', $validCode)
        ->click('Verify & Activate');

    // Should see backup codes
    $page->assertSee('Save Your Backup Codes')
        ->assertSee('XXXX-XXXX'); // Backup code format

    // Step 4: Finish setup
    $page->click('I\'ve Saved My Codes');

    // Should be back to security page with TOTP enabled
    $page->assertSee('Enabled')
        ->assertSee('Regenerate Backup Codes')
        ->assertSee('Disable Authenticator');

    // Verify database
    $user->refresh();
    expect($user->totp_enabled)->toBeTrue()
        ->and($user->totp_activated_at)->not->toBeNull()
        ->and($user->totp_backup_codes)->toHaveCount(8);
});

test('user cannot activate TOTP with invalid code', function () {
    Config::set('synapps.auth.features.totp', true);
    Config::set('synapps.auth.two_factor.totp.enabled', true);

    $user = User::factory()->create([
        'email_verified_at' => now(),
    ]);

    $page = visit('/profile/security')
        ->actingAs($user)
        ->click('Set Up Authenticator')
        ->click('Next');

    // Enter invalid code
    $page->fill('totpVerificationCode', '000000')
        ->click('Verify & Activate');

    // Should see error message
    $page->assertSee('Invalid verification code')
        ->assertDontSee('Save Your Backup Codes');

    // Verify TOTP not enabled
    $user->refresh();
    expect($user->totp_enabled)->toBeFalse();
});

test('user can toggle between authenticator code and backup code on login', function () {
    Config::set('synapps.auth.features.totp', true);

    // Create user with TOTP enabled
    $user = User::factory()->create([
        'email_verified_at' => now(),
        'totp_enabled' => true,
        'totp_secret' => encrypt('JBSWY3DPEHPK3PXP'),
        'totp_activated_at' => now(),
        'totp_backup_codes' => [
            bcrypt('1234-5678'),
            bcrypt('8765-4321'),
        ],
    ]);

    // Logout and try to login
    $page = visit('/login');

    // Enter credentials
    $page->fill('email', $user->email)
        ->fill('password', 'password')
        ->click('Sign In');

    // Should see TOTP verification page
    $page->assertSee('Enter code from your authenticator app')
        ->assertSee('Use backup code');

    // Click toggle to show backup code input
    $page->click('Use backup code');

    // Should see backup code input
    $page->assertSee('Enter backup code')
        ->assertSee('XXXX-XXXX')
        ->assertSee('Use authenticator code');

    // Toggle back to authenticator code
    $page->click('Use authenticator code');

    // Should see authenticator code input again
    $page->assertSee('Enter code from your authenticator app')
        ->assertNoJavascriptErrors();
});

test('user can regenerate backup codes', function () {
    Config::set('synapps.auth.features.totp', true);

    // Create user with TOTP enabled
    $user = User::factory()->create([
        'email_verified_at' => now(),
        'totp_enabled' => true,
        'totp_secret' => encrypt('JBSWY3DPEHPK3PXP'),
        'totp_activated_at' => now(),
        'totp_backup_codes' => [
            bcrypt('1234-5678'),
            bcrypt('8765-4321'),
        ],
    ]);

    $page = visit('/profile/security')
        ->actingAs($user);

    // Click regenerate backup codes
    $page->click('Regenerate Backup Codes');

    // Should see verification modal
    $page->assertSee('Regenerate Backup Codes')
        ->assertSee('Enter your authenticator code');

    // Generate valid TOTP code
    $secret = decrypt($user->totp_secret);
    $google2fa = new Google2FA;
    $validCode = $google2fa->getCurrentOtp($secret);

    // Enter code and regenerate
    $page->fill('regenerateBackupCodesCode', $validCode)
        ->click('Regenerate Codes');

    // Should see new backup codes
    $page->assertSee('New Backup Codes Generated')
        ->assertSee('XXXX-XXXX');

    // Close modal
    $page->click('Done');

    // Verify new codes in database
    $user->refresh();
    expect($user->totp_backup_codes)->toHaveCount(8);
});

test('user can disable TOTP with verification', function () {
    Config::set('synapps.auth.features.totp', true);

    // Create regular user with TOTP enabled
    $user = User::factory()->create([
        'email_verified_at' => now(),
        'totp_enabled' => true,
        'totp_secret' => encrypt('JBSWY3DPEHPK3PXP'),
        'totp_activated_at' => now(),
    ]);

    $page = visit('/profile/security')
        ->actingAs($user);

    // Click disable button
    $page->click('Disable Authenticator');

    // Should see verification modal
    $page->assertSee('Disable Authenticator App')
        ->assertSee('Enter your authenticator code');

    // Generate valid TOTP code
    $secret = decrypt($user->totp_secret);
    $google2fa = new Google2FA;
    $validCode = $google2fa->getCurrentOtp($secret);

    // Enter code and disable
    $page->fill('totpDisableCode', $validCode)
        ->click('Disable');

    // Should see success message and setup button again
    $page->assertSee('Authenticator app disabled successfully')
        ->assertSee('Set Up Authenticator');

    // Verify TOTP disabled in database
    $user->refresh();
    expect($user->totp_enabled)->toBeFalse()
        ->and($user->totp_secret)->toBeNull()
        ->and($user->totp_backup_codes)->toBeNull();
});

test('dev user cannot disable TOTP', function () {
    Config::set('synapps.auth.features.totp', true);

    // Create dev user with TOTP enabled
    $devRole = Role::where('slug', 'dev')->first();
    $user = User::factory()->create([
        'email_verified_at' => now(),
        'totp_enabled' => true,
        'totp_secret' => encrypt('JBSWY3DPEHPK3PXP'),
        'totp_activated_at' => now(),
    ]);
    $user->roles()->attach($devRole->id);

    $page = visit('/profile/security')
        ->actingAs($user);

    // Should see warning message, not disable button
    $page->assertSee('Required (Dev User)')
        ->assertSee('Dev users cannot disable two-factor authentication')
        ->assertDontSee('Disable Authenticator');
});

test('TOTP takes priority over email OTP during login', function () {
    Config::set('synapps.auth.features.totp', true);
    Config::set('synapps.auth.features.email_otp', true);

    // Create user with both TOTP and email OTP enabled
    $user = User::factory()->create([
        'email_verified_at' => now(),
        'two_factor_enabled' => true, // Email OTP
        'totp_enabled' => true,       // TOTP
        'totp_secret' => encrypt('JBSWY3DPEHPK3PXP'),
        'totp_activated_at' => now(),
    ]);

    $page = visit('/login');

    // Enter credentials
    $page->fill('email', $user->email)
        ->fill('password', 'password')
        ->click('Sign In');

    // Should see TOTP verification (not email OTP)
    $page->assertSee('Enter code from your authenticator app')
        ->assertDontSee('A verification code has been sent to your email');
});

test('user can login with backup code', function () {
    Config::set('synapps.auth.features.totp', true);

    $backupCode = '1234-5678';

    // Create user with TOTP and backup codes
    $user = User::factory()->create([
        'email_verified_at' => now(),
        'totp_enabled' => true,
        'totp_secret' => encrypt('JBSWY3DPEHPK3PXP'),
        'totp_activated_at' => now(),
        'totp_backup_codes' => [
            bcrypt($backupCode),
            bcrypt('8765-4321'),
        ],
        'totp_backup_codes_used' => [],
    ]);

    $page = visit('/login');

    // Enter credentials
    $page->fill('email', $user->email)
        ->fill('password', 'password')
        ->click('Sign In');

    // Toggle to backup code input
    $page->click('Use backup code');

    // Enter backup code
    $page->fill('twoFactorCode', $backupCode)
        ->click('Verify');

    // Should be logged in
    $page->assertSee('Dashboard'); // or whatever the post-login page shows

    // Verify backup code marked as used
    $user->refresh();
    expect($user->totp_backup_codes_used)->toContain(0); // First code used
});

test('backup code can only be used once', function () {
    Config::set('synapps.auth.features.totp', true);

    $backupCode = '1234-5678';

    // Create user with backup code already used
    $user = User::factory()->create([
        'email_verified_at' => now(),
        'totp_enabled' => true,
        'totp_secret' => encrypt('JBSWY3DPEHPK3PXP'),
        'totp_activated_at' => now(),
        'totp_backup_codes' => [
            bcrypt($backupCode),
        ],
        'totp_backup_codes_used' => [0], // Already used
    ]);

    $page = visit('/login');

    // Try to login with already-used backup code
    $page->fill('email', $user->email)
        ->fill('password', 'password')
        ->click('Sign In')
        ->click('Use backup code')
        ->fill('twoFactorCode', $backupCode)
        ->click('Verify');

    // Should see error
    $page->assertSee('Invalid verification code');
});
