$root = "C:\xampp\htdocs\pazzlemenu"
$docsDir = "$root\docs"

$content = @"
# Context for AI Assistants

This file is for ALL AI assistants. Read this before starting any work.

## How to work with AI

### 1. What AI should know
- Project structure (from 00-OVERVIEW.md)
- The specific section (e.g., 05-THEMES.md for themes work)
- Coding style (this file)
- Limitations (this file)

### 2. What AI should produce
- Always PowerShell code for execution (not raw PHP)
- Step-by-step and small
- Short explanation for each step
- Expected output for each step

### 3. What AI should NOT do
- Automatic push (user pushes themselves)
- Modify files outside the section
- Delete critical files without permission
- Change database without backup

## Documentation Structure

Each section has a separate file. AI should only read the file for its section:

| Section | File | Suggested AI |
|---------|------|--------------|
| Database | 01-DATABASE.md | Any AI |
| Auth | 02-AUTH.md | Any AI |
| Admin Panel | 03-ADMIN-PANEL.md | GPT / Claude |
| Superadmin Panel | 04-SUPERADMIN-PANEL.md | GPT / Claude |
| Themes | 05-THEMES.md | Any AI |
| Client Menu | 06-CLIENT-MENU.md | Any AI |
| Visual Editor | 07-VISUAL-EDITOR.md | Any AI |
| APIs | 08-API.md | Any AI |
| Deploy | 09-DEPLOY.md | Any AI |

## Important Limitations

### 1. Paths
- Local: http://localhost/pazzlemenu/public/...
- Production: https://pazzelmenu.ir/...
- Always use relative paths (e.g., ../../assets/) for compatibility

### 2. HTTP/HTTPS Detection
Use this code for detecting scheme:
\`\`\`php
\$isHttps = (!empty(\$_SERVER['HTTPS']) && \$_SERVER['HTTPS'] !== 'off')
    || ((\$_SERVER['HTTP_X_FORWARDED_PROTO'] ?? '') === 'https')
    || ((\$_SERVER['REQUEST_SCHEME'] ?? '') === 'https')
    || ((\$_SERVER['SERVER_PORT'] ?? '') == '443');
\$scheme = \$isHttps ? 'https' : 'http';
\`\`\`

### 3. Sync between menu.json and DB
After every edit in visual-edit.php, DB must also be updated.

### 4. Themes only for initial creation
After client creation, everything is copied to client folder.

### 5. Temporary files
After use, must be deleted (migrate-*.php, reset-*.php, ...).

### 6. BOM
PHP files must NOT have BOM. Use:
\`\`\`powershell
[System.IO.File]::WriteAllText(\$path, \$content, [System.Text.UTF8Encoding]::new(\$false))
\`\`\`

## Login Credentials (Local)

| Role | Username | Password |
|------|----------|----------|
| Superadmin | alireza | 123456 |
| Admin (cafe-luce) | admin | 123456 |

## Important Links

- GitHub: https://github.com/Alirezuesmaili/pazzlemenu
- Production: https://pazzelmenu.ir

## Checklist Before Any Change

- [ ] Read the section file
- [ ] Know which files to change
- [ ] Know which files NOT to change
- [ ] Have backup (if database changes)
- [ ] PowerShell code is ready
- [ ] After execution, check output
- [ ] After success, push
"@

[System.IO.File]::WriteAllText("$docsDir\10-CONTEXT-FOR-AI.md", $content, [System.Text.UTF8Encoding]::new($false))
Write-Host "10-CONTEXT-FOR-AI.md created" -ForegroundColor Green