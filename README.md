# Stitch & Clean — Tailoring, Boutique & Dry Cleaning Management Platform

**Stitch & Clean** is a multi-tenant Laravel 13 SaaS and self-hosted management platform built for commercial tailors, designer boutiques, alteration studios, and dry cleaning / laundry businesses.

## Key Features
- **Multi-Tenant SaaS & Self-Hosted Mode:** Strict `company_id` isolation, branch support, and platform Super Admin console (`/admin/dashboard`).
- **30-Second Counter POS:** Mixed carts (Tailoring + Dry Cleaning + Alteration), walk-in or existing customer AJAX search, urgent/express pricing, GST & Non-GST billing, advance/split payments.
- **Digital Measurement Book:** Custom garment measurement templates, multiple profiles per phone number, reference photo compression, and immutable order-time snapshots.
- **Barcode & QR Garment Tags:** Piece-level Code-128 barcodes & QR codes (`ORD-1001-1/2`) with workshop scan updates (`/workshop`) and API tag lookup (`GET /api/v1/tags/lookup`).
- **Workshop & Karigar Wages:** Unified assignment board, barcode stage updates, strict Monthly vs. Per-Piece wage modes, absent-day salary deductions, advance payouts, and staff self-service `My Salary / Wages` statements.
- **Unified Delivery & Order Desk:** Single-list order management with staff/rider assignment, role-scoped views, live action logs, and three-dot (`⋮`) action menus for status updates and balance collection.
- **Thermal & PDF Receipts:** Print-ready 58mm / 80mm thermal receipts and A4 / A5 DomPDF invoices with shop logo.
- **WhatsApp Alerts:** Zero-cost English Click-to-WhatsApp links on order pages plus automated WhatsApp Cloud API mode on Pro plans.
- **Subscriptions & Gateways:** Verified Razorpay Checkout, Stripe Checkout, and HMAC-verified webhooks.
- **Reports & Excel Exports:** Daily Cash/UPI/Card/Bank collections, delivery schedule (today/tomorrow/overdue), service-wise revenue, and `.xlsx` exports.
- **Browser Web Installer:** 3-step `/install` setup wizard for cPanel/shared hosting and VPS deployments.

## Server Requirements
- PHP `>= 8.3` (`pdo`, `pdo_mysql` or `pdo_sqlite`, `mbstring`, `openssl`, `gd`, `xml`, `ctype`, `json`, `fileinfo`, `bcmath`)
- MySQL 8+ / MariaDB 10.4+ (or SQLite for single-file local setups)
- Node.js 20+ & Composer 2 (only required when rebuilding assets or modifying dependencies)

## Quick Installation

### Option A: Browser Web Installer (Shared Hosting / cPanel)
1. Upload the project and point your domain document root to the `public/` directory.
2. Ensure `storage/`, `bootstrap/cache/`, and `.env` are writable.
3. Open `https://your-domain.com/install` in your browser and follow the 3-step wizard.

### Option B: CLI Installation
```bash
composer install --no-dev --optimize-autoloader
cp .env.example .env
php artisan key:generate
php artisan migrate --force
php artisan db:seed --class=DemoDataSeeder --force
php artisan storage:link
touch storage/installed
```

## Demo Credentials (When `DemoDataSeeder` is Run)
- **Super Admin:** `admin@stitchclean.com` / `Password123`
- **Shop Owner:** `owner@stitchclean.com` / `Password123`
- **Counter Staff:** `counter@stitchclean.com` / `Password123`
- **Master Karigar:** `karigar@stitchclean.com` / `Password123`

## Documentation
Open `docs/index.html` in any browser for complete setup, Razorpay/Stripe, WhatsApp API, thermal printer, and API endpoint documentation.
