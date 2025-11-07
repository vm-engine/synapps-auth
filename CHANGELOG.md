# Changelog

All notable changes to the Synapse Authentication Module will be documented in this file.

The format is based on [Keep a Changelog](https://keepachangelog.com/en/1.0.0/),
and this project adheres to [Semantic Versioning](https://semver.org/spec/v2.0.0.html).

## [Unreleased]

### Added
- **Comprehensive User CRUD System**: Full user management with advanced features
  - User list with advanced filtering (name, email, role, status, email verified, blocked, 2FA)
  - Real-time search and sorting capabilities
  - Create, edit, and delete users with role assignment
  - User status management (Active, Inactive, Banned)
  - Ban/unban functionality with reason tracking
  - Status toggle (active/inactive) for quick updates
  - Role-based authorization (users can only modify users at same or lower role level)
  - Activity logging for all user management actions
  - Complete translations and responsive UI
- **Blocked Logins Management** (Dev-only feature)
  - View all blocked users with filter and search capabilities
  - Display blocked users with reason and duration
  - Unblock users directly from the list
  - Comprehensive user information display
  - Activity logging for unblock actions
- **Activity Log Viewer**: Comprehensive activity monitoring system
  - View all user activities with advanced filtering
  - Filter by user, action type, module, and date range
  - Search functionality across descriptions
  - Pagination and sorting support
  - User-friendly activity descriptions
- **Role Hierarchy Filtering**: Users can now only see and manage roles at or below their highest role level
  - Added `highestRole()` method to User model to get user's highest role (ordered by level)
  - Added `getRoleList()` method to RoleService for hierarchical role filtering
  - Updated RoleList component to use filtered role list based on user permissions
  - Prevents privilege escalation by restricting role visibility and assignment
- **Package Seeder Configuration**: Added `database/seeders/seeders.php` for module seeder registration

### Changed
- Improved navigation menu structure in module.json
- Enhanced user model with status helper methods (isActive, isInactive, isBanned)
- Updated UserService with comprehensive CRUD operations

### Planned Features
- OAuth2 integration (Google, GitHub, etc.)
- WebAuthn/Passkey support
- SMS-based 2FA
- LDAP/Active Directory integration
- API token management
- Session management dashboard
- Advanced audit logging with exports
- Permission templates

## [1.0.0] - 2024-10-25

### Added

#### Core Authentication
- Complete user authentication system
- Login with email and password
- User registration with validation
- Remember me functionality
- Email verification with resend capability
- Password reset via email
- Logout functionality
- Session management

#### Two-Factor Authentication
- OTP-based 2FA system
- Email delivery for OTP codes
- Configurable OTP expiry
- Mandatory OTP for dev role users
- Enable/disable 2FA per user
- Recovery codes (planned for 1.1.0)

#### Security Features
- Login attempt tracking
- Automatic account blocking after max failed attempts
- Configurable block duration
- IP address and user agent logging
- Password hashing with bcrypt
- CSRF protection
- Session security

#### Access Control List (ACL)
- Modular permission system
- Module-feature-action based permissions
- Sub-feature support for granular control
- CRUD permissions (Create, Read, Update, Delete)
- Wildcard permission support
- Permission caching for performance

#### Role-Based Access Control (RBAC)
- Hierarchical role system with levels
- Role inheritance from higher-level roles
- Special "dev" role with superuser access
- Many-to-many user-role relationships
- Role-permission associations via ACL rules
- Role management UI

#### User Management
- Full CRUD operations for users
- User listing with pagination and filters
- User creation with role assignment
- User editing and updates
- User deletion with soft deletes
- Bulk user operations
- User search functionality

#### Activity Logging
- Comprehensive user activity tracking
- Login/logout event logging
- Permission check logging
- Failed login attempt logging
- Custom activity logging API
- Activity log viewing for admins
- IP address and user agent tracking

#### Administrative Features
- Blocked logins list and management
- Unblock users functionality
- Failed login attempt reset
- Authentication configuration interface
- Security settings management
- Activity log viewing and filtering

#### Developer Tools
- Helper functions (auth_user, has_permission, has_role, is_dev)
- Blade directives (@canAccess, @hasRole, @isDev)
- Facades (Auth, Permission)
- Artisan installation command
- Module permission registration API
- View fallback system

#### Livewire Components
- Login component with validation
- Registration component
- Forgot password component
- Reset password component
- Email verification component
- 2FA challenge component
- User management components (list, create, edit)
- Role management components (list, create, edit)
- Admin components (blocked logins, config, activity log)

#### Testing
- Feature tests for authentication flows
- Browser tests for UI interactions
- Unit tests for services and models
- Test factories for all models
- Test helpers and utilities

#### Documentation
- Comprehensive README
- Installation guide
- Usage guide with examples
- API reference
- Architecture documentation
- Testing guide
- Contributing guide
- Changelog

### Package Infrastructure
- Composer package setup
- Laravel auto-discovery
- Synapse module integration
- PSR-4 autoloading
- Service provider registration
- Middleware registration
- Route registration
- View publishing
- Config publishing
- Migration publishing

## [0.9.0] - 2024-10-20 (Beta)

### Added
- Initial beta release
- Core authentication features
- Basic ACL system
- Role management
- User management
- Login blocking

### Known Issues
- 2FA not fully tested
- Activity logging needs optimization
- Some edge cases in permission inheritance

## [0.5.0] - 2024-10-10 (Alpha)

### Added
- Proof of concept
- Basic login/logout
- Simple role system
- Permission checking

---

## Version History

- **1.0.0** - First stable release with full feature set
- **0.9.0** - Beta release for testing
- **0.5.0** - Alpha proof of concept

## Upgrade Guide

### From 0.9.0 to 1.0.0

1. Update composer dependency:
   ```bash
   composer update vm-engine/synapps-auth
   ```

2. Run new migrations:
   ```bash
   php artisan migrate
   ```

3. Clear caches:
   ```bash
   php artisan config:clear
   php artisan route:clear
   php artisan view:clear
   ```

4. Review breaking changes:
   - `AuthService::login()` now returns array instead of boolean
   - `AclService::check()` signature changed to include module parameter
   - View paths updated - republish if customized

5. Update custom code:
   - Replace deprecated helper functions
   - Update permission check calls
   - Review middleware usage

### From 0.5.0 to 0.9.0

1. Complete reinstallation recommended due to major structural changes
2. Export existing user data
3. Uninstall old version
4. Install new version
5. Import user data

## Support

For upgrade assistance or questions:
- [Documentation](docs/)
- [Issue Tracker](https://github.com/vm-engine/synapps-auth/issues)
- [Discussions](https://github.com/vm-engine/synapps-auth/discussions)

[Unreleased]: https://github.com/vm-engine/synapps-auth/compare/v1.0.0...HEAD
[1.0.0]: https://github.com/vm-engine/synapps-auth/compare/v0.9.0...v1.0.0
[0.9.0]: https://github.com/vm-engine/synapps-auth/compare/v0.5.0...v0.9.0
[0.5.0]: https://github.com/vm-engine/synapps-auth/releases/tag/v0.5.0
