# APIs

## Base URL

Local: http://localhost/pazzlemenu/public/
Production: https://pazzelmenu.ir/

## Admin APIs

### visual-edit.php
- URL: /admin/api/visual-edit.php
- Method: POST
- Auth: admin session
- Actions: edit, add-category, delete-category, add-item, delete-item, set-image

### upload.php
- URL: /admin/api/upload.php
- Method: POST
- Auth: admin session
- Input: image (file), type (product/category/logo)
- Output: { success, path, width, height }

### menu.php
- URL: /admin/api/menu.php
- Method: GET / POST
- Auth: admin session
- CRUD for categories and items

### users.php
- URL: /admin/api/users.php
- Method: GET / POST
- Auth: admin session
- CRUD for users (admin only)

### orders.php
- URL: /admin/api/orders.php
- Method: GET / POST
- Auth: admin or cashier

### tickets.php
- URL: /admin/api/tickets.php
- Method: GET / POST
- Auth: admin session

## Public APIs

### api/menu.php
- URL: /api/menu.php
- Method: GET
- Auth: public
- Returns menu data for a client

## Response Format

All APIs return JSON:
{
    "success": true,
    "message": "Optional message",
    "data": {}
}

On error:
{
    "success": false,
    "message": "Error message"
}

## Error Codes

| Code | Meaning |
|------|---------|
| 200 | Success |
| 400 | Bad request |
| 401 | Unauthorized |
| 403 | Forbidden (plan limit) |
| 404 | Not found |
| 405 | Method not allowed |
| 500 | Server error |

## Plan Guards

Some APIs check plan limits before executing:
- guard_can_add_category
- guard_can_add_item
- guard_can_upload_product_image
- guard_can_upload_category_image
- guard_can_upload_logo

Returns 403 if limit reached.

## File Upload Limits

- Max size: 8MB
- Formats: JPG, PNG, WEBP, GIF
- Compression: WEBP quality 80
- Max width: 800px (logo 400px)
- Storage: uploads/clients/<client_id>/