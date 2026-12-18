# Authentication

## Overview

PazzleMenu has two separate authentication systems:
1. **Admin (client)** — users table (admin/cashier per client)
2. **Superadmin** — platform_admins table (platform-level)

## Admin Authentication

### Files
- public/admin/login.php
- public/admin/logout.php
- public/admin/forgot_password.php
- public/admin/includes/auth.php

### Functions (auth.php)
\\\php
current_user(): ?array
require_login(): array
require_admin(): array
\\\

### Session Keys
- \['user_id']
- \['client_id']
- \['username']
- \['role'] (admin / cashier)
- \['slug']

### Login Flow
1. User submits username + password
2. Query users table with username + is_active = 1
3. Verify password with password_verify()
4. Set session keys
5. Update last_login
6. Redirect to dashboard.php

### Password Hashing
\\\php
password_hash(\, PASSWORD_BCRYPT)
\\\

### Password Recovery
1. User enters username + recovery_code
2. Verify recovery_code matches
3. User sets new password
4. recovery_code is cleared

## Superadmin Authentication

### Files
- public/superadmin/login.php
- public/superadmin/logout.php
- public/superadmin/forgot_password.php
- public/superadmin/includes/auth.php

### Functions
\\\php
require_platform_admin(): void
\\\

### Session Keys
- \['platform_admin_id']
- \['platform_admin_username']

### Login Flow
1. User submits username + password
2. Query platform_admins table
3. Verify password
4. Set session keys
5. Redirect to dashboard.php

## Security Notes

- Passwords are hashed with bcrypt
- Sessions are PHP native
- CSRF tokens are used in superadmin forms
- Always use prepared statements (PDO)

## Local Credentials

| Role | Username | Password |
|------|----------|----------|
| Superadmin | alireza | 123456 |
| Admin (cafe-luce) | admin | 123456 |