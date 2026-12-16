# HELMET.ID

A PHP and MySQL storefront demo for the Programming for Business project. The storefront includes a product catalog, customer accounts, a session-based cart, simulated checkout, purchase history, and a separate admin area.

## Requirements

- PHP 8.1+ with PDO MySQL enabled
- MySQL or MariaDB
- Apache/XAMPP, or PHP's built-in development server

## Setup with XAMPP

1. Copy this folder into `C:\xampp\htdocs\helmet.id`.
2. Start Apache and MySQL from the XAMPP Control Panel.
3. Open phpMyAdmin at `http://localhost/phpmyadmin`.
4. Import `database/helmet_store.sql`. This creates the `helmet_store` database, sample products, variants, and a demo admin.
5. If your MySQL credentials differ from the defaults, set `HELMET_DB_HOST`, `HELMET_DB_NAME`, `HELMET_DB_USER`, and `HELMET_DB_PASS` in your web server environment. Defaults are `127.0.0.1`, `helmet_store`, `root`, and an empty password.
6. In `config/config.php`, set `BASE_URL` to `/helmet.id` when running from that XAMPP subfolder. Leave it empty when serving the project from the web root.
7. Visit `http://localhost/helmet.id`.

## Run with PHP's development server

From the project directory, run:

```powershell
php -S 127.0.0.1:8000
```

Set `HELMET_BASE_URL` to an empty string (the default), configure the database variables if needed, and open `http://127.0.0.1:8000`.

## Demo admin

- Email: `admin@helmet.id`
- Password: `HelmetDemo!2026`

The demo credentials are for local coursework demonstration only. Change the password hash in the database before exposing the application to a network.

Customers can register from the storefront. Admin access is separate at `/admin/login.php`.

## What the application does

- **Storefront:** home, product browsing, text search, category filtering, sorting, product details, size/color variants, and stock display.
- **Accounts:** customer registration and login; passwords are stored with PHP's password hashing API.
- **Cart:** session-based cart that remains available when a guest logs in in the same browser session.
- **Simulated checkout:** requires customer login, collects contact/address details, verifies and reserves variant stock inside a database transaction, and creates an order without taking payment or arranging delivery.
- **My Purchases:** shows a customer's own simulated orders, item details, address, and current status.
- **Admin:** separate login, product and variant CRUD, order status updates, dashboard counts, and simulated order-value summaries.
- **Security basics:** PDO prepared statements, output escaping, CSRF tokens for state-changing forms, role checks for admin pages, and regenerated session IDs after authentication.

## Important demo data notes

The sample products, prices, categories, variants, and stock are illustrative data for local testing, not verified HELMET.ID product specifications. Replace them with approved business information before any real use. The About Us page intentionally contains placeholders for facts that have not yet been provided.

This project is a learning/demo application, not a production commerce system. It does not process payments, calculate shipping, send notifications, or implement production-grade account recovery and order fulfilment.
