# Deploy

## Environments

### Local (XAMPP)
- URL: http://localhost/pazzlemenu/public/
- Database: pazzlemenu @ localhost (root, no password)

### Production (HooshGraph)
- URL: https://pazzelmenu.ir
- Database: app @ cloud MySQL
- Deploy: GitHub push -> auto deploy

## GitHub

- Repo: https://github.com/Alirezuesmaili/pazzlemenu
- Branch: master

## Deploy Steps

1. Make changes locally
2. Test locally
3. git add -A
4. git commit -m "description"
5. git push origin master
6. Wait for auto deploy (1-2 minutes)
7. Test on production

## Important Notes

### Paths
- Local: /pazzlemenu/public/...
- Production: /...
- Use relative paths

### HTTP/HTTPS Detection
Cloud servers use X-Forwarded-Proto header.

### Database
- Local: pazzlemenu @ localhost
- Production: app @ cloud
- Use db.php getDB()

### Temporary Files
Delete after use: migrate-*.php, reset-*.php, fix-*.php, create-*.php

### BOM
PHP files must NOT have BOM.

## Production Setup

1. Create MySQL database (app)
2. Run migration SQL
3. Seed plans (4)
4. Seed themes (13)
5. Create superadmin (alireza / 123456)
6. Create client (cafe-luce)

## Current Production State

- Superadmin: alireza / 123456
- Client: cafe-luce (theme: cafe3, plan: standard)
- Admin: admin / 123456

## Known Issues

- Mixed Content: iframe URL must match page scheme
- Duplicate scheme/menuUrl in menu.php
- BOM in PHP files

## Backup

mysqldump -u root pazzlemenu > backup.sql