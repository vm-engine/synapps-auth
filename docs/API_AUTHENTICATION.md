# API Authentication Documentation

> **Status:** 📋 Planning Complete - Ready for Implementation
>
> **Version:** 1.0.0
>
> **Last Updated:** 2025-01-30

---

## Table of Contents

1. [Overview](#overview)
2. [Architecture](#architecture)
3. [Implementation Checklist](#implementation-checklist)
4. [Database Schema](#database-schema)
5. [API Endpoints](#api-endpoints)
6. [Authentication Flow](#authentication-flow)
7. [Token Management](#token-management)
8. [Security Features](#security-features)
9. [Testing Strategy](#testing-strategy)
10. [Configuration](#configuration)
11. [Usage Examples](#usage-examples)

---

## Overview

This document describes the API authentication system for the synapps-auth package, designed for mobile app authentication.

### Key Features

- ✅ **Token-based authentication** using Laravel Sanctum
- ✅ **Short-lived access tokens** (24 hours) with **long-lived refresh tokens** (30-90 days)
- ✅ **Two-factor authentication** via email OTP
- ✅ **Device tracking** and management
- ✅ **Permission inheritance** from existing role-based ACL
- ✅ **Full compatibility** with web authentication
- ✅ **Comprehensive security** (rate limiting, activity logging, blocking)

### Technology Stack

- **Laravel Sanctum** - Token-based API authentication
- **Existing ACL System** - Role-based permissions (no changes)
- **Email OTP** - Two-factor authentication delivery
- **SHA-256** - Token hashing for security

---

## Architecture

### Component Diagram

```
┌─────────────────────────────────────────────────────────────┐
│                        Mobile App                           │
└────────────────────────┬────────────────────────────────────┘
                         │
                         │ HTTP/JSON API
                         ▼
┌─────────────────────────────────────────────────────────────┐
│                    API Layer (NEW)                          │
├─────────────────────────────────────────────────────────────┤
│  Controllers:  AuthController, DeviceController             │
│  Middleware:   Authenticate, CheckPermission, CheckRole     │
│  Routes:       /api/v1/auth/*, /api/v1/devices/*           │
└────────────────────────┬────────────────────────────────────┘
                         │
                         ▼
┌─────────────────────────────────────────────────────────────┐
│                  Service Layer (NEW + REUSED)               │
├─────────────────────────────────────────────────────────────┤
│  NEW:      ApiAuthService (orchestration)                   │
│  REUSED:   AuthService (validation, logging)                │
│  REUSED:   TwoFactorService (OTP generation)                │
└────────────────────────┬────────────────────────────────────┘
                         │
                         ▼
┌─────────────────────────────────────────────────────────────┐
│                    Model Layer (NEW + REUSED)               │
├─────────────────────────────────────────────────────────────┤
│  NEW:      ApiToken, Api2faSession, ApiDevice               │
│  REUSED:   User (with can() method)                         │
│  REUSED:   Role, RolePermission                             │
│  REUSED:   LoginAttempt, UserActivity                       │
└────────────────────────┬────────────────────────────────────┘
                         │
                         ▼
┌─────────────────────────────────────────────────────────────┐
│                    Database Layer                           │
├─────────────────────────────────────────────────────────────┤
│  NEW:      api_tokens, api_2fa_sessions, api_devices        │
│  REUSED:   users, roles, role_permissions                   │
│  REUSED:   login_attempts, user_activities                  │
└─────────────────────────────────────────────────────────────┘
```

### Design Principles

1. **Reuse existing infrastructure** - No duplication of auth logic
2. **Stateless API** - No sessions, token-based only
3. **Backward compatible** - Web auth unaffected
4. **Security first** - Token hashing, rate limiting, activity logging
5. **Mobile-friendly** - Device tracking, long-lived refresh tokens

---

## Implementation Checklist

### Phase 1: Database Schema ✅ (Estimated: 2 hours)

- [ ] **Migration 1:** `api_tokens` table
  - [ ] Create migration file: `database/migrations/2025_01_01_000011_create_api_tokens_table.php`
  - [ ] Define schema with indexes
  - [ ] Test migration up/down

- [ ] **Migration 2:** `api_2fa_sessions` table
  - [ ] Create migration file: `database/migrations/2025_01_01_000012_create_api_2fa_sessions_table.php`
  - [ ] Define schema with indexes
  - [ ] Test migration up/down

- [ ] **Migration 3:** `api_devices` table
  - [ ] Create migration file: `database/migrations/2025_01_01_000013_create_api_devices_table.php`
  - [ ] Define schema with indexes
  - [ ] Test migration up/down

- [ ] **Run migrations** and verify tables created

---

### Phase 2: Models ✅ (Estimated: 3 hours)

- [ ] **ApiToken Model**
  - [ ] Create `src/Models/ApiToken.php`
  - [ ] Extend `Laravel\Sanctum\PersonalAccessToken`
  - [ ] Add constants: `TYPE_ACCESS`, `TYPE_REFRESH`, `TYPE_TEMPORARY`
  - [ ] Implement `isExpired()`, `isValid()` methods
  - [ ] Add scopes: `ofType()`, `valid()`, `expired()`
  - [ ] Test model methods

- [ ] **Api2faSession Model**
  - [ ] Create `src/Models/Api2faSession.php`
  - [ ] Add `user()` relationship
  - [ ] Implement `isExpired()`, `verifyOtp()` methods
  - [ ] Test OTP verification (timing-safe)

- [ ] **ApiDevice Model**
  - [ ] Create `src/Models/ApiDevice.php`
  - [ ] Add `user()`, `tokens()` relationships
  - [ ] Implement `revokeAllTokens()`, `updateLastActive()` methods
  - [ ] Test device management

- [ ] **Update User Model**
  - [ ] Add `use Laravel\Sanctum\HasApiTokens;` trait
  - [ ] Add `apiTokens()`, `api2faSessions()`, `apiDevices()` relationships
  - [ ] Add `revokeAllApiTokens()`, `revokeApiTokensByDevice()` methods
  - [ ] Test new relationships

---

### Phase 3: Factories ✅ (Estimated: 2 hours)

- [ ] **ApiToken Factory**
  - [ ] Create `database/factories/ApiTokenFactory.php`
  - [ ] Define states: `access`, `refresh`, `temporary`, `expired`
  - [ ] Test factory creation

- [ ] **Api2faSession Factory**
  - [ ] Create `database/factories/Api2faSessionFactory.php`
  - [ ] Define states: `valid`, `expired`
  - [ ] Test factory creation

- [ ] **ApiDevice Factory**
  - [ ] Create `database/factories/ApiDeviceFactory.php`
  - [ ] Define realistic device data
  - [ ] Test factory creation

---

### Phase 4: Core Service ✅ (Estimated: 6 hours)

- [ ] **ApiAuthService**
  - [ ] Create `src/Services/ApiAuthService.php`
  - [ ] Inject dependencies: `AuthService`, `TwoFactorService`
  - [ ] Implement `login()` method
  - [ ] Implement `verify2FA()` method
  - [ ] Implement `refresh()` method
  - [ ] Implement `logout()` method
  - [ ] Implement `revokeAllTokens()` method
  - [ ] Implement protected `initiate2FA()` helper
  - [ ] Implement protected `issueTokens()` helper
  - [ ] Implement protected `getOrCreateDevice()` helper
  - [ ] Test all service methods

---

### Phase 5: API Middleware ✅ (Estimated: 3 hours)

- [ ] **Authenticate Middleware**
  - [ ] Create `src/Http/Middleware/Api/Authenticate.php`
  - [ ] Validate Sanctum token
  - [ ] Check user status (banned/blocked/inactive)
  - [ ] Return JSON responses
  - [ ] Test middleware

- [ ] **CheckPermission Middleware**
  - [ ] Create `src/Http/Middleware/Api/CheckPermission.php`
  - [ ] Parse permission parameter
  - [ ] Support pipe-separated permissions (OR logic)
  - [ ] Use existing `User->can()` method
  - [ ] Return JSON 403 if denied
  - [ ] Test with multiple permissions

- [ ] **CheckRole Middleware**
  - [ ] Create `src/Http/Middleware/Api/CheckRole.php`
  - [ ] Parse role parameter
  - [ ] Support pipe-separated roles (OR logic)
  - [ ] Use existing `User->hasRole()` method
  - [ ] Return JSON 403 if denied
  - [ ] Test with multiple roles

- [ ] **CheckTokenExpiry Middleware**
  - [ ] Create `src/Http/Middleware/Api/CheckTokenExpiry.php`
  - [ ] Check token expiry
  - [ ] Update `last_used_at` timestamp
  - [ ] Return JSON 401 if expired
  - [ ] Test expiry handling

---

### Phase 6: API Controllers ✅ (Estimated: 4 hours)

- [ ] **AuthController**
  - [ ] Create `src/Http/Controllers/Api/AuthController.php`
  - [ ] Implement `login()` endpoint
  - [ ] Implement `verify2FA()` endpoint
  - [ ] Implement `refresh()` endpoint
  - [ ] Implement `logout()` endpoint
  - [ ] Implement `revokeAll()` endpoint
  - [ ] Implement `me()` endpoint
  - [ ] Add validation for all endpoints
  - [ ] Return consistent JSON responses
  - [ ] Test all endpoints

- [ ] **DeviceController**
  - [ ] Create `src/Http/Controllers/Api/DeviceController.php`
  - [ ] Implement `index()` endpoint (list devices)
  - [ ] Implement `revoke()` endpoint (delete device)
  - [ ] Add validation
  - [ ] Test all endpoints

---

### Phase 7: Routes & Configuration ✅ (Estimated: 2 hours)

- [ ] **API Routes**
  - [ ] Update `routes/api.php`
  - [ ] Define `/api/v1/auth/*` routes
  - [ ] Define `/api/v1/devices/*` routes
  - [ ] Apply middleware groups
  - [ ] Apply rate limiting
  - [ ] Test route registration

- [ ] **Rate Limiting**
  - [ ] Define `api-login` rate limiter (5 per minute)
  - [ ] Define `api` rate limiter (60 per minute)
  - [ ] Test rate limits trigger correctly

- [ ] **Configuration**
  - [ ] Update `synapps/config/auth.json` with API settings
  - [ ] Add: `enabled`, `access_token_lifetime`, `refresh_token_lifetime`
  - [ ] Add: `rotate_refresh_tokens`, `revoke_old_tokens_on_login`
  - [ ] Add: `rate_limiting` config
  - [ ] Test config values loaded correctly

- [ ] **Middleware Registration**
  - [ ] Update `src/SynAuthServiceProvider.php`
  - [ ] Register `api.auth` alias
  - [ ] Register `api.permission` alias
  - [ ] Register `api.role` alias
  - [ ] Register `api.token.expiry` alias
  - [ ] Test middleware aliases work

---

### Phase 8: Console Commands ✅ (Estimated: 1 hour)

- [ ] **Token Cleanup Command**
  - [ ] Create `src/Console/Commands/CleanExpiredTokensCommand.php`
  - [ ] Delete expired `api_tokens`
  - [ ] Delete expired `api_2fa_sessions`
  - [ ] Test command execution
  - [ ] Schedule to run daily

---

### Phase 9: Testing ✅ (Estimated: 8 hours)

#### Feature Tests

- [ ] **AuthTest.php**
  - [ ] Test login without 2FA returns tokens
  - [ ] Test login with 2FA returns temp token
  - [ ] Test verify 2FA returns full tokens
  - [ ] Test invalid credentials return 401
  - [ ] Test blocked user returns 403
  - [ ] Test banned user returns 403
  - [ ] Test inactive user returns 403
  - [ ] Test refresh token flow
  - [ ] Test logout revokes token
  - [ ] Test access protected endpoint
  - [ ] Test unauthenticated access returns 401

- [ ] **TokenManagementTest.php**
  - [ ] Test expired token returns 401
  - [ ] Test revoked token returns 401
  - [ ] Test refresh with expired refresh token
  - [ ] Test token rotation (if enabled)
  - [ ] Test revoke all tokens
  - [ ] Test `last_used_at` updates

- [ ] **DeviceManagementTest.php**
  - [ ] Test device created on first login
  - [ ] Test same device reuses record
  - [ ] Test list devices endpoint
  - [ ] Test revoke device
  - [ ] Test multiple devices per user

- [ ] **PermissionTest.php**
  - [ ] Test permission middleware blocks unauthorized
  - [ ] Test permission middleware allows authorized
  - [ ] Test dev role bypasses permissions
  - [ ] Test multiple permissions with OR logic

- [ ] **RateLimitingTest.php**
  - [ ] Test login rate limit after 5 attempts
  - [ ] Test API rate limit after 60 requests
  - [ ] Test rate limit resets

#### Unit Tests

- [ ] **ApiTokenTest.php**
  - [ ] Test `isExpired()` method
  - [ ] Test `isValid()` method
  - [ ] Test type scopes

- [ ] **Api2faSessionTest.php**
  - [ ] Test `isExpired()` method
  - [ ] Test `verifyOtp()` method

- [ ] **ApiDeviceTest.php**
  - [ ] Test `revokeAllTokens()` method
  - [ ] Test `updateLastActive()` method

---

### Phase 10: Documentation ✅ (Estimated: 3 hours)

- [ ] **Update README.md**
  - [ ] Add API authentication section
  - [ ] Link to this document

- [ ] **Update docs/API.md**
  - [ ] Document all API endpoints
  - [ ] Add request/response examples
  - [ ] Add error codes

- [ ] **Create Postman Collection**
  - [ ] All auth endpoints
  - [ ] Device management endpoints
  - [ ] Example requests with tokens

- [ ] **Update docs/QUICK_REFERENCE.md**
  - [ ] Add API authentication quick reference

---

### Phase 11: Integration & Testing ✅ (Estimated: 2 hours)

- [ ] **Run all migrations**
- [ ] **Run all tests** (`./vendor/bin/pest`)
- [ ] **Test API flows manually** with Postman/Insomnia
- [ ] **Check code formatting** (`./vendor/bin/pint`)
- [ ] **Verify no breaking changes** to web auth

---

### Phase 12: Deployment Checklist ✅ (Estimated: 1 hour)

- [ ] **Update installer**
  - [ ] Add API option to `synauth:install` command

- [ ] **Schedule token cleanup**
  - [ ] Add to Laravel scheduler

- [ ] **Review security**
  - [ ] Token hashing enabled
  - [ ] Rate limiting configured
  - [ ] HTTPS enforced in production

- [ ] **Performance**
  - [ ] Index verification on all tables
  - [ ] Query optimization check

---

## Estimated Total Time: 36-40 hours

---

## Database Schema

### `api_tokens` Table

**Purpose:** Store all API tokens (access, refresh, temporary)

| Column | Type | Description |
|--------|------|-------------|
| `id` | bigint | Primary key |
| `tokenable_id` | bigint | User ID (morph) |
| `tokenable_type` | string | User model class (morph) |
| `name` | string | Token/device description |
| `token` | string(64) | SHA-256 hashed token |
| `type` | string(20) | `access`, `refresh`, or `temporary` |
| `abilities` | text | JSON (unused, permissions from roles) |
| `device_id` | string(64) | Link to api_devices |
| `last_used_at` | timestamp | Last request timestamp |
| `expires_at` | timestamp | Token expiry |
| `created_at` | timestamp | Created timestamp |
| `updated_at` | timestamp | Updated timestamp |

**Indexes:** `tokenable`, `type`, `expires_at`, `device_id`, `token` (unique)

---

### `api_2fa_sessions` Table

**Purpose:** Temporary storage for 2FA verification flow

| Column | Type | Description |
|--------|------|-------------|
| `id` | bigint | Primary key |
| `user_id` | bigint | Foreign key to users |
| `temp_token` | string(64) | SHA-256 hashed temporary token |
| `otp_code` | string(6) | 6-digit OTP |
| `otp_expires_at` | timestamp | OTP expiry (default 10 min) |
| `ip_address` | string(45) | Client IP address |
| `user_agent` | text | Client user agent |
| `device_name` | string | Device name from client |
| `created_at` | timestamp | Created timestamp |

**Indexes:** `temp_token` (unique), `user_id`, `otp_expires_at`

**Auto-cleanup:** Records deleted after OTP expiry via scheduled command

---

### `api_devices` Table

**Purpose:** Track authenticated devices per user

| Column | Type | Description |
|--------|------|-------------|
| `id` | bigint | Primary key |
| `user_id` | bigint | Foreign key to users |
| `device_id` | string(64) | Unique device identifier |
| `device_name` | string | User-friendly device name |
| `device_type` | string(50) | `mobile`, `tablet`, `desktop` |
| `platform` | string(50) | `iOS`, `Android`, `Web` |
| `os_version` | string | Operating system version |
| `app_version` | string | App version |
| `ip_address` | string(45) | Last known IP address |
| `user_agent` | text | Last known user agent |
| `last_active_at` | timestamp | Last token refresh |
| `is_trusted` | boolean | Future: trusted device flag |
| `created_at` | timestamp | First seen |
| `updated_at` | timestamp | Updated timestamp |

**Indexes:** `user_id`, `device_id` (unique), `last_active_at`

---

## API Endpoints

### Authentication Endpoints

#### 1. Login
```http
POST /api/v1/auth/login
Content-Type: application/json

{
  "credential": "user@example.com",
  "password": "Password123!",
  "device_name": "iPhone 14 Pro",
  "device_id": "550e8400-e29b-41d4-a716-446655440000" // optional
}
```

**Response (No 2FA):**
```json
{
  "success": true,
  "message": "Login successful",
  "data": {
    "access_token": "1|abcdef123456...",
    "refresh_token": "2|xyz789...",
    "token_type": "Bearer",
    "expires_in": 86400,
    "user": {
      "id": 1,
      "name": "John Doe",
      "email": "user@example.com",
      "roles": ["user"]
    }
  }
}
```

**Response (2FA Required):**
```json
{
  "success": false,
  "requires_2fa": true,
  "message": "Two-factor authentication required. A verification code has been sent to your email.",
  "data": {
    "temp_token": "temp_abc123...",
    "user_id": 1,
    "otp_expires_in": 600
  }
}
```

---

#### 2. Verify 2FA
```http
POST /api/v1/auth/verify-2fa
Content-Type: application/json

{
  "temp_token": "temp_abc123...",
  "otp_code": "123456"
}
```

**Response:**
```json
{
  "success": true,
  "message": "Login successful",
  "data": {
    "access_token": "1|abcdef123456...",
    "refresh_token": "2|xyz789...",
    "token_type": "Bearer",
    "expires_in": 86400,
    "user": { ... }
  }
}
```

---

#### 3. Refresh Token
```http
POST /api/v1/auth/refresh
Content-Type: application/json

{
  "refresh_token": "2|xyz789..."
}
```

**Response:**
```json
{
  "success": true,
  "message": "Token refreshed successfully",
  "data": {
    "access_token": "3|newtoken...",
    "refresh_token": "4|newrefresh...",
    "token_type": "Bearer",
    "expires_in": 86400
  }
}
```

---

#### 4. Logout
```http
POST /api/v1/auth/logout
Authorization: Bearer {access_token}
Content-Type: application/json

{
  "device_id": "550e8400-..." // optional, revokes specific device
}
```

**Response:**
```json
{
  "success": true,
  "message": "Logged out successfully"
}
```

---

#### 5. Revoke All Tokens
```http
POST /api/v1/auth/revoke-all
Authorization: Bearer {access_token}
```

**Response:**
```json
{
  "success": true,
  "message": "All tokens revoked successfully"
}
```

---

#### 6. Get Current User
```http
GET /api/v1/auth/me
Authorization: Bearer {access_token}
```

**Response:**
```json
{
  "success": true,
  "data": {
    "user": {
      "id": 1,
      "name": "John Doe",
      "email": "user@example.com",
      "avatar_url": "https://...",
      "roles": [
        {
          "id": 2,
          "name": "User",
          "slug": "user",
          "level": 10
        }
      ],
      "permissions": [
        "auth.profile.read",
        "auth.profile.update"
      ]
    }
  }
}
```

---

### Device Management Endpoints

#### 7. List Devices
```http
GET /api/v1/devices
Authorization: Bearer {access_token}
```

**Response:**
```json
{
  "success": true,
  "data": {
    "devices": [
      {
        "id": 1,
        "device_id": "550e8400-...",
        "device_name": "iPhone 14 Pro",
        "device_type": "mobile",
        "platform": "iOS",
        "os_version": "17.2",
        "app_version": "1.0.0",
        "last_active_at": "2025-01-30 10:30:00",
        "is_current": true
      },
      {
        "id": 2,
        "device_id": "661f9511-...",
        "device_name": "iPad Pro",
        "device_type": "tablet",
        "platform": "iOS",
        "os_version": "17.2",
        "last_active_at": "2025-01-29 14:20:00",
        "is_current": false
      }
    ]
  }
}
```

---

#### 8. Revoke Device
```http
DELETE /api/v1/devices/{device_id}
Authorization: Bearer {access_token}
```

**Response:**
```json
{
  "success": true,
  "message": "Device revoked successfully"
}
```

---

## Authentication Flow

### Scenario 1: Login Without 2FA

```mermaid
sequenceDiagram
    participant App as Mobile App
    participant API as API Server
    participant DB as Database

    App->>API: POST /auth/login (credentials + device_info)
    API->>DB: Find user, check status
    API->>DB: Verify password
    API->>DB: Check 2FA required? NO
    API->>DB: Create device record
    API->>DB: Create access_token (24h)
    API->>DB: Create refresh_token (30d)
    API->>DB: Log activity
    API-->>App: Return tokens + user
    App->>App: Store tokens securely
```

---

### Scenario 2: Login With 2FA

```mermaid
sequenceDiagram
    participant App as Mobile App
    participant API as API Server
    participant Email as Email Service
    participant DB as Database

    App->>API: POST /auth/login (credentials + device_info)
    API->>DB: Find user, check status
    API->>DB: Verify password
    API->>DB: Check 2FA required? YES
    API->>DB: Generate OTP (123456)
    API->>DB: Create temp_token + 2FA session
    API->>Email: Send OTP email
    API-->>App: Return temp_token + requires_2fa flag

    Note over App: User checks email

    App->>API: POST /auth/verify-2fa (temp_token + OTP)
    API->>DB: Find 2FA session
    API->>DB: Verify OTP code
    API->>DB: Delete 2FA session
    API->>DB: Create device record
    API->>DB: Create access_token (24h)
    API->>DB: Create refresh_token (30d)
    API->>DB: Log activity
    API-->>App: Return tokens + user
    App->>App: Store tokens securely
```

---

### Scenario 3: Token Refresh

```mermaid
sequenceDiagram
    participant App as Mobile App
    participant API as API Server
    participant DB as Database

    Note over App: Access token expired

    App->>API: POST /auth/refresh (refresh_token)
    API->>DB: Find token by hash
    API->>DB: Check type=refresh, not expired
    API->>DB: Check user still active
    API->>DB: Create new access_token (24h)

    alt Rotation Enabled
        API->>DB: Create new refresh_token (30d)
        API->>DB: Delete old refresh_token
    end

    API->>DB: Update device last_active_at
    API-->>App: Return new tokens
    App->>App: Update stored tokens
```

---

## Token Management

### Token Types

| Type | Lifetime | Purpose | Revocable |
|------|----------|---------|-----------|
| **Access Token** | 24 hours | API requests | ✅ Yes |
| **Refresh Token** | 30-90 days | Renew access token | ✅ Yes |
| **Temporary Token** | 10 minutes | 2FA verification only | ❌ Auto-deleted |

### Token Storage

- **Client:** Store in secure storage (iOS Keychain, Android Keystore)
- **Server:** SHA-256 hashed before database storage
- **Transmission:** HTTPS only, never log tokens

### Token Lifecycle

```
Create → Active → Expired → Cleanup
         ↓
       Revoke (manual)
```

### Token Cleanup

**Command:** `php artisan synauth:clean-tokens`

**Schedule:** Daily (configurable)

**Actions:**
- Delete expired access tokens
- Delete expired refresh tokens
- Delete expired 2FA sessions

---

## Security Features

### 1. Token Hashing
- All tokens SHA-256 hashed before storage
- Plaintext tokens never stored
- Timing-safe comparisons

### 2. Rate Limiting
- **Login:** 5 attempts per minute (per credential + IP)
- **API:** 60 requests per minute (per user or IP)
- **Custom:** Configurable per route

### 3. Account Protection
- Automatic blocking after max failed attempts (default: 5)
- Banned users cannot authenticate
- Inactive users cannot authenticate
- Blocked users shown expiry time

### 4. Activity Logging
- All auth events logged (login, logout, 2FA, refresh)
- IP address and user agent captured
- Failed attempts tracked
- Audit trail for security review

### 5. Device Tracking
- Unique device identification
- Device metadata (platform, OS, app version)
- Last active tracking
- Per-device token revocation

### 6. Permission Inheritance
- Tokens inherit all user permissions
- Uses existing role-based ACL system
- Dev role bypasses all checks
- Granular CRUD permissions

### 7. Email Verification
- Optional email verification before API access
- Same flow as web authentication
- Configurable in settings

---

## Testing Strategy

### Feature Tests (High Priority)

**Coverage Target:** 90%+

**Files:**
- `tests/Feature/Api/AuthTest.php` - Authentication flows
- `tests/Feature/Api/TokenManagementTest.php` - Token lifecycle
- `tests/Feature/Api/DeviceManagementTest.php` - Device tracking
- `tests/Feature/Api/PermissionTest.php` - Permission checks
- `tests/Feature/Api/RateLimitingTest.php` - Rate limit enforcement

**Key Scenarios:**
- ✅ Successful login (with/without 2FA)
- ✅ Failed login (invalid credentials, blocked, banned)
- ✅ Token refresh (valid, expired, revoked)
- ✅ Permission checks (allow, deny, dev bypass)
- ✅ Device management (create, list, revoke)

### Unit Tests

**Files:**
- `tests/Unit/ApiTokenTest.php` - Token model logic
- `tests/Unit/Api2faSessionTest.php` - 2FA session logic
- `tests/Unit/ApiDeviceTest.php` - Device model logic

**Key Tests:**
- Token expiry checking
- OTP verification (timing-safe)
- Device token revocation

### Manual Testing

**Tools:** Postman, Insomnia, curl

**Test Cases:**
1. Complete auth flow (login → 2FA → access → refresh → logout)
2. Rate limiting triggers
3. Permission middleware blocks unauthorized
4. Device tracking updates
5. Token expiry handling

---

## Configuration

### Config File: `synapps/config/auth.json`

```json
{
  "api": {
    "enabled": true,
    "prefix": "api/v1",

    "tokens": {
      "access_token_lifetime": 24,
      "refresh_token_lifetime": 30,
      "temp_token_lifetime": 10,
      "rotate_refresh_tokens": false,
      "revoke_old_tokens_on_login": true
    },

    "rate_limiting": {
      "enabled": true,
      "login_attempts": 5,
      "login_decay_minutes": 1,
      "api_requests": 60,
      "api_decay_minutes": 1
    },

    "device_management": {
      "track_devices": true,
      "max_devices_per_user": null,
      "cleanup_inactive_days": null
    }
  }
}
```

### Access Config Values

```php
// API enabled?
config('synapps.auth.api.enabled')

// Token lifetimes (hours/days)
config('synapps.auth.api.tokens.access_token_lifetime')
config('synapps.auth.api.tokens.refresh_token_lifetime')

// Rate limiting
config('synapps.auth.api.rate_limiting.login_attempts')
config('synapps.auth.api.rate_limiting.api_requests')
```

---

## Usage Examples

### Mobile App Integration (Swift - iOS)

```swift
// Login request
struct LoginRequest: Codable {
    let credential: String
    let password: String
    let device_name: String
    let device_id: String
}

struct LoginResponse: Codable {
    let success: Bool
    let message: String
    let data: LoginData?
    let requires_2fa: Bool?
}

struct LoginData: Codable {
    let access_token: String?
    let refresh_token: String?
    let temp_token: String?
    let user: User?
}

// Login function
func login(credential: String, password: String) async throws -> LoginResponse {
    let url = URL(string: "https://api.example.com/api/v1/auth/login")!
    var request = URLRequest(url: url)
    request.httpMethod = "POST"
    request.setValue("application/json", forHTTPHeaderField: "Content-Type")

    let deviceId = UIDevice.current.identifierForVendor?.uuidString ?? UUID().uuidString
    let loginData = LoginRequest(
        credential: credential,
        password: password,
        device_name: UIDevice.current.name,
        device_id: deviceId
    )

    request.httpBody = try JSONEncoder().encode(loginData)

    let (data, _) = try await URLSession.shared.data(for: request)
    return try JSONDecoder().decode(LoginResponse.self, from: data)
}

// Store tokens securely in Keychain
func storeTokens(accessToken: String, refreshToken: String) {
    let keychain = KeychainSwift()
    keychain.set(accessToken, forKey: "access_token")
    keychain.set(refreshToken, forKey: "refresh_token")
}

// Authenticated request
func getProfile() async throws -> User {
    let url = URL(string: "https://api.example.com/api/v1/auth/me")!
    var request = URLRequest(url: url)

    let keychain = KeychainSwift()
    if let token = keychain.get("access_token") {
        request.setValue("Bearer \(token)", forHTTPHeaderField: "Authorization")
    }

    let (data, _) = try await URLSession.shared.data(for: request)
    let response = try JSONDecoder().decode(ProfileResponse.self, from: data)
    return response.data.user
}
```

---

### Mobile App Integration (Kotlin - Android)

```kotlin
// Data classes
data class LoginRequest(
    val credential: String,
    val password: String,
    val device_name: String,
    val device_id: String
)

data class LoginResponse(
    val success: Boolean,
    val message: String,
    val data: LoginData?,
    val requires_2fa: Boolean?
)

data class LoginData(
    val access_token: String?,
    val refresh_token: String?,
    val temp_token: String?,
    val user: User?
)

// API Service (Retrofit)
interface AuthApiService {
    @POST("api/v1/auth/login")
    suspend fun login(@Body request: LoginRequest): LoginResponse

    @POST("api/v1/auth/verify-2fa")
    suspend fun verify2FA(@Body request: Verify2FARequest): LoginResponse

    @POST("api/v1/auth/refresh")
    suspend fun refresh(@Body request: RefreshRequest): RefreshResponse

    @GET("api/v1/auth/me")
    suspend fun getProfile(): ProfileResponse
}

// Login function
suspend fun login(credential: String, password: String): LoginResponse {
    val deviceId = Settings.Secure.getString(
        context.contentResolver,
        Settings.Secure.ANDROID_ID
    )

    val request = LoginRequest(
        credential = credential,
        password = password,
        device_name = "${Build.MANUFACTURER} ${Build.MODEL}",
        device_id = deviceId
    )

    return authService.login(request)
}

// Store tokens securely in EncryptedSharedPreferences
fun storeTokens(accessToken: String, refreshToken: String) {
    val sharedPreferences = EncryptedSharedPreferences.create(
        "auth_prefs",
        MasterKeys.getOrCreate(MasterKeys.AES256_GCM_SPEC),
        context,
        EncryptedSharedPreferences.PrefKeyEncryptionScheme.AES256_SIV,
        EncryptedSharedPreferences.PrefValueEncryptionScheme.AES256_GCM
    )

    sharedPreferences.edit()
        .putString("access_token", accessToken)
        .putString("refresh_token", refreshToken)
        .apply()
}
```

---

## Error Codes Reference

| Code | Status | Description |
|------|--------|-------------|
| `invalid_credentials` | 401 | Invalid email/username or password |
| `account_banned` | 403 | User account is permanently banned |
| `account_blocked` | 403 | User account is temporarily blocked |
| `account_inactive` | 403 | User account is inactive |
| `email_not_verified` | 403 | Email verification required |
| `2fa_code_expired` | 401 | OTP has expired, request new code |
| `invalid_2fa_code` | 401 | Incorrect OTP code |
| `token_expired` | 401 | Access token has expired, refresh needed |
| `token_invalid` | 401 | Token is invalid or revoked |
| `rate_limit_exceeded` | 429 | Too many requests, slow down |
| `unauthenticated` | 401 | No valid token provided |
| `forbidden` | 403 | Permission denied |
| `validation_error` | 422 | Request validation failed |

---

## FAQ

### Q: How long do tokens last?
**A:** Access tokens: 24 hours. Refresh tokens: 30-90 days (configurable). Temporary tokens: 10 minutes.

### Q: Can I revoke a token?
**A:** Yes. Use `/api/v1/auth/logout` for current token, or `/api/v1/auth/revoke-all` for all tokens.

### Q: Is 2FA required?
**A:** 2FA is required for dev/admin roles (configurable). Regular users can enable it optionally.

### Q: How are permissions checked?
**A:** Tokens inherit all permissions from the user's roles. Uses the existing ACL system.

### Q: Can I track user devices?
**A:** Yes. All authenticated devices are tracked with metadata (platform, OS, app version, last active).

### Q: What happens if refresh token expires?
**A:** User must log in again with credentials (+ 2FA if enabled).

### Q: Are web and API auth compatible?
**A:** Yes. They use the same User model, roles, permissions, and security features.

### Q: How do I test the API?
**A:** Use Postman, Insomnia, or curl. See the Postman collection in the docs folder.

---

## Next Steps

1. ✅ **Review this plan** - Ensure it meets your requirements
2. ✅ **Begin implementation** - Follow the checklist phase by phase
3. ✅ **Run tests** - Verify each phase before moving to next
4. ✅ **Update docs** - Keep documentation current as you build
5. ✅ **Deploy** - Follow deployment checklist for production

---

## Support & Contributing

**Questions?** Check existing documentation or ask in discussions.

**Found a bug?** Open an issue with details and reproduction steps.

**Want to contribute?** Follow CONTRIBUTING.md guidelines.

---

**Last Updated:** 2025-01-30

**Status:** 📋 Ready for Implementation

**Estimated Completion:** 36-40 hours
