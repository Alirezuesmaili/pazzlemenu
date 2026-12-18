# Themes System

## Overview

Themes are pre-built menu templates. They are ONLY used for initial client creation by superadmin. After client creation, everything is copied to the client folder.

## Folder Structure

themes/<code>/
- config.json      (theme config)
- menu.html        (HTML template with inline CSS + JS)
- theme.css        (CSS variables only)

## config.json Format

{
    "code": "cafe3",
    "name": "Cafe Luce",
    "category": "cafe",
    "capabilities": {
        "logo": true,
        "category_images": false,
        "item_images": false,
        "dark_mode": false
    },
    "colors": {
        "ink": "#2D1B14",
        "amber": "#8B3A3A",
        "sand": "#C4A882",
        "cream": "#F9F5F0"
    }
}

## Available Themes (13)

| Code | Name | Category |
|------|------|----------|
| cafe1 | Cafe Garm 1 | cafe |
| cafe2 | Cafe Garm 2 | cafe |
| cafe3 | Cafe Luce | cafe |
| fastfood1 | Fastfood 1 | fastfood |
| fastfood2 | Fastfood 2 | fastfood |
| fitnes1 | Fitness 1 | fitnes |
| fitnes2 | Fitness 2 | fitnes |
| ghamadi1 | Ghamadi 1 | ghamadi |
| ghamadi2 | Ghamadi 2 | ghamadi |
| hotel1 | Hotel 1 | hotel |
| hotel2 | Hotel 2 | hotel |
| pizza1 | Pizza 1 | pizza |
| restoran1 | Restaurant 1 | restoran |

## Theme cafe3 (Cafe Luce - Active)

- Palette: cream #F7F1E8, brown #9A7B5F, wine #7A3B3F, dark #2B2422
- Design: white rounded cards, dashed lines between items, prices with comma and Toman
- Capabilities: logo yes, category images no, item images no
- CSS is inlined in menu.html (to avoid path issues)

## Theme Capabilities

- supports_logo: show logo in header
- supports_category_images: show category image
- supports_item_images: show item image
- supports_dark_mode: dark mode toggle

## How Theme Works

1. Superadmin creates client with theme code (e.g., cafe3)
2. System copies themes/cafe3/menu.html to clients/<slug>/menu.html
3. System copies themes/cafe3/theme.css to clients/<slug>/theme.css
4. System creates clients/<slug>/menu.json from DB
5. Client is now independent of themes/

## Adding a New Theme

1. Create themes/<code>/ folder
2. Add config.json, menu.html, theme.css
3. Insert into themes table (via superadmin/themes.php or SQL)
4. Test with a new client

## menu.json Format

{
    "brand": {
        "name": "Cafe Luce",
        "tagline": "Coffee, Breakfast, Dessert",
        "logo": "logo.webp"
    },
    "contact": {
        "address": "Tehran, Valiasr St",
        "phone": "021-12345678",
        "instagram": "@cafe.luce"
    },
    "categories": [
        {
            "id": "cat-1",
            "title": "Espresso Bar",
            "subtitle": "",
            "items": [
                {
                    "id": "1",
                    "name": "Single Coffee",
                    "desc": "50/50",
                    "price": "200000",
                    "badge": "Best Seller"
                }
            ]
        }
    ]
}

## Current Active Client

- Client: cafe-luce
- Theme: cafe3
- Plan: standard
- Menu: /clients/cafe-luce/menu.html