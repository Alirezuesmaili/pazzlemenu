# Database Schema

## Tables

### plans
| Column | Type | Notes |
|--------|------|-------|
| id | int | PK |
| code | varchar(20) | economy, standard, pro, vip |
| name | varchar(50) | Display name |
| max_items | int | NULL = unlimited |
| max_categories | int | NULL = unlimited |
| allow_images | tinyint(1) | Product image upload |
| allow_admin | tinyint(1) | User management |
| allow_cashier | tinyint(1) | Cashier creation |
| max_users | int | Max users |
| price_monthly | bigint | Monthly price (Rial) |

### clients
| Column | Type | Notes |
|--------|------|-------|
| id | int | PK |
| slug | varchar(50) | Unique (e.g., cafe-luce) |
| name | varchar(100) | Cafe name |
| plan_id | int | FK -> plans |
| domain | varchar(100) | Custom domain |
| status | enum | active / suspended |
| theme | varchar(50) | Theme code (e.g., cafe3) |
| logo | varchar(255) | Logo path |
| start_date | date | Plan start |
| plan_duration_days | int | Plan duration (days) |

### users
| Column | Type | Notes |
|--------|------|-------|
| id | int | PK |
| client_id | int | FK -> clients |
| username | varchar(50) | Unique per client |
| password_hash | varchar(255) | bcrypt |
| role | enum | admin / cashier |
| is_active | tinyint(1) | Active/inactive |
| last_login | timestamp | Last login |
| recovery_code | varchar(20) | Password recovery |

### platform_admins
| Column | Type | Notes |
|--------|------|-------|
| id | int | PK |
| username | varchar(50) | Unique |
| password_hash | varchar(255) | bcrypt |
| is_active | tinyint(1) | Active/inactive |
| last_login | timestamp | Last login |
| recovery_code | varchar(20) | Password recovery |

### themes
| Column | Type | Notes |
|--------|------|-------|
| id | int | PK |
| code | varchar(50) | Unique (cafe1, cafe2, ...) |
| name | varchar(100) | Display name |
| category | varchar(50) | cafe, fastfood, ... |
| supports_logo | tinyint(1) | Logo support |
| supports_category_images | tinyint(1) | Category image support |
| supports_item_images | tinyint(1) | Item image support |
| supports_dark_mode | tinyint(1) | Dark mode support |
| colors_json | text | Theme colors (JSON) |
| css_path | varchar(255) | CSS path |
| is_active | tinyint(1) | Active/inactive |
| sort_order | int | Display order |

### categories
| Column | Type | Notes |
|--------|------|-------|
| id | int | PK |
| client_id | int | FK -> clients |
| name | varchar(100) | Category name |
| icon | varchar(50) | Icon (optional) |
| sort_order | int | Order |

### items
| Column | Type | Notes |
|--------|------|-------|
| id | int | PK |
| category_id | int | FK -> categories |
| name | varchar(150) | Item name |
| description | text | Description |
| price | bigint | Price (Rial) |
| image | varchar(255) | Image path (optional) |
| is_available | tinyint(1) | Available/unavailable |
| sort_order | int | Order |

### orders
| Column | Type | Notes |
|--------|------|-------|
| id | int | PK |
| client_id | int | FK -> clients |
| table_number | varchar(20) | Table number |
| status | enum | pending, preparing, served, paid, cancelled |
| total | bigint | Total price |
| created_at | timestamp | Created at |

### order_items
| Column | Type | Notes |
|--------|------|-------|
| id | int | PK |
| order_id | int | FK -> orders |
| item_id | int | FK -> items |
| quantity | int | Quantity |
| price | bigint | Price |

### tickets
| Column | Type | Notes |
|--------|------|-------|
| id | int | PK |
| client_id | int | FK -> clients |
| user_id | int | FK -> users |
| subject | varchar(200) | Subject |
| body | text | Body |
| status | enum | open, answered, closed |
| reply | text | Reply |
| replied_at | timestamp | Replied at |

### activity_logs
| Column | Type | Notes |
|--------|------|-------|
| id | int | PK |
| client_id | int | FK -> clients |
| user_id | int | FK -> users |
| action | varchar(100) | Action |
| details | text | Details |

## Seed Data

### Plans (4)
| id | code | max_items | max_categories | allow_images | allow_admin | allow_cashier | max_users | price_monthly |
|----|------|-----------|----------------|--------------|-------------|---------------|-----------|---------------|
| 1 | economy | 25 | 4 | 0 | 0 | 0 | 0 | 990000 |
| 2 | standard | 60 | 10 | 0 | 1 | 0 | 2 | 1790000 |
| 3 | pro | NULL | NULL | 1 | 1 | 1 | 3 | 3790000 |
| 4 | vip | NULL | NULL | 1 | 1 | 1 | NULL | 8790000 |

### Themes (13)
cafe1, cafe2, cafe3, fastfood1, fastfood2, fitnes1, fitnes2, ghamadi1, ghamadi2, hotel1, hotel2, pizza1, restoran1

## Migrations

All tables are created via SQL files. To add a new table or column:
1. Create a migration file
2. Run it via PHP or phpMyAdmin
3. Document the change here