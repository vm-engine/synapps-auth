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

    'backend_access_denied' => 'You do not have permission to access the admin area.',

    'login' => [
        'title' => 'Sign In',
        'subtitle' => 'Enter your email and password to sign in',
        'subtitle_with_register' => 'Enter your email and password to sign in or :register',
        'register_link' => 'create a new account',
        'email' => 'Email',
        'email_placeholder' => 'Enter your email',
        'credential_email' => 'Email',
        'credential_username' => 'Username',
        'credential_both' => 'Email or Username',
        'credential_placeholder_email' => 'Enter your email',
        'credential_placeholder_username' => 'Enter your username',
        'credential_placeholder_both' => 'Enter your email or username',
        'password' => 'Password',
        'remember_me' => 'Keep me signed in',
        'submit' => 'Sign In',
        'submitting' => 'Signing In...',
        'forgot_password' => 'Forgot Password?',
        'resend_verification' => 'Resend Verification Email',
        'error_title' => 'Authentication Error',
        'attempts_remaining' => ':count attempt(s) remaining before account lockout.',
    ],

    'register' => [
        'title' => 'Create Your Account',
        'subtitle' => 'Already have an account?',
        'login_link' => 'Sign in here',
        'name' => 'Full Name',
        'name_placeholder' => 'Enter your full name',
        'email' => 'Email Address',
        'email_placeholder' => 'Enter your email',
        'username' => 'Username',
        'username_placeholder' => 'Enter your username',
        'username_hint' => ':min-:max characters, letters, numbers, underscores, and dashes only',
        'password' => 'Password',
        'password_confirmation' => 'Confirm Password',
        'password_requirements' => 'Password must contain:',
        'password_min_length' => 'At least 8 characters',
        'password_uppercase' => 'At least 1 uppercase letter (A-Z)',
        'password_lowercase' => 'At least 1 lowercase letter (a-z)',
        'password_number' => 'At least 1 number (0-9)',
        'password_symbol' => 'At least 1 symbol (!@#$%^&*)',
        'submit' => 'Create Account',
        'submitting' => 'Creating Account...',
        'terms_notice' => 'By creating an account, you agree to our',
        'terms_link' => 'Terms of Service',
        'privacy_link' => 'Privacy Policy',
        'already_registered' => 'Already registered? Resend Verification Email',
        'error_title' => 'Registration Error',
    ],

    'verify_email' => [
        'title' => 'Resend Verification Email',
        'subtitle' => 'Verify Your Email Address',
        'instructions' => 'Please provide your registered email address. You will receive email containing link to verify your email address',
        'email_sent' => 'Verification email sent successfully!',
        'didnt_receive' => "Didn't receive the email?",
        'resend' => 'Resend Verification Email',
        'resending' => 'Sending...',
        'back_to_login' => 'Back to Login',
    ],

    '2fa' => [
        'title' => 'Two-Factor Authentication',
        'subtitle' => 'Enter the 6-digit verification code sent to your email',
        'email_description' => 'Enter the 6-digit verification code sent to your email',
        'totp_description' => 'Enter the 6-digit code from your authenticator app',
        'backup_code_description' => 'Enter one of your backup codes',
        'code' => 'Verification Code',
        'code_placeholder' => '000000',
        'backup_code' => 'Backup Code',
        'backup_code_placeholder' => 'XXXX-XXXX',
        'cancel' => 'Cancel',
        'verify' => 'Verify',
        'verifying' => 'Verifying...',
        'error_title' => 'Verification Error',
        'resend_code' => 'Resend Verification Code',
        'sending' => 'Sending...',
        'use_backup_code' => 'Use a backup code',
        'use_app_code' => 'Use authenticator app',
        'use_email_code' => 'Use email code',
    ],

    'password_reset' => [
        'request_title' => 'Forgot Password',
        'request_subtitle' => 'Enter your email address and we\'ll send you a link to reset your password',
        'reset_title' => 'Reset Password',
        'reset_subtitle' => 'Enter your new password below',
        'email' => 'Email Address',
        'email_placeholder' => 'Enter your email',
        'credential_email' => 'Email',
        'credential_username' => 'Username',
        'credential_both' => 'Email or Username',
        'credential_placeholder_email' => 'Enter your email',
        'credential_placeholder_username' => 'Enter your username',
        'credential_placeholder_both' => 'Enter your email or username',
        'new_password' => 'New Password',
        'confirm_password' => 'Confirm Password',
        'password_requirements' => 'Password must be at least 8 characters and contain uppercase, lowercase, number, and symbol.',
        'send_link' => 'Send Reset Link',
        'sending' => 'Sending...',
        'reset_password' => 'Reset Password',
        'resetting' => 'Resetting...',
        'back_to_login' => 'Back to Login',
        'success_title' => 'Email Sent',
        'error_title' => 'Error',
        'invalid_token_title' => 'Invalid or Expired Link',
        'invalid_token_message' => 'This password reset link is invalid or has expired. Please request a new password reset link.',
        'request_new_link' => 'Request New Link',
    ],

    'email' => [
        'verify_subject' => 'Verify Your Email Address',
        'verify_greeting' => 'Hello :name!',
        'verify_line1' => 'Thank you for registering! Please click the button below to verify your email address.',
        'verify_action' => 'Verify Email Address',
        'verify_line2' => 'This verification link will expire in :minutes minutes.',
        'verify_line3' => 'If you did not create an account, no further action is required.',

        'reset_subject' => 'Reset Your Password',
        'reset_greeting' => 'Hello :name!',
        'reset_line1' => 'You are receiving this email because we received a password reset request for your account.',
        'reset_action' => 'Reset Password',
        'reset_line2' => 'This password reset link will expire in :minutes minutes.',
        'reset_line3' => 'If you did not request a password reset, no further action is required.',
    ],

    'messages' => [
        'registration_success' => 'Registration successful.',
        'registration_success_verify' => 'Registration successful. Please check your email to verify your account.',
        'verification_sent' => 'Verification email has been sent. Please check your inbox.',
        'verification_success' => 'Email address verified successfully.',
        'verification_already' => 'Email address is already verified.',
        'verification_invalid' => 'Invalid verification link.',
        'login_success' => 'Login successful.',
        'invalid_credentials' => 'Invalid credentials.',
        'account_blocked' => 'Your account has been temporarily blocked due to too many failed login attempts. Please try again later.',
        'user_not_found' => 'User not found.',
        '2fa_required' => 'Two-factor authentication required.',
        '2fa_invalid' => 'Invalid verification code.',
    ],
];
