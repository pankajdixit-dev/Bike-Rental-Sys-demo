# 🏍️ Online Bike Rental Management System

A full-featured **Online Bike Rental Portal** built with **PHP 8.2 & MySQL**, fully containerized with **Docker**, optimized for **Render Cloud hosting** (with internal port 10000 reverse proxy fixes), and seamlessly integrated with **Aiven Cloud MySQL (SSL enforced)**.

---

## 🚀 Live Deployment & Links

| Service | Route / URL | Purpose |
| :--- | :--- | :--- |
| **Customer Portal** | `https://<YOUR-RENDER-APP>.onrender.com/` | Browse bikes, book rentals, reviews |
| **Admin Panel** | `https://<YOUR-RENDER-APP>.onrender.com/admin/index.php` | Manage vehicles, brands, bookings, pages |
| **Admin Direct Route** | `https://<YOUR-RENDER-APP>.onrender.com/admin/login.php` | Direct file routing to bypass proxy redirect |
| **1-Click DB Installer** | `https://<YOUR-RENDER-APP>.onrender.com/db_setup.php` | Visual Aiven MySQL health check & schema importer |

---

## 🔑 Default Login Credentials

### 1. Administrator Account
- **URL**: `/admin/index.php` (or `/admin/login.php`)
- **Username**: `admin`
- **Password**: `Test@12345`

### 2. Demo Customer Account
- **URL**: `/index.php` (Click **Login / Register**)
- **Email**: `test@gmail.com`
- **Password**: `Test@12345`

---

## 🏍️ Authentic Indian Bikes Fleet (10 Models)

All car models have been completely removed and replaced with authentic, popular Indian bikes:

| ID | Brand | Bike Model | Rate / Day | Fuel | Seats | Specs & Features |
| :-: | :--- | :--- | :--- | :--- | :-: | :--- |
| **1** | **Royal Enfield** | Classic 350 | ₹900 | Petrol | 2 | 349cc J-Series, Thump, Dual ABS |
| **2** | **Yamaha** | YZF R15 V4 | ₹850 | Petrol | 2 | 155cc Liquid Cooled VVA, Slipper Clutch |
| **3** | **KTM** | Duke 390 | ₹1,200 | Petrol | 2 | 398cc Corner Rocket, WP Apex, Supermoto ABS |
| **4** | **Bajaj** | Pulsar NS200 | ₹600 | Petrol | 2 | 199.5cc Triple Spark 4V, Streetfighter |
| **5** | **TVS** | Apache RTR 160 4V | ₹500 | Petrol | 2 | Race-Tuned Fi, Ride Modes, GTT |
| **6** | **Honda** | CB350 H'ness | ₹800 | Petrol | 2 | 348cc Retro Cruiser, HSTC Traction Control |
| **7** | **Hero** | Splendor Plus XTEC | ₹350 | Petrol | 2 | 70+ kmpl Ultra-Mileage, Digital Console |
| **8** | **Suzuki** | Gixxer SF 250 | ₹750 | Petrol | 2 | 249cc SOCS Oil Cooling, Sports Touring |
| **9** | **Jawa** | 42 Bobber | ₹950 | Petrol | 1 | 334cc Custom Bobber, Floating Single Seat |
| **10** | **Kawasaki** | Ninja 300 | ₹1,400 | Petrol | 2 | Parallel Twin Cylinder, Assist Slipper Clutch |

> **Note**: Real high-resolution photos for all 10 bikes are included in `admin/img/vehicleimages/` with automatic fallback rendering.

---

## ⚙️ Aiven Cloud MySQL Environment Variables

Configure these environment variables in your Render Web Service dashboard (or use the included `render.yaml`):

| Variable Name | Required | Example Value | Description |
| :--- | :---: | :--- | :--- |
| `DB_SERVER` | **Yes** | `mysql-xxxx-project.aivencloud.com` | Aiven Cloud MySQL Hostname |
| `DB_PORT` | **Yes** | `26284` | Aiven 5-digit custom port |
| `DB_USERNAME` | **Yes** | `avnadmin` | Aiven database username |
| `DB_PASSWORD` | **Yes** | `AVNS_xxxxxxxxxxxx` | Aiven database password |
| `DB_NAME` | **Yes** | `bikerental` | Target MySQL database name |
| `DB_SSL` | **Yes** | `true` | Enables TLS/SSL (`MYSQLI_CLIENT_SSL`) |
| `BASE_URL` | Optional | `https://<YOUR-APP>.onrender.com` | Custom application base URL |

---

## 🛠️ Step-by-Step Render Deployment Guide

### Method A: Deploy via GitHub (Recommended)
1. Push this repository to your GitHub account:
   ```bash
   git remote add origin https://github.com/pankajdixit-dev/Bike-Rental-Sys-demo.git
   git branch -M main
   git push -u origin main
   ```
2. Log into [Render Dashboard](https://dashboard.render.com).
3. Click **New +** -> **Web Service**.
4. Connect your GitHub repository: `Bike-Rental-Sys-demo`.
5. Select **Docker** environment (Render will automatically detect the `Dockerfile`).
6. Set the **Instance Type** to **Free**.
7. In the **Environment Variables** section, add your Aiven credentials:
   - `DB_SERVER`
   - `DB_PORT`
   - `DB_USERNAME`
   - `DB_PASSWORD`
   - `DB_NAME`: `bikerental`
   - `DB_SSL`: `true`
8. Click **Create Web Service**.

### Method B: Blueprint Deployment (`render.yaml`)
1. In Render Dashboard, click **Blueprints** -> **New Blueprint Instance**.
2. Connect this repository; Render will automatically parse `render.yaml`.
3. Fill in the missing environment variables when prompted.

---

## 🗄️ 1-Click Database Setup on Aiven Cloud

Once your Render web service is live:
1. Open the URL: `https://<YOUR-APP>.onrender.com/db_setup.php`
2. The page will immediately perform an SSL health check against your Aiven MySQL cluster.
3. Click the green button **"Import Database to Aiven Cloud"**.
4. The system will safely parse `bikerental.sql`, create all 10 tables, and seed the default admin account.
5. Once complete, click **"Open Admin Panel"** to log in!

---

## 🛡️ Critical Architecture & Reverse Proxy Fixes

### 1. Render Reverse Proxy & Port 10000 Leak Prevention
- Render terminates TLS at its load balancer and proxies traffic to Apache listening on dynamic internal port `$PORT` (default `:10000`).
- Without optimization, Apache's `mod_dir` would issue 301 redirects containing the internal port (e.g. `https://your-app.onrender.com:10000/admin/`).
- **Fixes Applied**:
  * Apache configured with `UseCanonicalName Off` and `UseCanonicalPhysicalPort Off`.
  * `DirectorySlash Off` with custom port-stripping rewrite rules in `.htaccess`.
  * Direct file routing (`admin/index.php` and `admin/login.php`) prevents directory redirect loops.

### 2. Aiven Cloud MySQL SSL & 5-Digit Port Support
- Aiven MySQL strictly enforces `require_secure_transport=ON`.
- Both **PDO** and **MySQLi** database drivers are initialized with SSL support (`MYSQLI_CLIENT_SSL` and `PDO::MYSQL_ATTR_SSL_VERIFY_SERVER_CERT => false`).
- Full support for 5-digit custom ports (e.g. `26284`).

### 3. PHP 8.2 Compatibility
- Class properties in database drivers are initialized inside `__construct()` to prevent PHP 8.x constant expression fatal errors.
- Added null-safe query checks (`$qry && $qry instanceof mysqli_result`) and `SafePDODummy` fallback to gracefully handle uninitialized databases.
- Updated session checks to `empty($_SESSION['...'])` to eliminate PHP 8.1+ `strlen(null)` deprecation warnings.

---

## 📁 Project Structure

```
├── admin/                      # Admin panel management scripts
│   ├── index.php               # Admin login page
│   ├── login.php               # Direct file routing alias for admin login
│   ├── dashboard.php           # Admin analytics & control center
│   └── includes/config.php     # Admin database configuration wrapper
├── assets/                     # Frontend stylesheets, JS plugins, and images
├── includes/                   # Customer portal templates & core config
│   ├── config.php              # Aiven SSL & PHP 8.x database connector
│   ├── header.php              # Navigation & session bar
│   ├── footer.php              # Footer links (with direct admin route)
│   └── login.php               # Customer authentication modal handler
├── sqlfile/                    # Database schema dump
│   └── bikerental.sql          # Core tables & initial seed data
├── .htaccess                   # HTTPS & port-stripping Apache rules
├── db_setup.php                # 1-Click Aiven Cloud visual DB installer
├── Dockerfile                  # PHP 8.2 Apache production container
├── render.yaml                 # Render Blueprint deployment definition
├── start.sh                    # Dynamic port binding & Apache startup script
└── README.md                   # Complete documentation
```

---

## 📜 License & Credits
- Original source template: Online Bike Rental Portal.
- Cloud deployment and Aiven SSL architecture by Antigravity.
