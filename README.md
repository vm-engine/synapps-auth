# Synapse Authentication Module

![License](https://img.shields.io/badge/license-MIT-blue.svg)
![Laravel](https://img.shields.io/badge/laravel-12.x-red.svg)
![Livewire](https://img.shields.io/badge/livewire-4.x-purple.svg)

Advanced authentication package for Laravel 12 applications built on the Synapse modular architecture. Provides comprehensive authentication, authorization, 2FA, ACL, and role-based permission management.

## Features

- **Complete Authentication System**
  - User login with remember me functionality
  - User registration
  - Email verification with resend capability
  - Password reset via email
  - Logout functionality (Blade component with CSRF protection)

- **Two-Factor Authentication (2FA)**
  - OTP-based authentication (6-digit codes)
  - Email-delivered verification codes
  - Automatic OTP requirement for dev role users (configurable)
  - Optional OTP enablement per user
  - Configurable OTP expiry (default: 10 minutes)
  - Integrated with Synapse Alert component for error display

- **Security Features**
  - Login attempt tracking
  - Automatic account blocking after failed attempts
  - Configurable block duration
  - IP address and user agent logging
  - User activity tracking

- **Access Control List (ACL)**
  - Fine-grained permission system
  - Module-based permissions
  - Feature and sub-feature level control
  - CRUD permissions (Create, Read, Update, Delete)

- **Role-Based Access Control (RBAC)**
  - Hierarchical role system with levels (0-999)
  - Role inheritance from higher-level roles via `based_on` relationship
  - Special "dev" role (level 0) with superuser access and mandatory 2FA
  - Full CRUD for role management with Livewire components
  - Permission assignment UI with table layout and CRUD columns
  - Module-level "Select All" checkboxes for bulk permission management
  - Alpine.js-based checkbox manipulation for instant client-side feedback
  - User-role assignment (many-to-many relationship)
  - Toastr notifications for success/error messages

- **User Management**
  - Full CRUD operations for users
  - User activity log viewing
  - Blocked login management
  - Failed login attempt reset

- **API User Management**
  - Dedicated API user accounts for server-to-server authentication
  - Permanent bearer tokens (never expire, no login flow required)
  - Per-token IP whitelist with CIDR range support (e.g. `10.0.0.0/24`)
  - Per-token HMAC signing secrets (encrypted at rest, one-time plaintext display)
  - Token management UI (generate, revoke, list tokens, edit allowed IPs, Generate/Rotate/Clear signing secret)
  - One-time plaintext token display with copy-to-clipboard (HTTP fallback included)
  - Reuses existing role/permission system for API users
  - Separate admin interface from regular users

- **HMAC Request Signing** (`api.signed` middleware)
  - HMAC-SHA256 request signatures for high-value API endpoints (integrity + replay protection beyond the bearer token)
  - Canonical `StringToSign`: `METHOD\nPATH\nX-Timestamp\nSHA256(BODY)`
  - Configurable clock-skew tolerance via `synapps.auth.api.signing.tolerance_seconds` (default 300s) or per-route override (`api.signed:60`)
  - Strict ISO 8601 validation on `X-Timestamp` — permissive Carbon formats are rejected
  - Constant-time signature comparison (`hash_equals`) — immune to timing attacks
  - Distinct error codes for each failure: `missing_signature_headers`, `invalid_timestamp`, `timestamp_expired`, `signing_not_configured`, `invalid_signature`

- **Session-Based State Persistence**
  - All list/table components remember their search, filter, sort, and pagination state in the session via the `RemembersQueryParams` trait
  - Navigating back from a detail view (breadcrumb, browser back, direct link) restores previous state automatically
  - URL query parameters always take precedence, so shared/bookmarked URLs continue to work correctly
  - `clearFilters()` methods call `forgetRememberedParams()` to fully reset session state

- **Role Management**
  - Full CRUD operations for roles with Livewire components
  - Role list with search and filtering
  - Role creation with automatic slug generation (Alpine.js)
  - Role editing with dev role protection
  - Permission assignment with intuitive table UI
  - Role hierarchy configuration with `based_on` inheritance
  - Permission copying from parent roles
  - Role deletion with safety checks (user count, dependent roles)

- **Administrative Tools**
  - Blocked logins list and management
  - Authentication configuration interface
  - User activity monitoring
  - Security settings management

- **Developer Experience**
  - Helper functions for permission checks
  - Blade directives for UI control
  - Facades for clean API access
  - Livewire components for rapid development
  - View fallback system (app → package)
  - Custom Authenticate middleware with module route support
  - Synapse Alert component integration for consistent error messaging

## Requirements

- PHP 8.2 or higher
- Laravel 12.x
- Livewire 4.x (transitive via `vm-engine/synapse`)
- vm-engine/synapse ^2.4.5

## Installation

### Step 1: Install via Composer

This is a private package — add its VCS repository to your `composer.json` **before** requiring it, so Composer knows where to fetch it from:

```json
{
    "repositories": [
        {
            "type": "vcs",
            "url": "ssh://git@repo.4visionmedia.com:40288/vm-engine/synapps-auth.git"
        }
    ]
}
```

Then require it:

```bash
composer require vm-engine/synapps-auth
```

### Step 2: Run Installation Command

```bash
php artisan synauth:install
```

This interactive command will:
- Prompt for feature configuration
- Ask if you want to override Laravel's default auth middleware
- Set security settings
- Create the initial "dev" user
- Save configuration to `synapps/config/auth.json`
- Run migrations

**Example Installation Flow:**

```
┌ Synapse Authentication Installation ─────────────────────────────┐
│                                                                   │
│  Use Synapse Auth as default (standard "auth" middleware)?       │
│  > yes                                                            │
│                                                                   │
│  Enable user registration? (yes/no) [yes]:                       │
│  > yes                                                            │
│                                                                   │
│  Enable email verification? (yes/no) [yes]:                      │
│  > yes                                                            │
│                                                                   │
│  Enable Two-Factor Authentication? (yes/no) [yes]:               │
│  > yes                                                            │
│                                                                   │
│  Max login attempts before blocking [5]:                         │
│  > 5                                                              │
│                                                                   │
│  Block duration in minutes [30]:                                 │
│  > 30                                                             │
│                                                                   │
│  Dev user name:                                                   │
│  > Admin User                                                     │
│                                                                   │
│  Dev user email:                                                  │
│  > admin@example.com                                              │
│                                                                   │
│  Dev user password:                                               │
│  > ********                                                       │
│                                                                   │
└───────────────────────────────────────────────────────────────────┘

  INFO  Configuration saved to synapps/config/auth.json
  INFO  Migrations completed.
  INFO  Dev user created successfully.
  INFO  Synapse Auth installation complete!
```

### Step 3: Discover Modules

```bash
php artisan synapse:discover
```

### Step 4: Compile Configuration (includes ACL)

```bash
php artisan config:cache
```

This compiles all module ACLs into `synapps/config/compiled/acl.json`.

### Step 5: Run Migrations (if not done by installer)

```bash
php artisan migrate
```

## Quick Start

### Protecting Routes

**If you enabled "Use Synapse Auth as default" during installation:**

Use Laravel's standard `auth` middleware - it works automatically!

```php
// routes/web.php
use Illuminate\Support\Facades\Route;

Route::middleware(['auth'])->group(function () {
    Route::get('/dashboard', function () {
        return view('dashboard');
    });
});
```

When `override_default_auth` is `true` in your configuration, Synapse Auth automatically:
- Overrides Laravel's default `auth` middleware
- Redirects unauthenticated users to `auth.login` (the Synapse module prefixed route)
- Maintains all standard Laravel authentication behavior

**If you did NOT override default auth:**

Use the explicit `synauth:auth` middleware:

```php
Route::middleware(['synauth:auth'])->group(function () {
    Route::get('/dashboard', function () {
        return view('dashboard');
    });
});
```

### Checking Permissions in Routes

Use the `can-access` middleware for fine-grained access control:

```php
Route::middleware(['auth', 'can-access:blog.posts.create'])
    ->get('/posts/create', [PostController::class, 'create']);

Route::middleware(['auth', 'can-access:blog.posts.update'])
    ->put('/posts/{post}', [PostController::class, 'update']);
```

### Using Helper Functions

```php
// Get authenticated user
$user = auth_user();

// Check permission
if (has_permission('blog', 'posts', 'create')) {
    // User can create posts
}

// Check role
if (has_role('admin')) {
    // User is an admin
}

// Check if dev user
if (is_dev()) {
    // User has dev role
}
```

### Using Blade Directives

```blade
{{-- Check permission --}}
@canAccess('blog.posts', 'create')
    <a href="/posts/create" class="btn btn-primary">Create Post</a>
@endCanAccess

{{-- Check role --}}
@hasRole('admin')
    <a href="/admin" class="btn btn-secondary">Admin Panel</a>
@endHasRole

{{-- Check dev role --}}
@isDev
    <a href="/dev/tools" class="btn btn-warning">Developer Tools</a>
@endIsDev
```

### Using Facades

```php
use VmEngine\SynAuth\Facades\Auth;
use VmEngine\SynAuth\Facades\Permission;

// Get current user
$user = Auth::user();

// Check permission with facade
if (Permission::check('blog', 'posts', 'delete')) {
    // Can delete posts
}

// Get user permissions
$permissions = Permission::getUserPermissions($user);
```

## Configuration

### Configuration File

The installation command automatically creates `synapps/config/auth.json` with your chosen settings.

**Configuration Structure:**

```json
{
    "override_default_auth": true,
    "features": {
        "registration": true,
        "email_verification": true,
        "two_factor": true,
        "remember_me": true,
        "password_reset": true
    },
    "security": {
        "max_login_attempts": 5,
        "block_duration_minutes": 30,
        "require_2fa_for_dev": true,
        "otp_expiry_minutes": 10
    },
    "session": {
        "lifetime": 120,
        "expire_on_close": false
    },
    "routes": {
        "prefix": "",
        "backend_prefix": "apps",
        "after_login": "backend.home.dashboard",
        "after_logout": "home.guest",
        "middleware": ["web"]
    }
}
```

### Accessing Configuration

The auth configuration is merged into the Synapse config and accessible via `config('synapps.auth')`:

```php
// Check if feature is enabled
if (config('synapps.auth.features.registration')) {
    // Registration is enabled
}

// Get security settings
$maxAttempts = config('synapps.auth.security.max_login_attempts');
$blockDuration = config('synapps.auth.security.block_duration_minutes');

// Check if default auth is overridden
$useDefaultAuth = config('synapps.auth.override_default_auth');
```

### Editing Configuration

You can manually edit `synapps/config/auth.json` to change settings. After editing, clear the config cache:

```bash
php artisan config:clear
```

Alternatively, use the interactive `synauth:config` command to update any configuration option at any time (same wizard as the install command, but non-destructive):

```bash
php artisan synauth:config

# Apply all defaults without prompts
php artisan synauth:config --no-prompts
```

The command covers all configuration sections: feature toggles, 2FA options (Email OTP, TOTP, issuer name, backup codes), login credential mode, username settings, security settings, session settings, and route prefixes.

## Usage

### Registering Module Permissions

In your module's service provider:

```php
use VmEngine\SynAuth\Services\AclService;

class BlogServiceProvider extends ServiceProvider
{
    public function boot(): void
    {
        // Register permissions for your module
        app(AclService::class)->registerModulePermissions('blog', [
            'posts' => ['create', 'read', 'update', 'delete'],
            'categories' => ['create', 'read', 'update', 'delete'],
            'comments' => ['create', 'read', 'update', 'delete'],
        ]);
    }
}
```

### Creating Roles Programmatically

```php
use VmEngine\SynAuth\Models\Role;
use VmEngine\SynAuth\Models\Permission;
use VmEngine\SynAuth\Models\AclRule;

// Create role
$role = Role::create([
    'name' => 'Blog Editor',
    'slug' => 'blog-editor',
    'level' => 10,
    'description' => 'Can manage blog posts',
]);

// Find permissions
$createPostPermission = Permission::where('module_slug', 'blog')
    ->where('feature_slug', 'posts')
    ->where('can_create', true)
    ->first();

// Assign permission to role
AclRule::create([
    'role_id' => $role->id,
    'permission_id' => $createPostPermission->id,
]);

// Assign role to user
$user->roles()->attach($role->id);
```

### Logging User Activity

```php
use VmEngine\SynAuth\Services\ActivityLogService;

app(ActivityLogService::class)->log(
    user: $user,
    action: 'created',
    module: 'blog',
    feature: 'posts',
    description: 'Created new blog post: ' . $post->title
);
```

### View Fallback System

The module uses a view fallback system. To customize views:

1. **Application-level** - Create views in `resources/views/vendor/synapps-auth/`
2. **Package-level** - Falls back to package views if not found

Example in Livewire component:

```php
public function render()
{
    // Tries: resources/views/vendor/synapps-auth/livewire/login.blade.php
    // Falls back to: vendor/vm-engine/synapps-auth/resources/views/livewire/login.blade.php
    return view('synapps-auth::livewire.login');
}
```

### Using Components

#### Logout Button Component

The package provides a Blade component for logout functionality:

```blade
{{-- Basic logout button --}}
<x-synauth-logout>
    Logout
</x-synauth-logout>

{{-- With custom styling --}}
<x-synauth-logout class="btn btn-danger">
    <i class="fa-solid fa-right-from-bracket"></i> Sign Out
</x-synauth-logout>

{{-- As a link-styled button --}}
<x-synauth-logout class="text-sm text-red-600 hover:underline">
    Logout
</x-synauth-logout>
```

The component:
- Automatically creates a POST form with CSRF protection
- Redirects to `synapps.auth.routes.after_logout` configured route
- Supports all standard HTML button attributes via `$attributes`
- Uses the slot for button content

#### Error Display with Synapse Alert

The login page uses the Synapse Alert component for consistent error messaging:

```blade
{{-- In your views --}}
@if ($errorMessage)
    <x-synapse-alert
        type="danger"
        title="Authentication Error"
        class="mb-4"
    >
        {{ $errorMessage }}
        @if ($attemptsRemaining !== null)
            <div class="mt-2 text-sm">
                <strong>{{ $attemptsRemaining }}</strong> attempt(s) remaining before account lockout.
            </div>
        @endif
    </x-synapse-alert>
@endif
```

Available alert types: `success`, `warning`, `danger`, `info`

## Available Routes

After installation, these routes are available:

```
GET  /login                  - Login page
POST /login                  - Process login
GET  /register               - Registration page
POST /register               - Process registration
GET  /forgot-password        - Forgot password page
POST /forgot-password        - Send reset link
GET  /reset-password/{token} - Reset password page
POST /reset-password         - Process password reset
GET  /verify-email           - Email verification page
POST /verify-email/resend    - Resend verification email
GET  /two-factor-challenge   - 2FA OTP input page
POST /two-factor-challenge   - Verify OTP
POST /logout                 - Logout

# Protected routes (require auth)
GET  /users                  - User list
GET  /users/create           - Create user
POST /users                  - Store user
GET  /users/{id}/edit        - Edit user
PUT  /users/{id}             - Update user
DELETE /users/{id}           - Delete user

GET  /roles                  - Role list
GET  /roles/create           - Create role
POST /roles                  - Store role
GET  /roles/{id}/edit        - Edit role
PUT  /roles/{id}             - Update role
DELETE /roles/{id}           - Delete role

# API User routes (require auth.api_users permission)
GET  /admin/api-users            - API user list
GET  /admin/api-users/create     - Create API user
GET  /admin/api-users/{id}/edit  - Edit API user

# Admin routes (require dev role)
GET  /admin/blocked-logins   - Blocked logins list
POST /admin/unblock/{email}  - Unblock user
GET  /admin/auth-config      - Auth configuration
PUT  /admin/auth-config      - Update configuration
GET  /admin/activity-log     - User activity log
```

## API Reference

### Helper Functions

```php
// Get authenticated user
auth_user(): ?User

// Check permission
has_permission(string $module, string $feature, string $action): bool

// Check role
has_role(string $role): bool

// Check if user is dev
is_dev(): bool
```

### Blade Directives

```blade
@canAccess($module.feature, $action)
    <!-- Content -->
@endCanAccess

@hasRole($role)
    <!-- Content -->
@endHasRole

@isDev
    <!-- Content -->
@endIsDev
```

### Facades

```php
// Auth Facade
SynapseAuth::user()
SynapseAuth::login($user)
SynapseAuth::logout()
SynapseAuth::check()

// Permission Facade
Permission::check($module, $feature, $action)
Permission::getUserPermissions($user)
Permission::registerModulePermissions($module, $permissions)
```

### Models

```php
// User Model
VmEngine\SynAuth\Models\User
- hasRole($role): bool
- getRoles(): Collection
- can($module, $feature, $action): bool
- isBlocked(): bool
- block($minutes): void
- unblock(): void

// Role Model
VmEngine\SynAuth\Models\Role
- users(): BelongsToMany
- permissions(): HasManyThrough
- isHigherThan(Role $role): bool

// Permission Model
VmEngine\SynAuth\Models\Permission
- roles(): HasManyThrough
- getFullSlug(): string

// LoginAttempt Model
VmEngine\SynAuth\Models\LoginAttempt
- scopeForEmail($query, $email)
- scopeFailed($query)
- scopeSuccessful($query)

// UserActivity Model
VmEngine\SynAuth\Models\UserActivity
- user(): BelongsTo
- scopeForUser($query, $user)
- scopeForModule($query, $module)
```

## Testing

### Running Tests

```bash
# Run all package tests (from Laravel project root)
php vendor/bin/pest packages/synapps-auth/tests

# Run feature tests only
php vendor/bin/pest packages/synapps-auth/tests/Feature

# Run specific test
php vendor/bin/pest --filter=test_user_can_login
```

### Example Tests

```php
use VmEngine\SynAuth\Models\User;
use Livewire\Volt\Volt;

test('user can login with valid credentials', function () {
    $user = User::factory()->create([
        'email' => 'test@example.com',
        'password' => bcrypt('password'),
    ]);

    $this->post('/login', [
        'email' => 'test@example.com',
        'password' => 'password',
    ])->assertRedirect('/dashboard');

    $this->assertAuthenticated();
});

test('login is blocked after max attempts', function () {
    $user = User::factory()->create();

    // Attempt login 5 times with wrong password
    for ($i = 0; $i < 5; $i++) {
        $this->post('/login', [
            'email' => $user->email,
            'password' => 'wrong-password',
        ]);
    }

    // 6th attempt should be blocked
    $this->post('/login', [
        'email' => $user->email,
        'password' => 'correct-password',
    ])->assertSessionHas('error', 'Account temporarily blocked');
});
```

## Security

If you discover any security-related issues, please email security@vm-engine.com instead of using the issue tracker.

## Credits

- [VM Engine Team](https://github.com/vm-engine)
- [All Contributors](../../contributors)

## License

The MIT License (MIT). Please see [License File](LICENSE.md) for more information.

## Support

- [Documentation](docs/)
- [Issue Tracker](https://github.com/vm-engine/synapps-auth/issues)
- [Discussions](https://github.com/vm-engine/synapps-auth/discussions)

## Changelog

Please see [CHANGELOG](CHANGELOG.md) for recent changes.

## Contributing

Please see [CONTRIBUTING](CONTRIBUTING.md) for details.
