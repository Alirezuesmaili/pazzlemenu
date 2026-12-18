# Visual Editor

## Overview

The visual editor allows the admin to edit the menu directly from the admin panel using an iframe. Changes are saved to menu.json and synced to the database.

## Files

- public/admin/menu.php          (editor UI + iframe)
- public/clients/<slug>/menu.html (client menu with editor hooks)
- public/admin/api/visual-edit.php (API for saving changes)

## Flow

1. Admin opens /admin/menu.php
2. menu.php loads iframe with clients/<slug>/menu.html
3. menu.html detects editor mode (window.parent !== window)
4. menu.html adds data-edit attributes to elements
5. Admin clicks an element in iframe
6. menu.html sends postMessage to parent (menu.php)
7. menu.php shows edit form in left panel
8. Admin submits form
9. menu.php calls visual-edit.php (fetch)
10. visual-edit.php updates menu.json + syncs DB
11. menu.php refreshes iframe

## postMessage Types

### edit-field
{
    type: 'edit-field',
    editId: 'categories.0.items.0.name',
    text: 'New Name'
}

### edit-item
{
    type: 'edit-item',
    categoryIndex: 0,
    itemIndex: 0,
    item: { name, price, desc, badge }
}

### edit-category
{
    type: 'edit-category',
    categoryIndex: 0,
    category: { title, subtitle }
}

### edit-image
{
    type: 'edit-image',
    target: 'brand.logo' | 'categories.0.image' | 'categories.0.items.0.image'
}

## visual-edit.php Actions

### edit
- Input: editId, text
- Output: { success, message }
- Updates menu.json at editId path

### add-category
- Input: title, subtitle
- Output: { success, id }
- Adds category to menu.json + DB

### delete-category
- Input: index
- Output: { success }
- Removes category from menu.json + DB

### add-item
- Input: categoryIndex, name, price, desc, badge
- Output: { success, id }
- Adds item to menu.json + DB

### delete-item
- Input: categoryIndex, itemIndex
- Output: { success }
- Removes item from menu.json + DB

### set-image
- Input: target, path
- Output: { success }
- Sets image path in menu.json

## EditId Format

- brand.name
- brand.tagline
- brand.logo
- categories.<i>.title
- categories.<i>.subtitle
- categories.<i>.image
- categories.<i>.items.<j>.name
- categories.<i>.items.<j>.desc
- categories.<i>.items.<j>.price
- categories.<i>.items.<j>.badge
- categories.<i>.items.<j>.image

## Sync with Database

After each visual-edit.php action, the database is synced:
- add-category -> INSERT INTO categories
- delete-category -> DELETE FROM categories
- add-item -> INSERT INTO items
- delete-item -> DELETE FROM items

This ensures dashboard stats and plan limits stay accurate.

## Price Format

- Input: Persian or English digits
- Output: Persian digits with comma and Toman
- Stored as plain integer in menu.json

## Important Notes

- menu.php uses absolute URL with scheme detection (https/http)
- Uses X-Forwarded-Proto for cloud servers
- Always check scheme before building iframe URL
- Do not duplicate menuUrl or scheme lines in menu.php