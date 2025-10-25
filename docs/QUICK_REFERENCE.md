# Quick Reference Guide

Quick reference for common tasks in the Synapse Authentication Module.

## Installation

```bash
composer require vm-engine/synmod-auth
php artisan synapse:auth:install
php artisan synapse:discover
php artisan migrate
```

## Basic Usage

### Protect Routes

```php
Route::middleware(['synapse.auth'])->group(function () {
    Route::get('/dashboard', [DashboardController::class, 'index']);
});
```

### Check Permissions in Routes

```php
Route::middleware(['synapse.auth', 'check.permission:blog.posts,create'])
    ->post('/posts', [PostController::class, 'store']);
```

### Check Permissions in Code

```php
if (has_permission('blog', 'posts', 'update')) {
    // User can update posts
}
```

### Check Permissions in Blade

```blade
@canAccess('blog.posts', 'create')
    <button>Create Post</button>
@endCanAccess
```

### Check Roles

```php
// In code
if (has_role('admin')) {
    // User is admin
}

// In Blade
@hasRole('admin')
    <a href="/admin">Admin Panel</a>
@endHasRole
```

## User Management

### Create User

```php
use VmEngine\SynmodAuth\Models\User;
use VmEngine\SynmodAuth\Models\Role;

$user = User::create([
    'name' => 'John Doe',
    'email' => 'john@example.com',
    'password' => bcrypt('password'),
]);

$role = Role::where('slug', 'user')->first();
$user->roles()->attach($role);
```

### Update User

```php
$user->update([
    'name' => 'Jane Doe',
    'email' => 'jane@example.com',
]);
```

### Block/Unblock User

```php
$user->block(30); // Block for 30 minutes
$user->unblock();
```

## Role Management

### Create Role

```php
use VmEngine\SynmodAuth\Models\Role;

$role = Role::create([
    'name' => 'Editor',
    'slug' => 'editor',
    'level' => 10,
    'description' => 'Content editor role',
]);
```

### Assign Role to User

```php
$user->roles()->attach($roleId);
```

### Check User Role

```php
if ($user->hasRole('editor')) {
    // User is editor
}
```

## Permission Management

### Register Module Permissions

```php
use VmEngine\SynmodAuth\Services\AclService;

app(AclService::class)->registerModulePermissions('blog', [
    'posts' => ['create', 'read', 'update', 'delete'],
    'categories' => ['create', 'read', 'update', 'delete'],
]);
```

### Assign Permission to Role

```php
use VmEngine\SynmodAuth\Models\{Permission, AclRule};

$permission = Permission::where('module_slug', 'blog')
    ->where('feature_slug', 'posts')
    ->where('can_create', true)
    ->first();

AclRule::create([
    'role_id' => $role->id,
    'permission_id' => $permission->id,
]);
```

### Check Permission

```php
// Using helper
if (has_permission('blog', 'posts', 'create')) {
    // Has permission
}

// Using facade
use VmEngine\SynmodAuth\Facades\Permission;

if (Permission::check('blog', 'posts', 'create')) {
    // Has permission
}

// On user model
if ($user->can('blog', 'posts', 'create')) {
    // Has permission
}
```

## Activity Logging

### Log Activity

```php
use VmEngine\SynmodAuth\Services\ActivityLogService;

app(ActivityLogService::class)->log(
    user: auth_user(),
    action: 'created',
    module: 'blog',
    feature: 'posts',
    description: 'Created post: ' . $post->title,
    metadata: ['post_id' => $post->id]
);
```

### Retrieve Activities

```php
use VmEngine\SynmodAuth\Models\UserActivity;

// For specific user
$activities = UserActivity::where('user_id', $user->id)->get();

// For module
$activities = UserActivity::where('module', 'blog')->get();

// Recent activities
$recent = UserActivity::latest()->take(10)->get();
```

## Two-Factor Authentication

### Enable 2FA

```php
use VmEngine\SynmodAuth\Services\TwoFactorService;

$twoFactorService = app(TwoFactorService::class);
$twoFactorService->enable($user);
```

### Send OTP

```php
$twoFactorService->sendOtp($user);
```

### Verify OTP

```php
if ($twoFactorService->verify($user, $otpCode)) {
    // OTP is valid
}
```

### Disable 2FA

```php
$twoFactorService->disable($user);
```

## Helper Functions

```php
// Get authenticated user
$user = auth_user();

// Check permission
has_permission('blog', 'posts', 'create'); // bool

// Check role
has_role('admin'); // bool

// Check dev role
is_dev(); // bool
```

## Blade Directives

```blade
{{-- Permission check --}}
@canAccess('blog.posts', 'create')
    <button>Create</button>
@endCanAccess

{{-- Role check --}}
@hasRole('admin')
    <a href="/admin">Admin</a>
@endHasRole

{{-- Dev check --}}
@isDev
    <div>Dev Tools</div>
@endIsDev
```

## Middleware

```php
// Authentication
Route::middleware(['synapse.auth'])->group(function () {
    // Protected routes
});

// Permission check
Route::middleware(['check.permission:blog.posts,create'])
    ->post('/posts', [PostController::class, 'store']);

// Multiple permissions (OR)
Route::middleware(['check.permission:blog.posts,update|blog.posts,delete'])
    ->get('/posts/{id}/edit', [PostController::class, 'edit']);

// Block check
Route::middleware(['check.blocked'])->group(function () {
    // Routes blocked users can't access
});
```

## Facades

```php
use VmEngine\SynmodAuth\Facades\{Auth, Permission};

// Auth facade
$user = Auth::user();
Auth::login($user);
Auth::logout();
Auth::attempt($credentials);

// Permission facade
Permission::check('blog', 'posts', 'create');
Permission::checkForUser($user, 'blog', 'posts', 'update');
Permission::registerModulePermissions('blog', [...]);
```

## Configuration

```php
// Get config value
config('synmod-auth.security.max_login_attempts'); // 5

// Check if feature enabled
config('synmod-auth.features.two_factor'); // true/false
```

## Artisan Commands

```bash
# Install auth module
php artisan synapse:auth:install

# Discover modules
php artisan synapse:discover

# Clear caches
php artisan config:clear
php artisan route:clear
php artisan view:clear

# Run migrations
php artisan migrate

# Publish config
php artisan vendor:publish --tag=synmod-auth-config

# Publish views
php artisan vendor:publish --tag=synmod-auth-views
```

## Testing

```bash
# Run all tests
./vendor/bin/pest

# Run specific suite
./vendor/bin/pest tests/Feature
./vendor/bin/pest tests/Browser

# Run with coverage
./vendor/bin/pest --coverage

# Run specific test
./vendor/bin/pest --filter=test_user_can_login
```

## Common Patterns

### Register Permissions in Service Provider

```php
namespace SynApps\Modules\Blog;

use Illuminate\Support\ServiceProvider;
use VmEngine\SynmodAuth\Services\AclService;

class BlogServiceProvider extends ServiceProvider
{
    public function boot(): void
    {
        app(AclService::class)->registerModulePermissions('blog', [
            'posts' => ['create', 'read', 'update', 'delete'],
            'categories' => ['create', 'read', 'update', 'delete'],
        ]);
    }
}
```

### Protect Controller Actions

```php
class PostController extends Controller
{
    public function store(Request $request)
    {
        if (!has_permission('blog', 'posts', 'create')) {
            abort(403, 'Unauthorized');
        }

        // Create post
    }

    public function update(Request $request, $id)
    {
        if (!has_permission('blog', 'posts', 'update')) {
            abort(403, 'Unauthorized');
        }

        // Update post
    }
}
```

### Conditional UI Elements

```blade
<div class="post-actions">
    @canAccess('blog.posts', 'update')
        <a href="/posts/{{ $post->id }}/edit">Edit</a>
    @endCanAccess

    @canAccess('blog.posts', 'delete')
        <button wire:click="delete({{ $post->id }})">Delete</button>
    @endCanAccess
</div>
```

### Admin-Only Routes

```php
Route::middleware(['synapse.auth'])->group(function () {
    Route::get('/admin', function () {
        if (!has_role('admin') && !is_dev()) {
            abort(403);
        }

        return view('admin.dashboard');
    });
});
```

## Troubleshooting

### Permission always returns false

```bash
# Clear cache
php artisan cache:clear

# Check user has roles
php artisan tinker
>>> $user = User::find(1);
>>> $user->roles;
```

### Routes not found

```bash
php artisan route:clear
php artisan synapse:discover
php artisan route:cache
```

### Views not rendering

```bash
php artisan view:clear
php artisan vendor:publish --tag=synmod-auth-views --force
```

## Links

- [Full Documentation](README.md)
- [Installation Guide](INSTALLATION.md)
- [Usage Guide](USAGE.md)
- [API Reference](API.md)
- [Architecture](ARCHITECTURE.md)
