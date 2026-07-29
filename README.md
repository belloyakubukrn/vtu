# MYVTU — VTU Platform

PHP/MySQL VTU (Virtual Top-Up) platform with user dashboard, wallet funding, referrals, and admin panel.

## Project structure

```
my-new-VTU/
├── index.php              # Entry redirect (login / dashboard)
├── login.php              # User pages (public web root)
├── dashboard.php
├── admin/                 # Admin panel
├── assets/
│   ├── css/               # Stylesheets
│   ├── js/                # Frontend scripts
│   └── images/            # Static images
├── includes/              # Shared PHP helpers & layout partials
│   ├── user-helper.php
│   ├── header.php
│   ├── sidebar.php
│   └── …
├── config/
│   ├── database.php       # DB credentials
│   └── database.example.php
├── db.php                   # Loads config/database.php
├── storage/
│   └── logs/              # Application logs
└── database/              # SQL dumps / migrations
```

## Requirements

- PHP 7.4+ (8.x recommended) with **mysqli** extension
- MySQL 5.7+ or MariaDB
- Apache with `mod_rewrite` (optional, for `.htaccess` rules)

## Deployment (shared hosting)

1. Upload and extract the zip into `public_html` (or your domain folder).
2. Create a MySQL database on your host.
3. Import your database (export from local phpMyAdmin).
4. Copy `config/database.example.php` to `config/database.php` and set your host credentials.
5. Visit `https://yourdomain.com/` — register or log in.
6. Admin panel: `https://yourdomain.com/admin/`  
   Run `admin/install.php` once if no admin account exists.
7. Set PaymentPoint webhook URL to:  
   `https://yourdomain.com/paymentpoint-webhook.php`

## Local development (XAMPP)

1. Place project in `htdocs/my-new-VTU`.
2. Create database `myvtu` and import your SQL.
3. Edit `config/database.php` (default XAMPP: user `root`, empty password).
4. Open `http://localhost/my-new-VTU/`

## Security notes

- `config/`, `app/`, and `storage/` are blocked from direct browser access via `.htaccess`.
- Never commit `config/database.php` with production credentials.
- Change default admin password after install.

## License

Private project — all rights reserved.
