# Seed Trade System

A PHP/MySQL full-stack seed trading application with separate Admin, Seller, Buyer and Visitor entry points. The project also includes a Java-based seed-search service with a PHP fallback.

## Main modules

- **Visitor:** browse and search the seed catalogue.
- **Buyer:** account, profile, seller details and checkout/order pages.
- **Seller:** seller dashboard and seed listing management.
- **Admin:** dashboard, users, sellers, seeds, categories, orders, procurement, payouts and reports.
- **Search:** PHP search fallback; optional Java HTTP search service.

## Technology stack

- PHP 8.x
- MySQL / MariaDB
- HTML, CSS, JavaScript
- Java (optional seed-search service)
- Bootstrap and bundled frontend libraries

## Requirements

- PHP 8.1 or later (PHP 8.2 was used in the supplied database dump)
- MySQL 8.x or MariaDB 10.4+
- PHP `mysqli` extension
- Apache/Nginx or a local stack such as XAMPP
- Java 11+ only if you want to run the optional Java search service

## Local setup (XAMPP)

1. Copy the project folder into `C:/xampp/htdocs/`.
2. Start Apache and MySQL from the XAMPP Control Panel.
3. Open phpMyAdmin and create a database named `food_website`.
4. Import `db/food_website.sql`. This is a **schema-only** dump: it creates the tables but does not contain personal accounts, orders, contacts or sample user data.
5. Copy `config.example.php` to `config.local.php` in the project root.
6. Update the database host, username, password and database name in `config.local.php`. Do not commit `config.local.php`.
7. Open `http://localhost/Seed-Management-System/` (use the actual folder name you copied).
8. Select the Admin option and open the first-admin setup page at `admin/create-admin.php`. Create the first admin with a valid email and a strong password of at least 10 characters.
9. After creating the first admin, the setup page blocks further account creation. For additional protection, delete or rename `admin/create-admin.php` on the deployed server.
10. Use the Admin panel to create categories, sellers and seed listings. Then test buyer registration, seller registration, catalogue browsing and checkout.

> The database name remains `food_website` for compatibility with the existing application queries and SQL schema. It can be renamed later as a separate database migration.

## Optional Java seed-search service

The application has a PHP fallback, so the site can still perform seed search without the Java service. To compile the Java source:

```bash
mkdir build
javac -d build assets/java/seedsearch/*.java
java -cp build seedsearch.SeedSearchServer 8099
```

Run the Java service in a separate terminal while testing the integrated search. The Java service listens on port `8099`.

## Repository hygiene

- `config.local.php` contains local database credentials and is ignored by Git.
- Runtime logs, compiled `.class` files, editor settings and local Git history are excluded.
- The SQL dump has been made schema-only to avoid publishing user/contact/order records.
- Large media files that are not referenced by the application have been removed. Media referenced by pages has been retained.

## Important testing note

PHP syntax checks, Java compilation and JavaScript syntax checks have been run on this cleaned source. These checks do **not** prove that every workflow works end-to-end. Database-backed testing still needs to be performed with a configured MySQL/MariaDB instance and a browser. In particular, verify registration/login, role permissions, seed CRUD, cart/checkout, order status changes, procurement and payouts before using this as a live service.

## Project structure

```text
admin/          Admin pages and shared backend classes
api/            Customer APIs and Java-search integration
assets/         Images, stylesheets, scripts, fonts and media
buyer/          Buyer pages
db/             Database schema and legacy migration
seller/         Seller pages
index.php       Welcome page
role-select.php Role selection
main.php        Public seed catalogue
config.example.php
README.md
```
