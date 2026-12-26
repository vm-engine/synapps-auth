<?php

declare(strict_types=1);

return [
    'divider' => 'or',
    'continue_with' => 'Continue with :provider',
    'errors' => [
        'failed' => 'Sign-in with that provider did not finish. Please try again.',
        'email_unverified' => 'That account has no verified email address we can use. Sign in with your password, then connect it from your profile.',
        'link_required' => 'An account with this email already exists. Sign in with your password, then connect this provider from your profile.',
        'no_account' => 'There is no account for this email address, and registration is closed.',
        'refused' => 'This account cannot sign in this way.',
    ],
    'profile' => [
        'heading' => 'Connected accounts',
        'description' => 'Sign in with these providers as well as with your password.',
        'password' => 'Current password',
        'password_hint' => 'Needed to connect or disconnect. Signed up with a provider? Set a password with "Forgot password" first.',
        'connected' => 'Connected :date',
        'not_connected' => 'Not connected',
        'connect' => 'Connect',
        'disconnect' => 'Disconnect',
        'disconnect_title' => 'Disconnect :provider?',
        'disconnect_message' => 'You will no longer be able to sign in with it.',
        'wrong_password' => 'That is not your current password.',
        'throttled' => 'Too many attempts. Try again in :seconds seconds.',
        'linked' => ':provider is now connected.',
        'unlinked' => ':provider was disconnected.',
        'taken' => 'That :provider account belongs to another user, or a different one is already connected.',
        'invalid_token' => 'Invalid delete token.',
    ],
];
