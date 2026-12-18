# Admin Panel

## Files

public/admin/
- dashboard.php
- menu.php
- users.php
- orders.php
- tickets.php
- security.php
- login.php
- logout.php
- forgot_password.php
- includes/
  - auth.php
  - layout.php
  - plan.php
  - plan_guard.php
  - theme.php
- api/
  - menu.php
  - orders.php
  - tickets.php
  - users.php
  - upload.php
  - visual-edit.php

## Dashboard

- Shows stats: categories count, items count, plan limits
- Shows plan start/end dates
- Shows days left
- Links to menu editor

## Menu Editor (menu.php)

- Loads menu.html of client in an iframe
- Left panel: edit forms (item, category, add new, delete, logo)
- Right panel: iframe with live preview
- Uses postMessage for iframe <-> parent communication
- Uses admin/api/visual-edit.php for saving

## Users Management (users.php)

- List users of current client
- Create/edit/delete cashiers
- Only admin role can access
- Requires allow_admin in plan

## Plan Limitations

- max_items: max items (NULL = unlimited)
- max_categories: max categories (NULL = unlimited)
- allow_images: product image upload
- allow_admin: user management
- allow_cashier: cashier creation
- max_users: max users

## API (admin/api/)

### visual-edit.php
- action: edit, add-category, delete-category, add-item, delete-item, set-image
- Updates menu.json
- Syncs with database

### upload.php
- Upload image (product/category/logo)
- Max 8MB
- Formats: JPG, PNG, WEBP, GIF
- Compresses to WEBP quality 80
- Max width 800px (logo 400px)

### menu.php
- CRUD for categories and items directly

### users.php
- CRUD for users
- Only admin role

## Layout (layout.php)

- render_admin_header(\, \)
- render_admin_footer()
- Shows nav: dashboard, menu, users, orders, tickets, security