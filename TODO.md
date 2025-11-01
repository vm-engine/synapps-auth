# User CRUD Implementation TODO

This document outlines all tasks needed to implement a comprehensive User CRUD system with advanced filtering, role-based access control, and status management.

## 📋 Overview

**Reference:** Use `synapps/modules/example` as UI/UX reference
**Location:** Backend routes (`routes/web.backend.php`)
**Route Names:** `backend.users.*`
**Component Type:** Livewire components

---

## 1. Database Schema

### 1.1 Create Migration for User Status
- [ ] Create migration: `add_status_to_users_table`
- [ ] Add `status` column (tinyint, default: 1)
  - `0` = Inactive
  - `1` = Active
  - `2` = Banned
- [ ] Add index on `status` column for query performance
- [ ] Consider additional fields:
  - [ ] `status_changed_at` (timestamp, nullable) - Track when status was last changed
  - [ ] `status_changed_by` (foreignId, nullable) - Track who changed the status
  - [ ] `status_reason` (text, nullable) - Reason for ban/deactivation
- [ ] Run migration and test rollback

### 1.2 Update User Model
- [ ] Add `status` to `$fillable` array
- [ ] Create status constants:
  ```php
  const STATUS_INACTIVE = 0;
  const STATUS_ACTIVE = 1;
  const STATUS_BANNED = 2;
  ```
- [ ] Add `casts()` method for status (if using enum or specific casting)
- [ ] Add helper methods:
  - [ ] `isActive(): bool`
  - [ ] `isInactive(): bool`
  - [ ] `isBanned(): bool`
  - [ ] `activate(): void`
  - [ ] `deactivate(): void`
  - [ ] `ban(?string $reason = null): void`
- [ ] Add relationship for status changer:
  - [ ] `statusChangedBy()` relationship
- [ ] Add scope methods:
  - [ ] `scopeActive($query)`
  - [ ] `scopeInactive($query)`
  - [ ] `scopeBanned($query)`
  - [ ] `scopeByStatus($query, $status)`

---

## 2. Backend Routes

### 2.1 Define Routes in `routes/web.backend.php`
- [ ] `GET /users` - List users (`backend.users.index`)
- [ ] `GET /users/create` - Create form (`backend.users.create`)
- [ ] `POST /users` - Store new user (`backend.users.store`)
- [ ] `GET /users/{id}/edit` - Edit form (`backend.users.edit`)
- [ ] `PUT /users/{id}` - Update user (`backend.users.update`)
- [ ] `DELETE /users/{id}` - Delete user (`backend.users.destroy`)
- [ ] Add permission middleware to routes:
  ```php
  Route::middleware(['permission:auth.users,read'])->group(function () {
      // routes
  });
  ```

---

## 3. Livewire Components

### 3.1 UserList Component (`src/Livewire/Backend/UserList.php`)

#### 3.1.1 Component Properties
- [ ] `$search` - Search by name/email
- [ ] `$filterRole` - Filter by role(s) (array for multiple)
- [ ] `$filterStatus` - Filter by status (0, 1, 2, or null for all)
- [ ] `$filterEmailVerified` - Filter by email verification (true/false/null)
- [ ] `$filterBlocked` - Filter by blocked status (true/false/null)
- [ ] `$filter2FA` - Filter by 2FA enabled (true/false/null)
- [ ] `$sortField` - Sort column (default: 'created_at')
- [ ] `$sortDirection` - Sort direction (default: 'desc')
- [ ] `$perPage` - Items per page (default: 15)

#### 3.1.2 Component Methods
- [ ] `mount()` - Initialize component, check permissions
- [ ] `getUsersProperty()` - Computed property for filtered/sorted users
  - [ ] Apply search filter (name, email)
  - [ ] Apply role filter
  - [ ] Apply status filter
  - [ ] Apply email verified filter
  - [ ] Apply blocked filter
  - [ ] Apply 2FA filter
  - [ ] **CRITICAL:** For non-dev users, only show users with same or lower role level
  - [ ] Apply sorting
  - [ ] Apply pagination
- [ ] `toggleStatus($userId)` - Toggle between active (1) and inactive (0)
  - [ ] Validate user can modify target user (role level check)
  - [ ] Prevent deactivating dev users
  - [ ] Log activity
  - [ ] Dispatch success/error notification
- [ ] `banUser($userId)` - Set status to banned (2)
  - [ ] Validate user can modify target user (role level check)
  - [ ] Prevent banning dev users
  - [ ] Show confirmation dialog before banning
  - [ ] Log activity
  - [ ] Dispatch success/error notification
- [ ] `deleteUser($userId)` - Delete user
  - [ ] Validate user can delete target user
  - [ ] Prevent deleting dev users
  - [ ] Prevent self-deletion
  - [ ] Show confirmation dialog
  - [ ] Soft delete or hard delete (decide based on requirements)
  - [ ] Log activity
- [ ] `sortBy($field)` - Change sort field and toggle direction
- [ ] `clearFilters()` - Reset all filters to default

#### 3.1.3 Authorization Logic
- [ ] Create helper method `canModifyUser(User $targetUser): bool`
  - [ ] Dev users can modify anyone
  - [ ] Users can only modify users with roles at same or lower level
  - [ ] Users cannot modify themselves (for critical actions)
- [ ] Apply authorization checks in all action methods

### 3.2 UserForm Component (`src/Livewire/Backend/UserForm.php`)

#### 3.2.1 Component Properties
- [ ] `$userId` - For edit mode (nullable)
- [ ] `$name` - User's full name
- [ ] `$email` - User's email
- [ ] `$password` - Password (required for create, optional for edit)
- [ ] `$password_confirmation` - Password confirmation
- [ ] `$roles` - Selected role IDs (array)
- [ ] `$status` - User status (0, 1, or 2)
- [ ] `$two_factor_enabled` - Enable/disable 2FA
- [ ] `$email_verified_at` - Email verification timestamp

#### 3.2.2 Component Methods
- [ ] `mount(?int $userId = null)` - Initialize form
  - [ ] If edit mode, load user data
  - [ ] Check if user can edit target user
- [ ] `getRolesProperty()` - Computed property for available roles
  - [ ] For dev users: all roles
  - [ ] For other users: only roles at same or lower level
- [ ] `save()` - Create or update user
  - [ ] Validate input
  - [ ] Check authorization
  - [ ] Hash password if provided
  - [ ] Sync roles
  - [ ] Log activity
  - [ ] Redirect with success message
- [ ] `rules()` - Validation rules
  - [ ] Name: required, string, max:255
  - [ ] Email: required, email, unique (except current user)
  - [ ] Password: required on create, optional on edit, Laravel Password rules
  - [ ] Roles: required, array, exists in roles table
  - [ ] Status: required, in:0,1,2

#### 3.2.3 Validation
- [ ] Use Laravel's `Password::min(8)->mixedCase()->numbers()->symbols()`
- [ ] Custom validation for role level (user can't assign roles higher than their own)
- [ ] Prevent removing dev role from dev users
- [ ] Email uniqueness validation (except current user on edit)

---

## 4. Views

### 4.1 User List View (`resources/views/livewire/backend/user-list.blade.php`)

#### 4.1.1 Layout Structure
- [ ] Page header with title and "Create User" button
- [ ] Filters section (collapsible or always visible)
  - [ ] Search input (name/email)
  - [ ] Role filter (multi-select dropdown)
  - [ ] Status filter (select: All, Active, Inactive, Banned)
  - [ ] Email verified filter (select: All, Verified, Unverified)
  - [ ] Blocked filter (select: All, Blocked, Not Blocked)
  - [ ] 2FA filter (select: All, Enabled, Disabled)
  - [ ] Clear filters button
- [ ] Results summary (showing X-Y of Z users)
- [ ] Table with columns:
  - [ ] Name (sortable)
  - [ ] Email (sortable)
  - [ ] Roles (styled badges, like role page)
  - [ ] Status (toggle switch for active/inactive)
  - [ ] Email Verified (icon or badge)
  - [ ] 2FA Enabled (icon or badge)
  - [ ] Blocked Until (if applicable)
  - [ ] Created At (sortable)
  - [ ] Actions (edit, ban, delete buttons)
- [ ] Pagination

#### 4.1.2 Status Toggle Component
- [ ] Use toggle switch component from example module
- [ ] Show visual feedback on toggle
- [ ] Disabled state for banned users (can't toggle)
- [ ] Disabled state for dev users (can't deactivate)
- [ ] Wire loading state

#### 4.1.3 Actions Column
- [ ] Edit button (icon: fa-pen-to-square)
- [ ] Ban button (icon: fa-ban, only if not already banned)
  - [ ] Show only for active/inactive users
  - [ ] Confirm dialog: "Are you sure you want to ban this user?"
- [ ] Delete button (icon: fa-trash)
  - [ ] Confirm dialog: "Are you sure you want to delete this user?"
  - [ ] Hidden for dev users
  - [ ] Hidden for self

#### 4.1.4 Role Badges Styling
- [ ] Reference role page for badge styling
- [ ] Show role names in colored badges
- [ ] Truncate if too many roles (show "+X more")
- [ ] Tooltip on hover showing all roles

### 4.2 User Form View (`resources/views/livewire/backend/user-form.blade.php`)

#### 4.2.1 Form Fields
- [ ] Name input (required)
- [ ] Email input (required)
- [ ] Password input (required on create, optional on edit)
  - [ ] Show password requirements tooltip (reuse from register)
- [ ] Password confirmation input
- [ ] Role selection (Select2 multi-select)
  - [ ] Use synapse-multiselect component
  - [ ] Show only roles user is allowed to assign
  - [ ] Required validation
- [ ] Status selection (radio buttons or select)
  - [ ] Active
  - [ ] Inactive
  - [ ] Banned (with reason textarea if selected)
- [ ] 2FA toggle (checkbox)
- [ ] Email verification controls (for admins)
  - [ ] Mark as verified checkbox
  - [ ] Resend verification email button (if not verified)

#### 4.2.2 Form Layout
- [ ] Use card layout from example module
- [ ] Group related fields
- [ ] Show field errors inline
- [ ] Save and Cancel buttons
- [ ] Loading states on save

---

## 5. Services Layer

### 5.1 Create UserService (`src/Services/UserService.php`)

#### 5.1.1 Methods to Implement
- [ ] `create(array $data): User` - Create new user
  - [ ] Hash password
  - [ ] Create user record
  - [ ] Sync roles
  - [ ] Log activity
  - [ ] Send verification email if needed
- [ ] `update(User $user, array $data): User` - Update user
  - [ ] Update user fields
  - [ ] Hash password if provided
  - [ ] Sync roles
  - [ ] Log activity
- [ ] `toggleStatus(User $user, User $actor): bool` - Toggle active/inactive
  - [ ] Check authorization
  - [ ] Toggle between 0 and 1
  - [ ] Log activity
  - [ ] Return success/failure
- [ ] `ban(User $user, User $actor, ?string $reason = null): bool` - Ban user
  - [ ] Check authorization
  - [ ] Set status to 2
  - [ ] Save ban reason
  - [ ] Record who banned and when
  - [ ] Log activity
  - [ ] Logout user if currently logged in
- [ ] `delete(User $user, User $actor): bool` - Delete user
  - [ ] Check authorization
  - [ ] Soft delete or hard delete
  - [ ] Log activity
- [ ] `canModifyUser(User $actor, User $target): bool` - Check if actor can modify target
  - [ ] Dev users can modify anyone
  - [ ] Compare role levels
  - [ ] Return boolean
- [ ] `getAvailableRolesForUser(User $user): Collection` - Get roles user can assign
  - [ ] For dev: all roles
  - [ ] For others: same level or lower

---

## 6. Permissions & ACL

### 6.1 Update module.json ACL Definition
- [ ] Ensure `auth.users` feature is defined with CRUD permissions:
  ```json
  "acl": {
      "users": {
          "label": "__synauth::acl.users",
          "create": 1,
          "read": 1,
          "update": 1,
          "delete": 1
      }
  }
  ```

### 6.2 Permission Checks
- [ ] Add permission middleware to routes
- [ ] Check permissions in Livewire components:
  - [ ] `mount()` method - redirect if no access
  - [ ] Action methods - verify before executing
- [ ] Add permission checks in service methods
- [ ] Create policy class if needed (`UserPolicy.php`)

---

## 7. Activity Logging

### 7.1 Log Important Actions
- [ ] User created
- [ ] User updated
- [ ] Status toggled (active/inactive)
- [ ] User banned (with reason)
- [ ] User deleted
- [ ] Role assignments changed

### 7.2 Activity Log Metadata
- [ ] Store target user ID
- [ ] Store action type
- [ ] Store before/after values (for updates)
- [ ] Store ban reason (if applicable)
- [ ] Store actor user ID

---

## 8. Translations

### 8.1 Add Translation Keys to `lang/en/auth.php`

#### 8.1.1 User List Translations
- [ ] Page title, create button
- [ ] Filter labels
- [ ] Column headers
- [ ] Status labels (Active, Inactive, Banned)
- [ ] Action button labels
- [ ] Empty state message
- [ ] Confirmation dialogs

#### 8.1.2 User Form Translations
- [ ] Form title (create/edit)
- [ ] Field labels
- [ ] Field placeholders
- [ ] Validation messages
- [ ] Success/error messages
- [ ] Button labels

#### 8.1.3 Status Messages
- [ ] "User activated successfully"
- [ ] "User deactivated successfully"
- [ ] "User banned successfully"
- [ ] "User deleted successfully"
- [ ] Error messages for failed actions

---

## 9. Frontend Components

### 9.1 Reusable Components to Check/Create
- [ ] Status badge component (for displaying active/inactive/banned)
- [ ] Role badge component (colored badges for roles)
- [ ] Confirmation dialog component (for ban/delete actions)
- [ ] Multi-select component (for role selection in form)
- [ ] Toggle switch component (for status toggle)

---

## 10. Testing

### 10.1 Feature Tests (`tests/Feature/Backend/UserCrudTest.php`)
- [ ] Test user list displays correctly
- [ ] Test search functionality
- [ ] Test role filter
- [ ] Test status filter
- [ ] Test email verified filter
- [ ] Test blocked filter
- [ ] Test 2FA filter
- [ ] Test combined filters
- [ ] Test sorting
- [ ] Test pagination
- [ ] Test role level visibility (non-dev users only see same/lower level)
- [ ] Test create user
- [ ] Test update user
- [ ] Test toggle status
- [ ] Test ban user
- [ ] Test delete user
- [ ] Test authorization (cannot modify higher-level users)
- [ ] Test dev user protections (cannot ban/delete dev)
- [ ] Test self-modification restrictions

### 10.2 Browser Tests (`tests/Browser/UserCrudTest.php`)
- [ ] Test full CRUD flow end-to-end
- [ ] Test status toggle interaction
- [ ] Test ban confirmation dialog
- [ ] Test delete confirmation dialog
- [ ] Test form validation errors display
- [ ] Test role selection with Select2
- [ ] Test filter interactions

### 10.3 Unit Tests (`tests/Unit/Services/UserServiceTest.php`)
- [ ] Test `canModifyUser()` logic
- [ ] Test `getAvailableRolesForUser()` logic
- [ ] Test status toggle logic
- [ ] Test ban logic
- [ ] Test role level comparisons

---

## 11. Navigation & Menu

### 11.1 Add to Backend Navigation
- [ ] Update module.json `nav.backend` section:
  ```json
  "backend": {
      "name": "__synauth::menu.be.auth",
      "position": 1,
      "icon": "fa-solid fa-shield-halved",
      "sub": {
          "users": {
              "id": "users",
              "name": "__synauth::menu.be.users",
              "route": "backend.users.index",
              "icon": "fa-solid fa-users"
          }
      }
  }
  ```
- [ ] Add translation keys for menu items

---

## 12. Authorization & Security

### 12.1 Security Considerations
- [ ] Prevent privilege escalation (users assigning roles higher than their own)
- [ ] Prevent dev role removal from dev users
- [ ] Prevent self-deletion
- [ ] Rate limit sensitive actions (ban, delete)
- [ ] Log all administrative actions
- [ ] Validate role assignments (user can only assign roles they're allowed to)
- [ ] Session invalidation on ban
- [ ] Prevent banned users from logging in (add check in AuthService)

### 12.2 Add Banned User Check to Login
- [ ] Update `AuthService::login()` to check user status
- [ ] Return error if user is banned
- [ ] Show appropriate message: "Your account has been banned. Contact support."

---

## 13. UI/UX Polish

### 13.1 Loading States
- [ ] Add wire:loading to all action buttons
- [ ] Add skeleton loaders for table while loading
- [ ] Add loading overlay on form submit

### 13.2 Responsive Design
- [ ] Test on mobile devices
- [ ] Make table scrollable on small screens
- [ ] Stack filters on mobile
- [ ] Adjust action buttons for mobile

### 13.3 Accessibility
- [ ] Add proper ARIA labels
- [ ] Ensure keyboard navigation works
- [ ] Add focus states
- [ ] Screen reader friendly

### 13.4 Notifications
- [ ] Success notifications for all actions
- [ ] Error notifications for failed actions
- [ ] Use Livewire flash messages or toast notifications

---

## 14. Documentation

### 14.1 Update Package Documentation
- [ ] Add User CRUD section to `docs/USAGE.md`
- [ ] Document status flags (0, 1, 2)
- [ ] Document role-based visibility
- [ ] Document filter options
- [ ] Add code examples

### 14.2 Update CLAUDE.md
- [ ] Add User CRUD implementation details
- [ ] Document status management system
- [ ] Document role-level authorization

---

## 15. Final Checklist

- [ ] Run `./vendor/bin/pint` to fix code style
- [ ] Run all tests and ensure they pass
- [ ] Test manually in browser
- [ ] Test as different role levels (dev, admin, user)
- [ ] Test all filters work correctly
- [ ] Test ban/delete confirmations work
- [ ] Test status toggle works
- [ ] Test role badges display correctly
- [ ] Verify translations are all used
- [ ] Check for N+1 query issues
- [ ] Review and optimize database queries
- [ ] Clear all caches (`php artisan cache:clear`, `php artisan view:clear`)
- [ ] Get user review/approval before committing

---

## Implementation Order (Recommended)

1. **Database** (Section 1) - Migration and model updates
2. **Routes** (Section 2) - Define all routes
3. **Services** (Section 5) - Business logic layer
4. **Permissions** (Section 6) - ACL definitions
5. **User List Component** (Section 3.1) - List functionality first
6. **User List View** (Section 4.1) - UI for list
7. **User Form Component** (Section 3.2) - Form functionality
8. **User Form View** (Section 4.2) - UI for form
9. **Translations** (Section 8) - All text content
10. **Security** (Section 12) - Add banned user check to login
11. **Navigation** (Section 11) - Add to menu
12. **Testing** (Section 10) - Comprehensive test coverage
13. **Polish** (Section 13) - UI/UX improvements
14. **Documentation** (Section 14) - Update docs

---

## Notes

- **Reference the example module** for UI patterns, styling, and component structure
- **Check existing role page** for badge styling inspiration
- **Test thoroughly** with different user roles to ensure authorization works correctly
- **Dev users are protected** - cannot be banned, deleted, or deactivated
- **Role level hierarchy is critical** - enforce it consistently across all operations
- **Activity logging is important** - track all administrative actions
