============================================================
 ONLINE CLOTHING SHOP MANAGEMENT SYSTEM  (StyleHub)
 PHP + MySQL + HTML + CSS + Bootstrap 5 + JavaScript
============================================================

REQUIREMENTS
  - XAMPP (PHP 8.0 or newer, Apache, MySQL/MariaDB)
  - Internet connection while browsing (Bootstrap is loaded from a CDN)

UPDATING FROM THE PREVIOUS VERSION (no database change!)
  Just replace the old clothing_shop folder in C:\xampp\htdocs\ with this one.
  The database is the same, so do NOT import database.sql again.

FRESH INSTALLATION (5 steps)
  1. Open XAMPP Control Panel and START "Apache" and "MySQL".
  2. Copy the folder "clothing_shop" into:   C:\xampp\htdocs\
  3. Open http://localhost/phpmyadmin  ->  click "Import"  ->  choose
     database.sql from this project  ->  click "Go".
     (This creates the database "clothing_shop", all 8 tables and sample data.)
  4. Open  http://localhost/clothing_shop/
  5. Log in with one of the demo accounts below.

DEMO ACCOUNTS (password for both:  password)
  Admin     ->  username: admin       password: password
  Customer  ->  username: customer1   password: password
  You can also create new customers from the Register page, and new
  admins from  Admin Panel -> Add Admin.

IF THE ADMIN LOGIN DOES NOT WORK
  Open  http://localhost/clothing_shop/reset_admin.php  once.
  It sets the admin password to  admin123.  Then DELETE reset_admin.php.

DATABASE SETTINGS
  File: config/db.php   (default XAMPP: user "root", empty password).
  If your MySQL root has a password, type it in $pass.

FEATURES
  Customer side
    - Register / login / logout (passwords stored with password_hash)
    - Browse products, search, filter by category, product details
    - Shopping cart (add, change quantity, remove, clear)
    - Checkout (delivery address + payment method), stock is reduced
    - My Orders: order details, order status, payment status, cancel pending orders
    - My Payments: payment history, "Pay now" for unpaid orders (demo payment)
    - My Reviews: edit/delete your reviews, write reviews for delivered items
    - Product reviews and star ratings (one review per product, can be edited)
  Admin side
    - Dashboard: totals, paid revenue, pending orders, recent orders, low stock
    - Products, Categories: add / edit / delete
    - Customers: list / delete
    - Orders: change status, open full order details
    - Payments: change payment status (Pending, Paid, Failed, Refunded)
    - Reviews: see all customer reviews and delete unwanted ones
    - Add Admin: create another admin account

DATABASE TABLES (match the ER diagram)
  users -> customers (1:1)         customers -> orders (1:many)
  categories -> products (1:many)  orders -> order_details (1:many)
  products -> order_details        orders -> payments (1:1)
  customers/products -> reviews
  All relations use FOREIGN KEYS.

NOTES
  - Prices are shown in Taka (৳). Change it in includes/functions.php (CURRENCY_SYMBOL).
  - The "phone" column is VARCHAR(20) instead of Int, so numbers that start
    with 0 (like 017...) are saved correctly.
  - Product pictures are emoji placeholders to keep the project simple.
  - "Pay now" is a demo payment: it marks the payment as Paid, no real money.

FOLDER STRUCTURE
  clothing_shop/
    index.php, product.php, cart.php, checkout.php, orders.php, order_view.php
    pay.php, payments.php, my_reviews.php
    login.php, register.php, logout.php, reset_admin.php
    database.sql, README.txt
    config/db.php
    includes/ (functions.php, header.php, footer.php)
    assets/css/style.css, assets/js/main.js
    admin/ (index, products, categories, customers, orders, payments, reviews, add_admin)
