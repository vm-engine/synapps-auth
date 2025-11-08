<?php

declare(strict_types=1);

namespace VmEngine\SynAuth\Services;

use Illuminate\Database\Eloquent\Collection;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use VmEngine\SynAuth\Models\Role;
use VmEngine\SynAuth\Models\User;

class UserService
{
    public function __construct(
        private AuthService $authService
    ) {}

    /**
     * Create a new user.
     */
    public function create(array $data): User
    {
        // Hash password
        $data['password'] = Hash::make($data['password']);

        // Create user
        $user = User::create([
            'name' => $data['name'],
            'email' => $data['email'],
            'password' => $data['password'],
            'status' => $data['status'] ?? User::STATUS_ACTIVE,
            'two_factor_enabled' => $data['two_factor_enabled'] ?? false,
        ]);

        // Sync roles
        if (isset($data['roles']) && is_array($data['roles'])) {
            $user->roles()->sync($data['roles']);
        }

        // Mark as verified if requested
        if (isset($data['email_verified']) && $data['email_verified']) {
            $user->email_verified_at = now();
            $user->save();
        }

        // Send verification email if enabled and not already verified
        if (config('synapps.auth.features.email_verification', false) && ! $user->hasVerifiedEmail()) {
            $user->sendEmailVerificationNotification();
        }

        // Log activity
        $this->authService->logActivity(
            Auth::id(),
            'user.created',
            "Created user: {$user->name} ({$user->email}): \n"
                .json_encode([
                    'target_user_id' => $user->id,
                    'target_user_email' => $user->email,
                    'roles' => $data['roles'] ?? [],
                ], JSON_PRETTY_PRINT),
            'auth.users'
        );
        // ActivityLogService::log(
        //     user_id: Auth::id(),
        //     action: 'user.created',
        //     description: "Created user: {$user->name} ({$user->email})",
        //     metadata: [
        //         'target_user_id' => $user->id,
        //         'target_user_email' => $user->email,
        //         'roles' => $data['roles'] ?? [],
        //     ]
        // );

        return $user;
    }

    /**
     * Update an existing user.
     */
    public function update(User $user, array $data): User
    {
        $oldData = [
            'name' => $user->name,
            'email' => $user->email,
            'status' => $user->status,
            'roles' => $user->roles->pluck('id')->toArray(),
        ];

        // Update basic fields
        $user->name = $data['name'] ?? $user->name;
        $user->email = $data['email'] ?? $user->email;
        $user->status = $data['status'] ?? $user->status;
        $user->two_factor_enabled = $data['two_factor_enabled'] ?? $user->two_factor_enabled;

        // Update password if provided
        if (isset($data['password']) && ! empty($data['password'])) {
            $user->password = Hash::make($data['password']);
        }

        // Handle email verification
        if (isset($data['email_verified'])) {
            $user->email_verified_at = $data['email_verified'] ? now() : null;
        }

        $user->save();

        // Sync roles
        if (isset($data['roles']) && is_array($data['roles'])) {
            $user->roles()->sync($data['roles']);
        }

        // Log activity
        $this->authService->logActivity(
            Auth::id(),
            'user.updated',
            "Updated user: {$user->name} ({$user->email}): \n"
                .json_encode([
                    'target_user_id' => $user->id,
                    'old_data' => $oldData,
                    'new_data' => [
                        'name' => $user->name,
                        'email' => $user->email,
                        'status' => $user->status,
                        'roles' => $user->roles->pluck('id')->toArray(),
                    ],
                ], JSON_PRETTY_PRINT),
            'auth.users',
        );
        // ActivityLogService::log(
        //     user_id: Auth::id(),
        //     action: 'user.updated',
        //     description: "Updated user: {$user->name} ({$user->email})",
        //     metadata: [
        //         'target_user_id' => $user->id,
        //         'old_data' => $oldData,
        //         'new_data' => [
        //             'name' => $user->name,
        //             'email' => $user->email,
        //             'status' => $user->status,
        //             'roles' => $user->roles->pluck('id')->toArray(),
        //         ],
        //     ]
        // );

        return $user->fresh(['roles']);
    }

    /**
     * Toggle user status between active and inactive.
     */
    public function toggleStatus(User $user, User $actor): bool
    {
        // Check authorization
        if (! $this->canModifyUser($actor, $user)) {
            return false;
        }

        // Prevent deactivating dev users
        if ($user->isDev()) {
            return false;
        }

        // Prevent toggling if banned
        if ($user->isBanned()) {
            return false;
        }

        $newStatus = $user->isActive() ? User::STATUS_INACTIVE : User::STATUS_ACTIVE;

        $user->update([
            'status' => $newStatus,
            'status_changed_at' => now(),
            'status_changed_by' => $actor->id,
            'status_reason' => null,
        ]);

        // Log activity
        $this->authService->logActivity(
            $actor->id,
            $newStatus === User::STATUS_ACTIVE ? 'user.activated' : 'user.deactivated',
            "Toggled user status: {$user->name} → ".($newStatus === User::STATUS_ACTIVE ? 'Active' : 'Inactive')."\n"
                .json_encode([
                    'target_user_id' => $user->id,
                    'old_status' => $newStatus === User::STATUS_ACTIVE ? User::STATUS_INACTIVE : User::STATUS_ACTIVE,
                    'new_status' => $newStatus,
                ], JSON_PRETTY_PRINT),
            'auth.users',
        );
        // ActivityLogService::log(
        //     user_id: $actor->id,
        //     action: $newStatus === User::STATUS_ACTIVE ? 'user.activated' : 'user.deactivated',
        //     description: "Toggled user status: {$user->name} → ".($newStatus === User::STATUS_ACTIVE ? 'Active' : 'Inactive'),
        //     metadata: [
        //         'target_user_id' => $user->id,
        //         'old_status' => $newStatus === User::STATUS_ACTIVE ? User::STATUS_INACTIVE : User::STATUS_ACTIVE,
        //         'new_status' => $newStatus,
        //     ]
        // );

        return true;
    }

    /**
     * Ban a user.
     */
    public function ban(User $user, User $actor, ?string $reason = null): bool
    {
        // Check authorization
        if (! $this->canModifyUser($actor, $user)) {
            return false;
        }

        // Prevent banning dev users
        if ($user->isDev()) {
            return false;
        }

        $user->update([
            'status' => User::STATUS_BANNED,
            'status_changed_at' => now(),
            'status_changed_by' => $actor->id,
            'status_reason' => $reason,
        ]);

        // Log out the user if currently logged in
        // Note: This would require session management which may vary by implementation
        // For now, just log the ban

        // Log activity
        $this->authService->logActivity(
            $actor->id,
            'user.banned',
            "Banned user: {$user->name}".($reason ? " - Reason: {$reason}" : '')."\n"
                .json_encode([
                    'target_user_id' => $user->id,
                    'reason' => $reason,
                ], JSON_PRETTY_PRINT),
            'auth.users',
        );
        // ActivityLogService::log(
        //     user_id: $actor->id,
        //     action: 'user.banned',
        //     description: "Banned user: {$user->name}".($reason ? " - Reason: {$reason}" : ''),
        //     metadata: [
        //         'target_user_id' => $user->id,
        //         'reason' => $reason,
        //     ]
        // );

        return true;
    }

    /**
     * Unban a user (restore to active status).
     */
    public function unban(User $user, User $actor): bool
    {
        // Check authorization
        if (! $this->canModifyUser($actor, $user)) {
            return false;
        }

        // Check if user is actually banned
        if (! $user->isBanned()) {
            return false;
        }

        $oldReason = $user->status_reason;

        $user->update([
            'status' => User::STATUS_ACTIVE,
            'status_changed_at' => now(),
            'status_changed_by' => $actor->id,
            'status_reason' => null,
        ]);

        // Log activity
        $this->authService->logActivity(
            $actor->id,
            'user.unbanned',
            "Unbanned user: {$user->name}: \n"
                .json_encode([
                    'target_user_id' => $user->id,
                    'previous_ban_reason' => $oldReason,
                ], JSON_PRETTY_PRINT),
            'auth.users',
        );
        // ActivityLogService::log(
        //     user_id: $actor->id,
        //     action: 'user.unbanned',
        //     description: "Unbanned user: {$user->name}",
        //     metadata: [
        //         'target_user_id' => $user->id,
        //         'previous_ban_reason' => $oldReason,
        //     ]
        // );

        return true;
    }

    /**
     * Delete a user.
     */
    public function delete(User $user, User $actor): bool
    {
        // Check authorization
        if (! $this->canModifyUser($actor, $user)) {
            return false;
        }

        // Prevent deleting dev users
        if ($user->isDev()) {
            return false;
        }

        // Prevent self-deletion
        if ($user->id === $actor->id) {
            return false;
        }

        $userName = $user->name;
        $userEmail = $user->email;
        $userId = $user->id;

        // Soft delete (Laravel's default)
        $user->delete();

        // Log activity
        $this->authService->logActivity(
            $actor->id,
            'user.deleted',
            "Deleted user: {$userName} ({$userEmail}): \n"
                .json_encode([
                    'target_user_id' => $userId,
                    'target_user_name' => $userName,
                    'target_user_email' => $userEmail,
                ], JSON_PRETTY_PRINT),
            'auth.users',
        );
        // ActivityLogService::log(
        //     user_id: $actor->id,
        //     action: 'user.deleted',
        //     description: "Deleted user: {$userName} ({$userEmail})",
        //     metadata: [
        //         'target_user_id' => $userId,
        //         'target_user_name' => $userName,
        //         'target_user_email' => $userEmail,
        //     ]
        // );

        return true;
    }

    /**
     * Check if actor can modify target user.
     */
    public function canModifyUser(User $actor, User $target): bool
    {
        // Dev users can modify anyone
        if ($actor->isDev()) {
            return true;
        }

        // Get highest role levels
        $actorHighestRole = $actor->highestRole();
        $targetHighestRole = $target->highestRole();

        if (! $actorHighestRole || ! $targetHighestRole) {
            return false;
        }

        // Can only modify users with same or lower role level (higher number = lower privilege)
        return $actorHighestRole->level <= $targetHighestRole->level;
    }

    /**
     * Get roles that user can assign to others.
     */
    public function getAvailableRolesForUser(User $user): Collection
    {
        // Dev users can assign any role
        if ($user->isDev()) {
            return Role::all();
        }

        $highestRole = $user->highestRole();

        if (! $highestRole) {
            return new Collection();
        }

        // Can only assign roles at same level or lower (higher number = lower privilege)
        return Role::where('level', '>=', $highestRole->level)->get();
    }

    public function usersWithActivities($page = 1, $perPage = 20, $search = null)
    {
        $query = User::query()
            ->select(['id', 'name', 'email'])
            ->when($search, function ($q, $search) {
                $q->where(function ($query) use ($search) {
                    $query->where('name', 'like', "%{$search}%")
                        ->orWhere('email', 'like', "%{$search}%");
                });
            })
            ->whereHas('activities') // Only users who have activity logs
            ->orderBy('name', 'asc');

        $total = $query->count();
        $users = $query->skip(($page - 1) * $perPage)
            ->take($perPage)
            ->get();

        return [
            'users' => $users,
            'total' => $total,
        ];
    }
}
