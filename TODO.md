# SynApps Auth - Implementation TODO

## Priority 1: Role Management (Implement First)

These features need to be implemented first so roles can be integrated into user forms.

- [ ] Create Role Management list page with search/filter
- [ ] Create Role create form with level and hierarchy (based_on selection)
- [ ] Create Role edit form
- [ ] Create Permission assignment UI with CRUD checkboxes per module/feature
- [ ] Implement Role delete with user reassignment check
- [ ] Add tests for Role Management features

## Priority 2: User Management (After Roles)

User management features that will use the role system.

- [ ] Create User Management list page with search/filter/pagination
- [ ] Create User create form with role assignment (multi-select)
- [ ] Create User edit form with role management
- [ ] Create User view/details page
- [ ] Implement User delete with confirmation
- [ ] Add User block/unblock functionality
- [ ] Add tests for User Management features

## Priority 3: Admin Tools

Administrative monitoring and management features.

- [ ] Create Activity Log viewer with filters (date, user, action, module)
- [ ] Create Login Attempts viewer (successful/failed, IP tracking)
- [ ] Create Blocked Accounts management page (view, unblock)

## Priority 4: Documentation

- [ ] Update documentation for new admin features
- [ ] Add screenshots/examples for role and user management

## Completed Features

- ✅ Login with 2FA (OTP via email)
- ✅ Registration with auto role assignment
- ✅ Password reset via email tokens
- ✅ Email verification (optional, configurable)
- ✅ Two-factor authentication management for users
- ✅ Avatar system with UI Avatars API integration
- ✅ OTP resend functionality
- ✅ Account blocking after failed login attempts
- ✅ Activity logging for security events
