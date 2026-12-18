# Superadmin Panel

## Files

public/superadmin/
- dashboard.php
- clients.php
- client-edit.php
- plans.php
- themes.php
- tickets.php
- security.php
- login.php
- logout.php
- forgot_password.php
- includes/
  - auth.php
  - layout.php

## Dashboard

- Shows overall stats
- Links to main sections

## Clients Management (clients.php)

- List all clients
- Search/filter
- Link to client-edit.php

## Client Edit (client-edit.php)

- Create new client
- Edit existing client
- Fields: slug, name, plan_id, theme, domain, status, logo, start_date, plan_duration_days
- On create:
  - Insert into clients table
  - Create clients/<slug>/ folder
  - Create default admin user
  - Copy theme files (menu.html, theme.css) to client folder
  - Create menu.json from DB

## Plans Management (plans.php)

- List plans
- Edit plan limits
- Fields: code, name, max_items, max_categories, allow_images, allow_admin, allow_cashier, max_users, price_monthly

## Themes Management (themes.php)

- List themes
- Activate/deactivate
- View theme details

## Authentication

- Uses platform_admins table
- Session keys: platform_admin_id, platform_admin_username
- Function: require_platform_admin()

## Local Credentials

| Role | Username | Password |
|------|----------|----------|
| Superadmin | alireza | 123456 |