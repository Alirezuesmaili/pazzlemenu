# PazzleMenu - Overview

## Project

PazzleMenu is a SaaS platform for digital menus of restaurants and cafes.

## Architecture

Superadmin -> Admin -> Public
     |          |        |
        MySQL Database
              |
        File System (public/)

## Key Architecture Note

After creating a client, everything is copied to the client's folder:
- clients/<slug>/menu.html
- clients/<slug>/theme.css
- clients/<slug>/menu.json
- clients/<slug>/logo.webp

The client should NOT depend on themes/. themes/ is only used for initial creation by superadmin.

## Folder Structure

public/
- index.php
- db.php
- admin/
- superadmin/
- clients/<slug>/
- themes/<code>/
- assets/
- templates/
- uploads/

## Roles

| Role | Access | URL |
|------|--------|-----|
| Superadmin | Manage clients, plans, themes | /superadmin/ |
| Admin (client) | Edit menu, users, orders | /admin/ |
| Public | View menu | /clients/<slug>/menu.html |

## Plans

| Code | max_items | max_categories | allow_images | allow_admin | allow_cashier | max_users | Price |
|------|-----------|----------------|--------------|-------------|---------------|-----------|-------|
| economy | 25 | 4 | 0 | 0 | 0 | 0 | 990,000 |
| standard | 60 | 10 | 0 | 1 | 0 | 2 | 1,790,000 |
| pro | NULL | NULL | 1 | 1 | 1 | 3 | 3,790,000 |
| vip | NULL | NULL | 1 | 1 | 1 | NULL | 8,790,000 |

## Themes (13)

cafe1, cafe2, cafe3, fastfood1, fastfood2, fitnes1, fitnes2, ghamadi1, ghamadi2, hotel1, hotel2, pizza1, restoran1

## Important Links

- GitHub: https://github.com/Alirezuesmaili/pazzlemenu
- Production: https://pazzelmenu.ir
- Admin Panel: https://pazzelmenu.ir/admin/login.php
- Superadmin Panel: https://pazzelmenu.ir/superadmin/login.php