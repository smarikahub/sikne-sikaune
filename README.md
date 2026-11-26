# Sikne Sikaune — Skill Exchange Platform

Beginner web development project.
Stack: HTML, CSS, JavaScript, PHP, MySQL, Apache (XAMPP), VS Code.

## Where things live

Project folder: `/Applications/XAMPP/xamppfiles/htdocs/sikne-sikaune`

```
sikne-sikaune/
├── index.php                  home page (PHP + HTML)
├── config/
│   ├── db.php                 connection logic (safe to commit)
│   ├── db.local.php           YOUR password (never commit)
│   ├── db.local.example.php   template for teammates
│   └── .htaccess              blocks browser access to config/
├── css/style.css              all styling
├── js/app.js                  small JavaScript example
├── sql/
│   ├── database.sql           tables only (safe to commit)
│   └── setup.local.sql        creates DB + user + tables (never commit)
├── includes/                  shared PHP pieces (empty for now)
└── assets/                    images, icons (empty for now)
```

## How to view the site

1. Start XAMPP: Applications → XAMPP → `manager-osx` → Start Apache.
2. Visit: http://localhost/sikne-sikaune/

Note: this project uses the **MySQL 8.4** server already installed at
`/usr/local/mysql` on port 3306, not XAMPP's own MySQL (same port).

## Database — already set up ✅

These exist and work:

- database `sikne_sikaune`
- user `sikne_app` (password in `config/db.local.php`)
- the five project tables

The MySQL 8.4 `root` password was reset because it was forgotten.
The new one is stored at:

```
~/.mysql-root-password      (permissions 600, owner only)
```

Read it with: `cat ~/.mysql-root-password`

To re-run the setup from scratch (destructive — drops nothing, only
creates missing objects):

```
/usr/local/mysql/bin/mysql -u root -p -h 127.0.0.1 \
  < /Applications/XAMPP/xamppfiles/htdocs/sikne-sikaune/sql/setup.local.sql
```

## Database schema

| Table | Purpose |
|---|---|
| `users` | students + admins, profile fields, `role`, `is_active` |
| `skills` | admin-managed catalogue, `is_active` |
| `user_skills` | skills a user offers/wants, with `level` (Beginner/Intermediate/Advanced) |
| `user_availability` | weekly time slots (day 0=Sun .. 6=Sat) |
| `exchange_requests` | two-party request: wanted skill + offered skill, links to a group |
| `exchange_groups` | two-way or three-way (DFS cycle) exchange |
| `exchange_group_members` | who gives/receives which skill in a group |
| `conversations` | message threads between two users |
| `messages` | messages, with `read_at` |
| `learning_sessions` | scheduled sessions between a host and a learner |
| `reviews` | 1-5 rating + comment per session |
| `schema_migrations` | which migrations have been applied |

### Applying migrations

```bash
cd /Applications/XAMPP/xamppfiles/htdocs/sikne-sikaune
/Applications/XAMPP/xamppfiles/bin/php scripts/migrate.php
```

Each file in `sql/migrations/` runs once and is recorded. Re-running is safe.
Always take a backup first (see below).

### Backups

```bash
mysqldump -u root -p -h 127.0.0.1 --databases sikne_sikaune \
  > ~/.sikne-sikaune-backups/backup-$(date +%Y%m%d-%H%M%S).sql
```

## Database admin

Use **MySQL Workbench** (native ARM) or **phpMyAdmin** at
http://localhost/phpmyadmin/ (cookie login, host `127.0.0.1`).

## Ports

| Service | Port |
|---|---|
| Apache | 80 |
| MySQL 8.4 | 3306 |
