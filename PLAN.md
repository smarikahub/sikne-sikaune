# Sikne Sikaune — build plan

**What it is.** A skill exchange platform. People list what they can teach and what
they want to learn; the system matches them so they can swap, an hour for an hour,
with no money involved.

**Stack (already installed, not part of the build).**
XAMPP Apache · PHP 8.2 · MySQL 8.4 · phpMyAdmin · VS Code · Git

---

## 1. Folder structure

```
sikne-sikaune/
├── index.php            landing page
├── register.php         create an account
├── login.php            log in                (later)
├── logout.php           log out               (later)
├── skills.php           my skills             (later)
├── matches.php          match results         (later)
│
├── includes/            shared pieces used by many pages
│   ├── header.php       top of every page
│   ├── footer.php       bottom of every page
│   └── auth.php         "is this user logged in?"   (later)
│
├── config/
│   ├── db.php           database connection
│   ├── db.local.php     real password (never committed)
│   └── .htaccess        blocks web access to this folder
│
├── css/style.css        all styling
├── js/app.js            small bits of browser behaviour
├── assets/              images, icons
└── sql/                 schema files for the report / GitHub
```

**Rule:** every file must have a job. If it has no job, it does not stay.

---

## 2. Database: `sikne_sikaune`

Built in this order, because later tables point at earlier ones.

| # | Table | Job | Key columns |
|---|---|---|---|
| 1 | `users` | accounts | `id`, `full_name`, `email` (unique), `password_hash`, `created_at` |
| 2 | `skills` | catalogue of skills | `id`, `name` (unique), `category` |
| 3 | `user_skills` | who offers / wants what | `user_id` → users, `skill_id` → skills, `type` = offer/want |
| 4 | `exchange_requests` | a proposed swap | `sender_id`, `receiver_id`, `skill_id`, `status` |
| 5 | `messages` | chat between two users | `sender_id`, `receiver_id`, `body` |

A `→` means a **foreign key**: the value must exist in the other table.

---

## 3. Pages, in build order

| Page | Purpose | Status |
|---|---|---|
| `register.php` | form → validate → hash → insert into `users` | **today** |
| `index.php` | landing page: what this is, one button | **today** |
| `login.php` | check password, start a session | next |
| `skills.php` | add / remove your offer and want skills | next |
| `matches.php` | run the matching algorithm | later |
| `requests.php` | accept or decline a swap | later |
| `messages.php` | simple chat | later |

---

## 4. Design decisions (locked, so we stop re-deciding)

- **Plain and readable.** Paper background, dark text, one green accent.
- **Serif headings, sans-serif body.** Reads like a document, not an app advert.
- **No gradients, no stock photos, no marketing language.**
- **The words are yours.** Short sentences, no "revolutionise your learning journey".
- One styling pass at the very end of the project — not before the backend works.

---

## 5. Target for today

- [x] Wipe the old build (backed up first)
- [x] Recreate the folder skeleton and `config/db.php`
- [ ] `users` table, typed by hand
- [ ] `register.php`, working end to end
- [ ] `index.php`, plain landing page with your own sentences
- [ ] Proof: register → row visible in phpMyAdmin

**Done means:** you can open the site, create an account, and show the record in MySQL.

---

## 6. What to say at the demo

> "The stack is XAMPP: Apache serving PHP 8.2, MySQL 8.4 as the database, connected
> through PDO. Registration is process 1.0 of my DFD. The form posts to PHP, which
> validates server-side, hashes the password with `password_hash()`, and inserts using
> a prepared statement. The password is never stored as plain text. My schema has five
> tables, built in dependency order, with foreign keys enforcing referential integrity."
