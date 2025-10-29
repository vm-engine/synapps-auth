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

    'login' => [
        'title' => 'Sign In to Synapse',
        'subtitle' => 'Enter your email and password to sign in',
        'subtitle_with_register' => 'Enter your email and password to sign in or :register',
        'register_link' => 'create a new account',
        'email' => 'Email',
        'email_placeholder' => 'Enter your email',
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
        'title' => 'Verify Your Email Address',
        'subtitle' => "We've sent a verification link to your email address.",
        'instructions' => 'Please check your email inbox and click on the verification link to activate your account.',
        'email_sent' => 'Verification email sent successfully!',
        'didnt_receive' => "Didn't receive the email?",
        'resend' => 'Resend Verification Email',
        'resending' => 'Sending...',
        'back_to_dashboard' => 'Back to Dashboard',
    ],

    '2fa' => [
        'title' => 'Two-Factor Authentication',
        'subtitle' => 'Enter the 6-digit verification code sent to your email',
        'code' => 'Verification Code',
        'code_placeholder' => '000000',
        'cancel' => 'Cancel',
        'verify' => 'Verify',
        'verifying' => 'Verifying...',
        'error_title' => 'Verification Error',
    ],

    'email' => [
        'verify_subject' => 'Verify Your Email Address',
        'verify_greeting' => 'Hello :name!',
        'verify_line1' => 'Thank you for registering! Please click the button below to verify your email address.',
        'verify_action' => 'Verify Email Address',
        'verify_line2' => 'This verification link will expire in :minutes minutes.',
        'verify_line3' => 'If you did not create an account, no further action is required.',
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
