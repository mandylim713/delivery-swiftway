# Swift-Way Logistics

**Domain:** `swift-waylogistics.online`  
**Admin Console:** `/admin/login.php`  
**Public Tracking API:** `/api/track.php?tn=SWL202600001`  
**Health Check:** `/health.php`

## Features
- **Live Shipment Tracking Portal** — Real-time status strip with live pulse indicator, 5-stage milestone stepper, current checkpoint banner, shipment specs, full scan timeline, shareable tracking links (`/?tn=...`), and printable electronic waybills (`/print-receipt.php?tn=...`).
- **Admin Operations Console** — Full KPI dashboard with fleet status distribution, quick search, multi-filter shipments list, CSV export, shipment creation (auto or custom tracking #), live checkpoint scan logger with one-click presets & status sync, and live database-backed Site & Brand Settings.
- **Railway & Docker Ready** — Includes `Dockerfile`, `docker-entrypoint.sh`, `railway.json`, and automatic MySQL schema bootstrap + sample shipment seeding on first connection.

## Environment Variables (Railway)
Attach a **MySQL** service in Railway. The app automatically reads:
- `MYSQL_URL` (or `MYSQLHOST`, `MYSQLPORT`, `MYSQLUSER`, `MYSQLPASSWORD`, `MYSQLDATABASE`)
- Optional: `ADMIN_DEFAULT_PASSWORD` (defaults to `admin123` on first boot; change immediately in Admin → Site & Settings → Password)

## Default Admin Login
- **Username:** `admin`
- **Password:** `admin123` *(change immediately after first login)*
