# 🏍️ Online Bike Rental Management System

A full-featured **Online Bike Rental Portal** built with **PHP 8.2** and **Cloudflare D1 (Serverless Edge SQLite Database)**, containerized with **Docker**, and optimized for **Render Cloud hosting** (with internal port 10000 reverse proxy fixes).

---

## 🚀 Live Deployment & Links

| Service | Route / URL | Purpose |
| :--- | :--- | :--- |
| **Customer Portal** | `https://bike-rental-sys-demo.onrender.com/` | Browse bikes, book rentals, reviews |
| **Admin Panel** | `https://bike-rental-sys-demo.onrender.com/admin/index.php` | Manage vehicles, brands, bookings, pages |
| **Admin Direct Route** | `https://bike-rental-sys-demo.onrender.com/admin/login.php` | Direct file routing to bypass proxy redirect |
| **1-Click D1 Health & Installer** | `https://bike-rental-sys-demo.onrender.com/db_setup.php` | Visual Cloudflare D1 health check & schema importer |

---

## 🔑 Default Login Credentials

### 1. Administrator Account
- **URL**: `/admin/index.php` (or `/admin/login.php`)
- **Username**: `admin`
- **Password**: `Test@12345`

### 2. Demo Customer Account
- **URL**: `/index.php` (Header -> **Login / Register** -> **Customer Login**)
- **Email**: `test@gmail.com`
- **Password**: `Test@12345`

---

## ☁️ Cloudflare D1 Environment Variables (Render Setup)

In **Render Dashboard → Environment**, remove old Aiven MySQL variables and set these **Cloudflare D1** variables:

| Key | Value |
| :--- | :--- |
| `DB_DRIVER` | `d1` |
| `CF_ACCOUNT_ID` | Your Cloudflare Account ID |
| `CF_D1_DATABASE_ID` | Your Cloudflare D1 Database UUID (`bike rental system`) |
| `CF_API_TOKEN` | Your Cloudflare API Token with D1 Edit permission |

> Note: Legacy MySQL / Aiven fallback remains supported automatically if `CF_API_TOKEN` is omitted and `DB_SERVER` / `DB_PORT` are provided.

---

## 🏍️ Authentic Indian Bikes Fleet (10 Models)

| ID | Brand | Bike Model | Rate / Day | Fuel | Seats | Specs & Features |
| :-: | :--- | :--- | :--- | :--- | :-: | :--- |
| **1** | **Royal Enfield** | Classic 350 | ₹900 | Petrol | 2 | 349cc J-Series, Thump, Dual ABS |
| **2** | **Yamaha** | YZF R15 V4 | ₹850 | Petrol | 2 | 155cc Liquid Cooled VVA, Slipper Clutch |
| **3** | **KTM** | Duke 390 | ₹1,200 | Petrol | 2 | 398cc Corner Rocket, WP Apex, Supermoto ABS |
| **4** | **Bajaj** | Pulsar NS200 | ₹600 | Petrol | 2 | 199.5cc Triple Spark 4V, Streetfighter |
| **5** | **TVS** | Apache RTR 160 4V | ₹500 | Petrol | 2 | Race-Tuned Fi, Ride Modes, GTT |
| **6** | **Honda** | CB350 Hness | ₹800 | Petrol | 2 | 348cc Retro Cruiser, HSTC Traction Control |
| **7** | **Hero** | Splendor Plus XTEC | ₹350 | Petrol | 2 | 70+ kmpl Ultra-Mileage, Digital Console |
| **8** | **Suzuki** | Gixxer SF 250 | ₹750 | Petrol | 2 | 249cc SOCS Oil Cooling, Sports Touring |
| **9** | **Jawa** | 42 Bobber | ₹950 | Petrol | 1 | 334cc Custom Bobber, Floating Single Seat |
| **10** | **Kawasaki** | Ninja 300 | ₹1,400 | Petrol | 2 | Parallel Twin Cylinder, Assist Slipper Clutch |

---

## 🐳 Docker & Render Proxy Configuration

- **`Dockerfile`**: PHP 8.2 + Apache with `mysqli`, `pdo_mysql`, `gd`, `zip`, `mod_rewrite`, `headers`.
- **`start.sh`**: Dynamic `$PORT` listener + `UseCanonicalName Off` & `UseCanonicalPhysicalPort Off` (prevents `:10000` port leaks behind Render reverse proxy).
- **`includes/d1.php`**: Drop-in `D1PDO` & `D1PDOStatement` adapter communicating with Cloudflare D1 over HTTPS REST API.
- **`sqlfile/bikerental_d1.sql`**: Complete Cloudflare D1 (SQLite) schema and seed dump for all 10 tables.
