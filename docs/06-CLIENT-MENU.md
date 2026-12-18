# Client Menu

## Overview

Each client has a menu accessible via /clients/<slug>/menu.html.
The menu reads data from /clients/<slug>/menu.json.

## Client Folder Structure

clients/<slug>/
- menu.html        (copied from theme, with relative paths)
- menu.json        (data from DB, updated by visual-edit.php)
- theme.css        (copied from theme)
- logo.webp        (client logo)
- .gitkeep

## Menu URLs

Local: http://localhost/pazzlemenu/public/clients/<slug>/menu.html
Production: https://pazzelmenu.ir/clients/<slug>/menu.html

## How menu.html Works

1. Fetch menu.json from same folder (./menu.json)
2. Render brand (name, tagline, logo)
3. Render contact (address, phone, instagram)
4. Render categories and items
5. If in editor mode (parent window), enable click editing

## Editor Mode Detection

var IS_EDITOR = (window.parent !== window);

If in editor mode:
- Add data-edit attributes to elements
- On click, postMessage to parent with edit-field / edit-item / edit-category
- Parent (menu.php) handles edit and calls visual-edit.php

## Relative Paths

menu.html uses relative paths for compatibility:
- CSS: ./theme.css
- Logo: ./logo.webp
- JSON: ./menu.json
- Assets: ../../assets/...

## Client Independence

After creation, client folder is independent of themes/.
The client menu does NOT reference themes/ folder.

## Current Active Client

- Slug: cafe-luce
- Theme: cafe3
- Plan: standard
- URL: /clients/cafe-luce/menu.html

## Menu.json Structure

{
    "brand": { "name", "tagline", "logo" },
    "contact": { "address", "phone", "instagram" },
    "categories": [
        {
            "id", "title", "subtitle", "image",
            "items": [
                { "id", "name", "desc", "price", "badge", "image" }
            ]
        }
    ]
}