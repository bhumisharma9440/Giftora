# Giftora – Online Gift Shop Management System

**Giftora** is a full-stack commercial-grade Online Gift Shop Management System developed as an academic **IWT (Internet and Web Technology)** project. It delivers two complete, database-driven experiences:

1. **Customer Shopping Storefront** – Cream, white & subtle lavender luxury gifting UI with search, filters, gift customization, wishlist, coupons, checkout, order tracking, and printable invoices.
2. **Admin Management Dashboard** – Secure role-based portal with Chart.js sales analytics, inventory/stock alerts, product & image uploads, order status management, coupons, reviews moderation, banners, and CSV sales reports.

---

## Technology Stack

- **Frontend:** HTML5, CSS3, JavaScript (ES6), Bootstrap 5.3, Font Awesome 6.5, Chart.js 4.4
- **Backend:** PHP 8.x (PDO with prepared statements, CSRF tokens, bcrypt `password_hash` / `password_verify`)
- **Database:** MySQL / MariaDB (16 normalized tables with foreign keys & indexes)
- **Local Server:** XAMPP (Apache + MySQL)

---

## Folder Structure

```text
giftora/
├── admin/                  # Secure Admin Portal (Dashboard, Products, Orders, Reports, etc.)
│   ├── includes/           # Admin header/sidebar & footer
│   ├── index.php           # KPIs & Chart.js analytics
│   ├── products.php        # Product list & quick stock updates
│   ├── product-form.php    # Add/Edit product + secure image upload
│   ├── categories.php      # Category CRUD
│   ├── orders.php          # Orders list & status filter
│   ├── order-view.php      # Order details, gift notes & status update
│   ├── customers.php       # Customer directory & account status
│   ├── coupons.php         # Coupon & discount manager
│   ├── reviews.php         # Review moderation
│   ├── banners.php         # Homepage banners & featured toggles
│   ├── reports.php         # Date-filtered sales reports + CSV export
│   └── login.php / logout.php
├── api/                    # AJAX & POST endpoints (cart_action.php, wishlist_action.php)
├── assets/
│   ├── css/                # style.css (Storefront) & admin.css (Admin)
│   ├── js/                 # main.js (AJAX cart, wishlist, live gift note preview)
│   └── images/products/    # 12 custom boutique SVG product visuals
├── config/                 # config.php & database.php (PDO singleton)
├── customer/               # Customer Auth & Account (login, register, forgot-password, profile, addresses, orders, order-details, invoice)
├── database/               # giftora.sql (Complete schema + realistic seed data)
├── includes/               # auth.php, functions.php, header.php, footer.php, product_card.php
├── uploads/products/       # Uploaded product images (JPG/PNG/WEBP/GIF)
├── index.php               # Homepage
├── shop.php                # Catalog with search, filters, sorting & pagination
├── product.php             # Product details, gift customization & reviews
├── cart.php                # Shopping bag & coupon calculator
├── wishlist.php            # Saved gift wishlist
├── checkout.php            # Shipping address, delivery date & COD/Online Demo payment
└── order-success.php       # Order confirmation screen
```

---

## XAMPP Installation Instructions

1. **Copy the Project Folder**
   Copy the entire `giftora` folder into your XAMPP `htdocs` directory:
   ```text
   C:\xampp\htdocs\giftora
   ```

2. **Start Apache & MySQL**
   Open **XAMPP Control Panel** and start **Apache** and **MySQL**.

3. **Import the MySQL Database**
   - Open [http://localhost/phpmyadmin](http://localhost/phpmyadmin) in your browser.
   - Click **Import** in the top navigation bar.
   - Choose `C:\xampp\htdocs\giftora\database\giftora.sql` and click **Import** (this automatically creates `giftora_db`, all 16 tables, foreign keys, and realistic sample data).

4. **Verify Database Configuration (Optional)**
   By default, `config/database.php` and `config/config.php` use standard XAMPP settings (`host: 127.0.0.1`, `user: root`, `password: ""`, `database: giftora_db`). Update `config/config.php` only if your MySQL credentials differ.

5. **Launch Giftora**
   - **Customer Storefront:** [http://localhost/giftora/](http://localhost/giftora/)
   - **Admin Dashboard:** [http://localhost/giftora/admin/login.php](http://localhost/giftora/admin/login.php)

---

## Demo Credentials

| Role | Email / Username | Password |
| :--- | :--- | :--- |
| **Admin** | `admin@giftora.com` (or `admin`) | `password` |
| **Customer** | `priya@example.com` | `password` |

> **Active Promo Codes:** `GIFTORA10` (10% off above ₹999), `FESTIVE20` (20% off above ₹2,499), `WELCOME250` (₹250 off above ₹1,200).

---

## Database Tables (16 Normalized Tables)

`users`, `admin`, `categories`, `products`, `product_images`, `cart`, `cart_items`, `wishlist`, `orders`, `order_items`, `payments`, `addresses`, `coupons`, `reviews`, `gift_customization`, and `banners`.

---

## Security Highlights

- **Prepared Statements (PDO)** across all SQL queries to prevent SQL injection.
- **Bcrypt Password Hashing** (`password_hash` / `password_verify`).
- **CSRF Tokens** validated on every state-changing POST & AJAX request.
- **Session Hardening & RBAC** (`session_regenerate_id`, strict `requireCustomerLogin()` and `requireAdminLogin()` guards).
- **MIME-Verified File Uploads** (`finfo`) restricting product uploads to safe image formats under 3 MB.
