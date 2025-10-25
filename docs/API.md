# API Reference

Complete API reference for the Synapse Authentication Module.

## Table of Contents

- [Models](#models)
- [Services](#services)
- [Facades](#facades)
- [Middleware](#middleware)
- [Helper Functions](#helper-functions)
- [Blade Directives](#blade-directives)
- [Events](#events)
- [Notifications](#notifications)

## Models

### User Model

`VmEngine\SynmodAuth\Models\User`

Extends Laravel's Authenticatable model with additional authentication features.

#### Properties

```php
protected $fillable = [
    'name',
    'email',
    'password',
    'two_factor_secret',
    'two_factor_recovery_codes',
    'failed_login_attempts',
    'blocked_until',
];

protected $hidden = [
    'password',
    'remember_token',
    'two_factor_secret',
    'two_factor_recovery_codes',
];

protected $casts = [
    'email_verified_at' => 'datetime',
    'blocked_until' => 'datetime',
    'two_factor_recovery_codes' => 'array',
];
```

#### Relationships

```php
// Get user's roles
public function roles(): BelongsToMany

// Get user's activities
public function activities(): HasMany

// Get user's login attempts
public function loginAttempts(): HasMany
```

#### Methods

**hasRole(string $roleSlug): bool**

Check if user has a specific role.

```php
if ($user->hasRole('admin')) {
    // User is admin
}
```

**hasAnyRole(array $roles): bool**

Check if user has any of the specified roles.

```php
if ($user->hasAnyRole(['admin', 'moderator'])) {
    // User is admin OR moderator
}
```

**hasAllRoles(array $roles): bool**

Check if user has all specified roles.

```php
if ($user->hasAllRoles(['user', 'verified'])) {
    // User has both roles
}
```

**can(string $module, string $feature, string $action): bool**

Check if user has permission.

```php
if ($user->can('blog', 'posts', 'create')) {
    // User can create posts
}
```

**getRoles(): Collection**

Get all user roles.

```php
$roles = $user->getRoles();
```

**getPermissions(): Collection**

Get all user permissions through roles.

```php
$permissions = $user->getPermissions();
```

**isBlocked(): bool**

Check if user is currently blocked.

```php
if ($user->isBlocked()) {
    // User is blocked
}
```

**block(int $minutes): void**

Block user for specified minutes.

```php
$user->block(30); // Block for 30 minutes
```

**unblock(): void**

Unblock user.

```php
$user->unblock();
```

**incrementFailedAttempts(): void**

Increment failed login attempts counter.

```php
$user->incrementFailedAttempts();
```

**resetFailedAttempts(): void**

Reset failed login attempts counter.

```php
$user->resetFailedAttempts();
```

**enableTwoFactor(): void**

Enable two-factor authentication.

```php
$user->enableTwoFactor();
```

**disableTwoFactor(): void**

Disable two-factor authentication.

```php
$user->disableTwoFactor();
```

**hasTwoFactorEnabled(): bool**

Check if two-factor authentication is enabled.

```php
if ($user->hasTwoFactorEnabled()) {
    // 2FA is enabled
}
```

---

### Role Model

`VmEngine\SynmodAuth\Models\Role`

Represents user roles with hierarchical levels.

#### Properties

```php
protected $fillable = [
    'name',
    'slug',
    'level',
    'based_on_role_id',
    'description',
];

protected $casts = [
    'level' => 'integer',
];
```

#### Relationships

```php
// Get users with this role
public function users(): BelongsToMany

// Get role's ACL rules
public function aclRules(): HasMany

// Get role's permissions through ACL rules
public function permissions(): HasManyThrough

// Get parent role (if inheriting)
public function basedOnRole(): BelongsTo

// Get child roles
public function childRoles(): HasMany
```

#### Methods

**isHigherThan(Role $role): bool**

Check if this role is higher level than another.

```php
if ($adminRole->isHigherThan($userRole)) {
    // Admin role has higher level (lower number)
}
```

**isDev(): bool**

Check if this is the dev role.

```php
if ($role->isDev()) {
    // This is the dev role
}
```

**hasPermission(string $module, string $feature, string $action): bool**

Check if role has specific permission.

```php
if ($role->hasPermission('blog', 'posts', 'create')) {
    // Role has create permission for posts
}
```

**getAllPermissions(): Collection**

Get all permissions including inherited ones.

```php
$permissions = $role->getAllPermissions();
```

---

### Permission Model

`VmEngine\SynmodAuth\Models\Permission`

Represents module-feature-action permissions.

#### Properties

```php
protected $fillable = [
    'module_slug',
    'feature_slug',
    'sub_feature_slug',
    'can_create',
    'can_read',
    'can_update',
    'can_delete',
];

protected $casts = [
    'can_create' => 'boolean',
    'can_read' => 'boolean',
    'can_update' => 'boolean',
    'can_delete' => 'boolean',
];
```

#### Relationships

```php
// Get ACL rules for this permission
public function aclRules(): HasMany

// Get roles that have this permission
public function roles(): HasManyThrough
```

#### Methods

**getFullSlug(): string**

Get full permission slug.

```php
$slug = $permission->getFullSlug();
// Returns: "blog.posts" or "blog.posts.categories"
```

**allows(string $action): bool**

Check if permission allows specific action.

```php
if ($permission->allows('create')) {
    // Permission allows create action
}
```

**scopeForModule($query, string $module)**

Scope query to specific module.

```php
Permission::forModule('blog')->get();
```

**scopeForFeature($query, string $feature)**

Scope query to specific feature.

```php
Permission::forFeature('posts')->get();
```

---

### AclRule Model

`VmEngine\SynmodAuth\Models\AclRule`

Represents role-permission associations.

#### Properties

```php
protected $fillable = [
    'role_id',
    'permission_id',
];
```

#### Relationships

```php
// Get associated role
public function role(): BelongsTo

// Get associated permission
public function permission(): BelongsTo
```

---

### LoginAttempt Model

`VmEngine\SynmodAuth\Models\LoginAttempt`

Tracks login attempts for security monitoring.

#### Properties

```php
protected $fillable = [
    'email',
    'ip_address',
    'user_agent',
    'success',
    'attempted_at',
];

protected $casts = [
    'success' => 'boolean',
    'attempted_at' => 'datetime',
];
```

#### Methods

**scopeForEmail($query, string $email)**

Scope to specific email.

```php
LoginAttempt::forEmail('user@example.com')->get();
```

**scopeFailed($query)**

Scope to failed attempts.

```php
LoginAttempt::failed()->get();
```

**scopeSuccessful($query)**

Scope to successful attempts.

```php
LoginAttempt::successful()->get();
```

**scopeRecent($query, int $minutes = 30)**

Scope to recent attempts.

```php
LoginAttempt::recent(30)->get();
```

---

### UserActivity Model

`VmEngine\SynmodAuth\Models\UserActivity`

Logs user actions for audit trail.

#### Properties

```php
protected $fillable = [
    'user_id',
    'action',
    'module',
    'feature',
    'description',
    'ip_address',
    'user_agent',
    'metadata',
];

protected $casts = [
    'metadata' => 'array',
];
```

#### Relationships

```php
// Get associated user
public function user(): BelongsTo
```

#### Methods

**scopeForUser($query, User $user)**

Scope to specific user.

```php
UserActivity::forUser($user)->get();
```

**scopeForModule($query, string $module)**

Scope to specific module.

```php
UserActivity::forModule('blog')->get();
```

**scopeForAction($query, string $action)**

Scope to specific action.

```php
UserActivity::forAction('created')->get();
```

---

## Services

### AuthService

`VmEngine\SynmodAuth\Services\AuthService`

Core authentication service.

#### Methods

**login(array $credentials): array**

Authenticate user with credentials.

```php
$result = $authService->login([
    'email' => 'user@example.com',
    'password' => 'password',
    'remember' => true,
]);

// Returns:
[
    'success' => true|false,
    'user' => User|null,
    'message' => 'string',
    'requires_2fa' => bool,
]
```

**logout(): void**

Logout current user.

```php
$authService->logout();
```

**attempt(array $credentials, bool $remember = false): bool**

Attempt authentication.

```php
if ($authService->attempt($credentials, true)) {
    // Login successful
}
```

**user(): ?User**

Get authenticated user.

```php
$user = $authService->user();
```

**check(): bool**

Check if user is authenticated.

```php
if ($authService->check()) {
    // User is authenticated
}
```

**sendPasswordResetLink(string $email): bool**

Send password reset link.

```php
$sent = $authService->sendPasswordResetLink('user@example.com');
```

**resetPassword(array $data): bool**

Reset user password.

```php
$reset = $authService->resetPassword([
    'token' => $token,
    'email' => 'user@example.com',
    'password' => 'new_password',
    'password_confirmation' => 'new_password',
]);
```

---

### AclService

`VmEngine\SynmodAuth\Services\AclService`

Manages permissions and access control.

#### Methods

**check(string $module, string $feature, string $action): bool**

Check if current user has permission.

```php
if ($aclService->check('blog', 'posts', 'create')) {
    // User can create posts
}
```

**checkForUser(User $user, string $module, string $feature, string $action): bool**

Check permission for specific user.

```php
if ($aclService->checkForUser($user, 'blog', 'posts', 'update')) {
    // User can update posts
}
```

**registerModulePermissions(string $module, array $features): void**

Register permissions for a module.

```php
$aclService->registerModulePermissions('blog', [
    'posts' => ['create', 'read', 'update', 'delete'],
    'categories' => ['create', 'read', 'update', 'delete'],
]);
```

**getUserPermissions(User $user): Collection**

Get all permissions for user.

```php
$permissions = $aclService->getUserPermissions($user);
```

**getRolePermissions(Role $role): Collection**

Get all permissions for role.

```php
$permissions = $aclService->getRolePermissions($role);
```

---

### TwoFactorService

`VmEngine\SynmodAuth\Services\TwoFactorService`

Manages two-factor authentication.

#### Methods

**enable(User $user): void**

Enable 2FA for user.

```php
$twoFactorService->enable($user);
```

**disable(User $user): void**

Disable 2FA for user.

```php
$twoFactorService->disable($user);
```

**sendOtp(User $user): void**

Send OTP to user's email.

```php
$twoFactorService->sendOtp($user);
```

**verify(User $user, string $code): bool**

Verify OTP code.

```php
if ($twoFactorService->verify($user, $code)) {
    // OTP is valid
}
```

**generateOtp(User $user): string**

Generate new OTP.

```php
$otp = $twoFactorService->generateOtp($user);
```

---

### RoleService

`VmEngine\SynmodAuth\Services\RoleService`

Manages roles and role assignments.

#### Methods

**create(array $data): Role**

Create new role.

```php
$role = $roleService->create([
    'name' => 'Editor',
    'slug' => 'editor',
    'level' => 10,
    'description' => 'Content editor',
]);
```

**update(Role $role, array $data): Role**

Update role.

```php
$role = $roleService->update($role, [
    'name' => 'Senior Editor',
    'level' => 8,
]);
```

**delete(Role $role): bool**

Delete role.

```php
$roleService->delete($role);
```

**assignToUser(User $user, Role $role): void**

Assign role to user.

```php
$roleService->assignToUser($user, $role);
```

**removeFromUser(User $user, Role $role): void**

Remove role from user.

```php
$roleService->removeFromUser($user, $role);
```

---

### ActivityLogService

`VmEngine\SynmodAuth\Services\ActivityLogService`

Logs user activities.

#### Methods

**log(User $user, string $action, string $module, string $feature, string $description, array $metadata = []): UserActivity**

Log user activity.

```php
$activity = $activityLogService->log(
    user: $user,
    action: 'created',
    module: 'blog',
    feature: 'posts',
    description: 'Created post: ' . $post->title,
    metadata: ['post_id' => $post->id]
);
```

**getForUser(User $user, int $limit = 50): Collection**

Get activities for user.

```php
$activities = $activityLogService->getForUser($user, 100);
```

**getForModule(string $module, int $limit = 50): Collection**

Get activities for module.

```php
$activities = $activityLogService->getForModule('blog', 100);
```

---

## Facades

### Auth Facade

`VmEngine\SynmodAuth\Facades\Auth`

```php
use VmEngine\SynmodAuth\Facades\Auth;

// Get current user
$user = Auth::user();

// Check authentication
if (Auth::check()) {
    // User is authenticated
}

// Login user
Auth::login($user);

// Logout
Auth::logout();

// Attempt login
if (Auth::attempt($credentials)) {
    // Success
}
```

### Permission Facade

`VmEngine\SynmodAuth\Facades\Permission`

```php
use VmEngine\SynmodAuth\Facades\Permission;

// Check permission
if (Permission::check('blog', 'posts', 'create')) {
    // Has permission
}

// Check for specific user
if (Permission::checkForUser($user, 'blog', 'posts', 'update')) {
    // User has permission
}

// Register permissions
Permission::registerModulePermissions('blog', [
    'posts' => ['create', 'read', 'update', 'delete'],
]);
```

---

## Middleware

### SynapseAuth

`VmEngine\SynmodAuth\Middleware\SynapseAuth`

Ensures user is authenticated.

```php
Route::middleware(['synapse.auth'])->group(function () {
    // Protected routes
});
```

### CheckPermission

`VmEngine\SynmodAuth\Middleware\CheckPermission`

Checks user has specific permission.

```php
// Single permission
Route::middleware(['check.permission:blog.posts,create'])
    ->post('/posts', [PostController::class, 'store']);

// Multiple permissions (OR)
Route::middleware(['check.permission:blog.posts,update|blog.posts,delete'])
    ->get('/posts/{id}/edit', [PostController::class, 'edit']);
```

### CheckBlocked

`VmEngine\SynmodAuth\Middleware\CheckBlocked`

Prevents blocked users from accessing routes.

```php
Route::middleware(['synapse.auth', 'check.blocked'])
    ->group(function () {
        // Routes that blocked users can't access
    });
```

---

## Helper Functions

### auth_user()

Get authenticated user.

```php
$user = auth_user();
```

### has_permission(string $module, string $feature, string $action): bool

Check if user has permission.

```php
if (has_permission('blog', 'posts', 'create')) {
    // Can create posts
}
```

### has_role(string $role): bool

Check if user has role.

```php
if (has_role('admin')) {
    // Is admin
}
```

### is_dev(): bool

Check if user has dev role.

```php
if (is_dev()) {
    // Is superuser
}
```

---

## Blade Directives

### @canAccess

Check permission in views.

```blade
@canAccess('blog.posts', 'create')
    <button>Create Post</button>
@endCanAccess
```

### @hasRole

Check role in views.

```blade
@hasRole('admin')
    <a href="/admin">Admin Panel</a>
@endHasRole
```

### @isDev

Check dev role in views.

```blade
@isDev
    <div class="dev-tools">...</div>
@endIsDev
```

---

## Events

### UserLoggedIn

Fired when user successfully logs in.

```php
namespace VmEngine\SynmodAuth\Events;

class UserLoggedIn
{
    public User $user;
    public string $ipAddress;
    public string $userAgent;
}
```

### UserLoggedOut

Fired when user logs out.

```php
class UserLoggedOut
{
    public User $user;
}
```

### UserBlocked

Fired when user is blocked due to failed attempts.

```php
class UserBlocked
{
    public User $user;
    public int $duration; // minutes
}
```

### PermissionDenied

Fired when permission check fails.

```php
class PermissionDenied
{
    public User $user;
    public string $module;
    public string $feature;
    public string $action;
}
```

---

## Notifications

### OtpNotification

Sends OTP code via email.

```php
use VmEngine\SynmodAuth\Notifications\OtpNotification;

$user->notify(new OtpNotification($otpCode));
```

### PasswordResetNotification

Sends password reset link.

```php
use VmEngine\SynmodAuth\Notifications\PasswordResetNotification;

$user->notify(new PasswordResetNotification($token));
```

### UserBlockedNotification

Notifies user of account blocking.

```php
use VmEngine\SynmodAuth\Notifications\UserBlockedNotification;

$user->notify(new UserBlockedNotification($durationMinutes));
```

---

## Next Steps

- [Usage Guide](USAGE.md)
- [Testing Guide](TESTING.md)
- [Examples](EXAMPLES.md)
