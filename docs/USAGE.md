# Usage Guide

Comprehensive guide for using the Synapse Authentication Module in your Laravel application.

## Table of Contents

- [Basic Authentication](#basic-authentication)
- [Route Protection](#route-protection)
- [Permission System](#permission-system)
- [Role Management](#role-management)
- [User Management](#user-management)
- [Two-Factor Authentication](#two-factor-authentication)
- [Activity Logging](#activity-logging)
- [Advanced Usage](#advanced-usage)

## Basic Authentication

### Login

The module provides a complete login system with Livewire components.

**Route:**
```
GET  /login  - Display login form
POST /login  - Process login
```

**Programmatic Login:**

```php
use VmEngine\SynmodAuth\Services\AuthService;

$authService = app(AuthService::class);

$result = $authService->login([
    'email' => 'user@example.com',
    'password' => 'password',
    'remember' => true,
]);

if ($result['success']) {
    // Login successful
    $user = $result['user'];
} else {
    // Login failed
    $error = $result['message'];
}
```

**In Controller:**

```php
use VmEngine\SynmodAuth\Facades\Auth;

public function login(Request $request)
{
    $credentials = $request->only(['email', 'password']);

    if (Auth::attempt($credentials)) {
        return redirect()->intended('/dashboard');
    }

    return back()->withErrors(['email' => 'Invalid credentials']);
}
```

### Registration

**Route:**
```
GET  /register  - Display registration form
POST /register  - Process registration
```

**Programmatic Registration:**

```php
use VmEngine\SynmodAuth\Models\User;
use VmEngine\SynmodAuth\Models\Role;

$user = User::create([
    'name' => 'John Doe',
    'email' => 'john@example.com',
    'password' => bcrypt('password'),
]);

// Assign default role
$userRole = Role::where('slug', 'user')->first();
$user->roles()->attach($userRole);

// Send verification email (if enabled)
if (config('synmod-auth.features.email_verification')) {
    $user->sendEmailVerificationNotification();
}
```

### Logout

**Route:**
```
POST /logout  - Logout user
```

**Programmatic Logout:**

```php
use VmEngine\SynmodAuth\Facades\Auth;

Auth::logout();
```

### Password Reset

**Routes:**
```
GET  /forgot-password        - Display forgot password form
POST /forgot-password        - Send reset link
GET  /reset-password/{token} - Display reset form
POST /reset-password         - Process password reset
```

**Programmatic Password Reset:**

```php
use VmEngine\SynmodAuth\Services\AuthService;

$authService = app(AuthService::class);

// Send reset link
$authService->sendPasswordResetLink('user@example.com');

// Reset password
$authService->resetPassword([
    'token' => $token,
    'email' => 'user@example.com',
    'password' => 'new_password',
    'password_confirmation' => 'new_password',
]);
```

## Route Protection

### Basic Authentication Middleware

Protect routes requiring authentication:

```php
// Single route
Route::get('/dashboard', function () {
    return view('dashboard');
})->middleware('synapse.auth');

// Route group
Route::middleware(['synapse.auth'])->group(function () {
    Route::get('/profile', [ProfileController::class, 'show']);
    Route::get('/settings', [SettingsController::class, 'index']);
});

// In controller constructor
class DashboardController extends Controller
{
    public function __construct()
    {
        $this->middleware('synapse.auth');
    }
}
```

### Permission-Based Protection

Protect routes with specific permissions:

```php
// Single permission
Route::middleware(['synapse.auth', 'check.permission:blog.posts,create'])
    ->get('/posts/create', [PostController::class, 'create']);

// Multiple permissions (any match)
Route::middleware([
    'synapse.auth',
    'check.permission:blog.posts,update|blog.posts,delete'
])->get('/posts/{id}/edit', [PostController::class, 'edit']);

// Module-level permission
Route::middleware(['synapse.auth', 'check.permission:admin.*,read'])
    ->prefix('admin')
    ->group(function () {
        // All admin routes
    });
```

### Role-Based Protection

Using custom middleware for role checking:

```php
// Create custom middleware
namespace App\Http\Middleware;

class CheckRole
{
    public function handle($request, Closure $next, $role)
    {
        if (!has_role($role)) {
            abort(403, 'Unauthorized');
        }

        return $next($request);
    }
}

// Register middleware in bootstrap/app.php
->withMiddleware(function (Middleware $middleware) {
    $middleware->alias(['role' => CheckRole::class]);
})

// Use in routes
Route::middleware(['synapse.auth', 'role:admin'])
    ->get('/admin', [AdminController::class, 'index']);
```

## Permission System

### Checking Permissions

**In Controllers:**

```php
use VmEngine\SynmodAuth\Facades\Permission;

public function store(Request $request)
{
    if (!Permission::check('blog', 'posts', 'create')) {
        abort(403, 'You do not have permission to create posts');
    }

    // Create post
}
```

**Using Helper Functions:**

```php
if (has_permission('blog', 'posts', 'update')) {
    // User can update posts
}

if (has_permission('blog', 'categories', 'delete')) {
    // User can delete categories
}
```

**In Blade Views:**

```blade
@canAccess('blog.posts', 'create')
    <a href="/posts/create" class="btn btn-primary">
        Create New Post
    </a>
@endCanAccess

@canAccess('blog.posts', 'update')
    <a href="/posts/{{ $post->id }}/edit" class="btn btn-secondary">
        Edit Post
    </a>
@endCanAccess

@canAccess('blog.posts', 'delete')
    <button wire:click="delete({{ $post->id }})" class="btn btn-danger">
        Delete Post
    </button>
@endCanAccess
```

### Registering Module Permissions

In your module's service provider:

```php
namespace SynApps\Modules\Blog;

use Illuminate\Support\ServiceProvider;
use VmEngine\SynmodAuth\Services\AclService;

class BlogServiceProvider extends ServiceProvider
{
    public function boot(): void
    {
        // Register permissions
        app(AclService::class)->registerModulePermissions('blog', [
            'posts' => ['create', 'read', 'update', 'delete'],
            'categories' => ['create', 'read', 'update', 'delete'],
            'comments' => ['create', 'read', 'update', 'delete'],
            'tags' => ['create', 'read', 'update', 'delete'],
        ]);
    }
}
```

**With Sub-Features:**

```php
app(AclService::class)->registerModulePermissions('ecommerce', [
    'products' => ['create', 'read', 'update', 'delete'],
    'products.categories' => ['create', 'read', 'update', 'delete'],
    'products.variants' => ['create', 'read', 'update', 'delete'],
    'orders' => ['create', 'read', 'update', 'delete'],
    'customers' => ['create', 'read', 'update', 'delete'],
]);
```

### Permission Inheritance

Permissions can inherit from higher-level permissions:

```php
// Check if user has ANY permission for the module
if (has_permission('blog', '*', 'read')) {
    // User can read anything in blog module
}

// Check if user has permission for any action on a feature
if (has_permission('blog', 'posts', '*')) {
    // User can do anything with posts
}
```

## Role Management

### Creating Roles

**Programmatically:**

```php
use VmEngine\SynmodAuth\Models\Role;

$role = Role::create([
    'name' => 'Blog Editor',
    'slug' => 'blog-editor',
    'level' => 10,
    'description' => 'Can create and edit blog posts',
]);
```

**With Role Inheritance:**

```php
// Create a higher-level role
$admin = Role::create([
    'name' => 'Administrator',
    'slug' => 'admin',
    'level' => 5,
    'description' => 'Administrator with full access',
]);

// Create a role based on admin but with restrictions
$moderator = Role::create([
    'name' => 'Moderator',
    'slug' => 'moderator',
    'level' => 8,
    'based_on_role_id' => $admin->id,
    'description' => 'Moderator with limited admin access',
]);
```

### Assigning Permissions to Roles

```php
use VmEngine\SynmodAuth\Models\Permission;
use VmEngine\SynmodAuth\Models\AclRule;

// Find permissions
$permissions = Permission::where('module_slug', 'blog')
    ->where('feature_slug', 'posts')
    ->where('can_create', true)
    ->orWhere('can_update', true)
    ->get();

// Assign to role
foreach ($permissions as $permission) {
    AclRule::create([
        'role_id' => $role->id,
        'permission_id' => $permission->id,
    ]);
}
```

### Assigning Roles to Users

```php
use VmEngine\SynmodAuth\Models\User;

$user = User::find(1);

// Assign single role
$user->roles()->attach($roleId);

// Assign multiple roles
$user->roles()->attach([1, 2, 3]);

// Sync roles (removes others)
$user->roles()->sync([1, 2]);

// Detach role
$user->roles()->detach($roleId);
```

### Checking User Roles

```php
// Using helper
if (has_role('admin')) {
    // User is admin
}

// Using model method
if ($user->hasRole('blog-editor')) {
    // User has blog-editor role
}

// Check multiple roles (any match)
if ($user->hasAnyRole(['admin', 'moderator'])) {
    // User is admin OR moderator
}

// Check multiple roles (all must match)
if ($user->hasAllRoles(['user', 'verified'])) {
    // User has both roles
}
```

**In Blade:**

```blade
@hasRole('admin')
    <a href="/admin" class="nav-link">Admin Panel</a>
@endHasRole

@isDev
    <a href="/dev/tools" class="nav-link">Developer Tools</a>
@endIsDev
```

### The "dev" Role

The special "dev" role has unique characteristics:

1. **Bypasses all permission checks** - Always returns `true` for any permission
2. **Level 0** - Highest level in the hierarchy
3. **Requires OTP for login** - Extra security layer
4. **Cannot be deleted** - Protected system role
5. **Cannot be assigned through UI** - Only via console/seeder

```php
// Check if user is dev
if (is_dev()) {
    // User has superuser access
}

// Dev users automatically pass all permission checks
has_permission('any', 'module', 'any'); // true for dev users
```

## User Management

### Creating Users

**Via UI:**
- Navigate to `/users/create`
- Fill in user details
- Assign roles
- Submit form

**Programmatically:**

```php
use VmEngine\SynmodAuth\Models\User;
use VmEngine\SynmodAuth\Models\Role;

$user = User::create([
    'name' => 'Jane Doe',
    'email' => 'jane@example.com',
    'password' => bcrypt('password'),
    'email_verified_at' => now(),
]);

// Assign role
$role = Role::where('slug', 'user')->first();
$user->roles()->attach($role);
```

### Updating Users

```php
$user = User::find(1);

$user->update([
    'name' => 'Jane Smith',
    'email' => 'jane.smith@example.com',
]);

// Update password
$user->update([
    'password' => bcrypt('new_password'),
]);
```

### Deleting Users

```php
$user = User::find(1);

// Soft delete (if using SoftDeletes trait)
$user->delete();

// Permanently delete
$user->forceDelete();
```

### Blocking/Unblocking Users

```php
$user = User::find(1);

// Block user for 30 minutes
$user->block(30);

// Unblock user
$user->unblock();

// Check if blocked
if ($user->isBlocked()) {
    // User is currently blocked
}
```

### Listing Users

```php
// All users
$users = User::all();

// With roles
$users = User::with('roles')->get();

// Paginated
$users = User::paginate(20);

// With filters
$users = User::where('email_verified_at', '!=', null)
    ->whereHas('roles', function ($query) {
        $query->where('slug', 'admin');
    })
    ->get();
```

## Two-Factor Authentication

### Enabling 2FA for Users

**Via UI:**
- User navigates to `/profile/security`
- Clicks "Enable Two-Factor Authentication"
- Receives OTP via email
- Enters OTP to enable

**Programmatically:**

```php
use VmEngine\SynmodAuth\Services\TwoFactorService;

$twoFactorService = app(TwoFactorService::class);

// Enable 2FA for user
$twoFactorService->enable($user);

// Send OTP
$twoFactorService->sendOtp($user);

// Verify OTP
$isValid = $twoFactorService->verify($user, $otpCode);

if ($isValid) {
    // OTP is valid, complete login
}
```

### 2FA Login Flow

1. User enters credentials
2. Credentials validated
3. If 2FA enabled, redirect to `/two-factor-challenge`
4. OTP sent to user's email
5. User enters OTP
6. OTP verified
7. Login completed

### Disabling 2FA

```php
$twoFactorService = app(TwoFactorService::class);

$twoFactorService->disable($user);
```

## Activity Logging

### Automatic Logging

The module automatically logs:
- Login attempts (successful and failed)
- Logout events
- Password resets
- Email verifications
- 2FA enable/disable
- Permission changes
- Role assignments

### Manual Activity Logging

```php
use VmEngine\SynmodAuth\Services\ActivityLogService;

$activityLog = app(ActivityLogService::class);

// Log activity
$activityLog->log(
    user: auth_user(),
    action: 'created',
    module: 'blog',
    feature: 'posts',
    description: 'Created new blog post: ' . $post->title
);

// Log with custom data
$activityLog->log(
    user: auth_user(),
    action: 'updated',
    module: 'blog',
    feature: 'posts',
    description: 'Updated post: ' . $post->title,
    metadata: [
        'post_id' => $post->id,
        'changes' => $post->getDirty(),
    ]
);
```

### Retrieving Activity Logs

```php
use VmEngine\SynmodAuth\Models\UserActivity;

// All activities for a user
$activities = UserActivity::where('user_id', $user->id)->get();

// Recent activities
$recent = UserActivity::latest()->take(10)->get();

// Activities for a module
$blogActivities = UserActivity::where('module', 'blog')->get();

// With relationships
$activities = UserActivity::with('user')->latest()->paginate(20);
```

### Viewing Activity Logs (Admin)

**Via UI:**
- Navigate to `/admin/activity-log` (requires dev role)
- Filter by user, module, action, date range
- Export logs if needed

## Advanced Usage

### Custom Authentication Guards

Create a custom guard for API authentication:

```php
// config/auth.php
'guards' => [
    'synapse-api' => [
        'driver' => 'synapse',
        'provider' => 'users',
    ],
],
```

### Custom Permission Resolvers

Extend the permission system with custom logic:

```php
use VmEngine\SynmodAuth\Services\AclService;

class CustomAclService extends AclService
{
    public function check(string $module, string $feature, string $action): bool
    {
        // Custom logic here
        if ($this->customCondition()) {
            return true;
        }

        return parent::check($module, $feature, $action);
    }

    private function customCondition(): bool
    {
        // Your custom permission logic
        return false;
    }
}

// Register in service provider
$this->app->singleton('synapse.permission', function ($app) {
    return new CustomAclService();
});
```

### Event Listeners

Listen to authentication events:

```php
use Illuminate\Support\Facades\Event;
use VmEngine\SynmodAuth\Events\UserLoggedIn;
use VmEngine\SynmodAuth\Events\UserBlocked;

Event::listen(UserLoggedIn::class, function ($event) {
    // Handle user login
    logger('User logged in: ' . $event->user->email);
});

Event::listen(UserBlocked::class, function ($event) {
    // Handle user blocking
    // Send notification to admin
});
```

### View Customization

The module uses a fallback system for views:

```php
// In Livewire component
public function render()
{
    // First tries: resources/views/components/layout/login.blade.php
    // Then tries: resources/views/vendor/synmod-auth/livewire/login.blade.php
    // Finally uses: vendor/vm-engine/synmod-auth/resources/views/livewire/login.blade.php

    return view('synmod-auth::livewire.login')
        ->layout('components.layout.app');
}
```

**Override views:**

1. Publish views:
```bash
php artisan vendor:publish --tag=synmod-auth-views
```

2. Edit views in `resources/views/vendor/synmod-auth/`

### Multi-Tenancy Support

Integrate with multi-tenancy packages:

```php
use VmEngine\SynmodAuth\Models\User;

class User extends \VmEngine\SynmodAuth\Models\User
{
    use BelongsToTenant; // From your tenancy package

    public function can($module, $feature, $action): bool
    {
        // Check tenant context
        if (!$this->belongsToCurrentTenant()) {
            return false;
        }

        return parent::can($module, $feature, $action);
    }
}
```

## Next Steps

- [API Reference](API.md)
- [Testing Guide](TESTING.md)
- [Customization Guide](CUSTOMIZATION.md)
- [Troubleshooting](TROUBLESHOOTING.md)
