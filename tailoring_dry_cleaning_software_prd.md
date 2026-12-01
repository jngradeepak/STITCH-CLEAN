# STITCH & CLEAN
**Commercial Tailoring, Boutique & Dry Cleaning Management Platform**  
**PRODUCT REQUIREMENTS DOCUMENT (PRD)**

**Prepared for:** PurviNovaTech  
**Version:** 1.0  
**Date:** 1 December 2026  
**Product Model:** Local/Global Multi-Tenant SaaS + Self-Hosted Source-Code Edition

---

## Document Control

| Field | Details |
| :--- | :--- |
| **Product** | Stitch & Clean (working name; trademark and domain checks required) |
| **Document** | Product Requirements Document (PRD) |
| **Version** | 1.0 |
| **Primary Market** | Tailoring shops, designer boutiques, alteration studios, dry cleaners, and commercial laundries |
| **Initial Target Regions** | India (starting with Sirsa & Haryana local market) + Global SaaS & self-hosted buyers |
| **Product Owner** | PurviNovaTech |
| **Deployment Models** | Multi-tenant cloud SaaS and independently installable self-hosted edition |
| **Status** | Planning baseline; ready for local shop validation and MVP development |

---

## 1. Executive Summary

**Stitch & Clean** is an all-in-one order management, measurement tracking, garment tagging, workshop workflow, and billing platform built specifically for tailoring shops, boutiques, and dry cleaning businesses.

Traditional tailors and dry cleaners rely heavily on handwritten paper slips (*parchi*), physical measurement registers, and manual phone calls—leading to lost customer measurements, misplaced garments, missed delivery dates, and payment confusion. Stitch & Clean replaces manual paperwork with a fast, mobile-friendly digital counter, barcode/QR garment tags, karigar (worker) job tracking, and automated WhatsApp status updates.

### Product Vision
**Every Garment. Every Measurement. Every Order. Tracked from Counter to Delivery.**

### Business Objectives
1. Eliminate paper slips and manual measurement registers with fast 30-second order booking.
2. Prevent garment mix-ups using unique barcode/QR garment tags and pre-wash condition photos.
3. Give shop owners real-time visibility into pending orders, urgent deliveries, karigar workload, and daily cash/UPI collections.
4. Automate customer communication via WhatsApp receipts and "Order Ready for Pickup" alerts.
5. Offer the same core codebase as a recurring SaaS subscription (for local/global shops) and a self-hosted license.

---

## 2. Target Users and Use Cases

| User / Role | Primary Needs |
| :--- | :--- |
| **Shop Owner / Admin** | Manage branches, pricing, staff/karigars, daily revenue, pending balances, discounts, and business reports. |
| **Counter / Billing Staff** | Quickly book stitching or dry-clean orders, record measurements, inspect stains, print thermal receipts/tags, and collect payments. |
| **Master Tailor / Cutter** | View measurements, design notes, reference photos, fabric details, and assign cutting/stitching jobs to karigars. |
| **Karigar / Workshop Worker** | View assigned garments, update stitching or washing stage, and track piece-rate wages/commissions. |
| **Delivery / Pickup Boy** | Manage home pickup and doorstep delivery orders with payment collection status. |
| **Customer** | Receive digital receipt, track order status, get automated ready alerts, and view past bills. |
| **Platform Super Admin** | Manage SaaS tenants, subscription plans, billing, trial periods, and platform support. |

### Initial Customer Segment
Start with **independent tailors, ladies/gents boutiques, and local dry cleaning shops** (such as local shops in Sirsa and tier-2/tier-3 cities). Subsequent releases can add enterprise multi-branch laundry chains, uniform manufacturers, and hotel/hospital bulk laundry contracts.

---

## 3. Product Scope

### MVP — Required for First Usable Release
* Shop/Company registration, multi-tenant isolation, roles, and permissions.
* Customer directory with mobile number search and repeat-order history.
* Dynamic **Digital Measurement Book** (Shirt, Pant, Kurta, Suit, Blouse, Lehenga, etc.) + design reference photo upload.
* Unified **Order Booking (POS)** supporting Tailoring, Alteration, Dry Cleaning, Steam Press, and Combo orders.
* Pre-service **Garment Condition & Stain Check** with photo capture (for dry cleaning/alteration).
* Thermal Receipt Printing (2-inch / 3-inch) and **Barcode / QR Garment Tag** generation.
* Step-by-step **Workshop & Karigar Status Tracking** with piece-rate wage calculation.
* Payment tracking (Cash, UPI, Card, Split payments, Advance, Balance Due) with GST/Non-GST invoice toggle.
* WhatsApp click-to-send & API-ready notifications (Order Booked, Ready for Trial, Ready for Delivery).
* Essential dashboard and reports (Today's Deliveries, Overdue Orders, Daily Collection, Karigar Ledger).

### Post-MVP / Later Releases
* Offline-first PWA mode for shops with unstable internet connectivity.
* Customer self-service portal / public order tracking link via QR code on receipt.
* Home pickup & delivery route scheduling for dry cleaners.
* Fabric & accessory inventory management (buttons, lining, chemicals, packaging).
* Loyalty points, prepaid laundry packages/wallets, and bulk SMS/WhatsApp marketing campaigns.

---

## 4. Core Workflows

### 4.1 Tailoring / Boutique Order Lifecycle
1. Counter staff searches customer by phone number (or creates a new profile in seconds).
2. Staff selects garment type (e.g., *3-Piece Suit*, *Ladies Suit*, *Shirt & Pant*).
3. System loads customer's **saved measurements** (or allows entering new measurements + uploading design sketch/photo).
4. Staff enters fabric details, stitching rate, urgent/express fee, trial date, and delivery date.
5. System generates an **Order Number** and individual **Garment Tags**; thermal receipt is printed and shared via WhatsApp.
6. Master cutter cuts the fabric and assigns the job to a **Karigar** (with piece-rate wage recorded).
7. Karigar/Supervisor updates status: `Booked` → `Cutting` → `Stitching` → `Trial Ready` → `Finishing / Press` → `Ready`.
8. Customer receives an automated **"Order Ready"** alert, pays the remaining balance at pickup, and order is marked `Delivered`.

### 4.2 Dry Cleaning & Laundry Order Lifecycle
1. Counter staff selects customer and adds garments (e.g., *Coat*, *Saree*, *Blanket*, *Curtains*).
2. Staff records service type (*Dry Clean*, *Petrol Wash*, *Steam Press*, *Darning/Rafu*), brand/color, and **pre-existing stains or damage** with optional photo proof.
3. System prints **wash-proof barcode/QR garment tags** for each piece so items never get mixed in bulk processing.
4. Workshop processes items through stages: `Collected` → `Tagged & Sorted` → `Washing / Dry Cleaning` → `Stain Treatment` → `Steam Ironing` → `Packed / Ready`.
5. Customer receives ready notification, clears due balance, and collects garments.

### 4.3 Order & Garment Statuses

| Status | Meaning |
| :--- | :--- |
| **Booked** | Order created at counter; advance payment and instructions recorded. |
| **In Cutting / Sorting** | Fabric is at cutting table (tailoring) or garments are sorted/tagged (dry clean). |
| **In Process (Stitching / Wash)** | Assigned to karigar for stitching or in washing/dry-cleaning cycle. |
| **Trial Ready** | Garment is stitched for customer fitting/trial before final finishing. |
| **Finishing / Ironing** | Buttoning, hemming, stain check, steam pressing, and packaging. |
| **Ready for Delivery** | Completed and hung on rack (with Rack/Bin number); ready for customer pickup. |
| **Delivered** | Handed over to customer and full payment settled. |
| **Rework / Alteration** | Returned for fitting adjustment or re-cleaning. |
| **Cancelled** | Order cancelled with authorized reason and refund/adjustment log. |

---

## 5. Functional Requirements by Module

### 5.1 Tenant & Shop Setup
* Shop sign-up with business name, logo, address, phone, GSTIN (optional), currency (INR default, configurable), timezone, and invoice prefix.
* Multi-branch support under one business account.
* Configurable tax mode: **Non-GST (Estimate/Bill of Supply)** or **GST-compliant tax invoice**.
* Rack / Hanger location numbering so staff can quickly locate ready garments at pickup.

### 5.2 Customer & Digital Measurement Management
* Fast lookup by mobile number or customer name.
* Multiple measurement profiles per customer (e.g., for family members under one mobile number).
* Admin-configurable measurement templates (custom fields like *Length, Chest, Waist, Hip, Shoulder, Sleeve, Neck, Mohri*, etc. in inches or centimeters).
* Attach reference images (neck designs, blouse patterns, style inspirations) directly to the measurement or order item.
* Snapshot measurements onto the order item at booking time so future measurement updates do not alter past order records.

### 5.3 Service Catalog & Pricing
* Manage tailoring items and dry-cleaning services with base rates, urgent/express multipliers, and estimated turnaround days.
* Support add-on charges (e.g., *Lining/Astar, Pico/Fall, Heavy Embroidery, Urgent Delivery, Stain Removal*).

### 5.4 Order Booking (Counter POS) & Garment Tagging
* Single-screen fast order entry supporting mixed carts (e.g., 2 shirts for stitching + 1 blazer for dry cleaning in one bill).
* Generate unique **Order ID** (e.g., `ORD-1045`) and **Item Tag IDs** (e.g., `ORD-1045-1/3`, `ORD-1045-2/3`).
* Barcode/QR scan support on mobile camera or USB barcode scanner to instantly open an order and update its status.
* Record pre-existing defects/stains with timestamped photos to prevent false customer damage disputes.

### 5.5 Workshop, Karigar & Wage Management
* Assign individual order items to specific karigars/workers.
* Configure default piece-rate wages per garment type (e.g., ₹250 per shirt, ₹350 per pant) with manual override option.
* Track karigar pending tasks, completed pieces, advance payouts, and net payable balance.

### 5.6 Billing, Payments & Receipts
* Support Advance Payment, Partial Payment, Full Payment, and Discount (flat or percentage).
* Multiple payment modes: Cash, UPI/QR, Card, Bank Transfer.
* Print-ready layouts for **58mm / 80mm Thermal Printers**, **A5/A4 Invoices**, and **Garment Tag Stickers**.

### 5.7 WhatsApp & Notification Engine
* **One-Click WhatsApp Share (Zero API Cost Mode):** Opens WhatsApp/WhatsApp Business with pre-filled formatted bill summary, delivery date, and due balance.
* **Automated WhatsApp Business API / SMS Mode (Optional Add-on):** Automatically triggers messages on Order Creation, Trial Ready, Order Ready, and Payment Reminder.

### 5.8 Reports & Analytics
* **Daily Sales & Collection Report:** Cash vs. UPI breakdown, advance received, balance collected.
* **Delivery Schedule Report:** Orders due today, tomorrow, and overdue orders.
* **Workshop / Karigar Performance Report:** Pieces completed, pending workload, and wage ledger.
* **Service-Wise Revenue Report:** Tailoring vs. Dry Cleaning vs. Alteration revenue.

### 5.9 SaaS Subscriptions & Self-Hosted Licensing
* **SaaS Plans:** Monthly and annual plans with trial periods, shop/branch limits, order volume limits, and automated billing webhooks (Razorpay/Stripe).
* **Self-Hosted Edition:** Standalone license mode independent of central SaaS billing for single-shop or enterprise installations.

---

## 6. Roles and Access Control

| Role | Access Summary |
| :--- | :--- |
| **Super Admin** | Platform-level tenant, plan, billing, and system administration. |
| **Shop Owner** | Full access to shop settings, pricing, orders, karigar wages, financial reports, and deletions. |
| **Counter Manager / Staff** | Create customers/orders, record measurements, print bills/tags, collect payments, update delivery status. |
| **Master / Karigar** | View assigned tasks, measurements, and design photos; update work status (no access to shop revenue reports). |
| **Delivery Staff** | View assigned pickup/delivery orders, update delivery status, and log COD/UPI collection. |

Enforce server-side policies and tenant scoping (`shop_id` / `company_id`) across all queries, APIs, exports, and print views.

---

## 7. Proposed Database Schema

Recommended stack: **MySQL 8+** with strict multi-tenant isolation (`company_id` on all tenant tables).

### Core & Access
* `companies`: `id, name, slug, logo_path, phone, address, gstin, timezone, currency, invoice_prefix, status`
* `branches`: `id, company_id, name, address, phone, status`
* `users`: `id, name, email, phone, password, role_type, status`
* `company_users`: `id, company_id, branch_id, user_id, role_id, wage_type, status`

### Customers & Measurements
* `customers`: `id, company_id, name, phone, alternate_phone, email, address, notes, total_orders`
* `measurement_templates`: `id, company_id, garment_name, category, fields_json, is_active`
* `customer_measurements`: `id, company_id, customer_id, template_id, profile_label, measurements_json, notes, updated_at`

### Services & Catalog
* `service_categories`: `id, company_id, name, service_type (tailoring|dry_clean|alteration)`
* `services`: `id, company_id, category_id, name, base_price, urgent_price, default_karigar_wage, turnaround_days, status`

### Orders & Garment Tracking
* `orders`: `id, company_id, branch_id, customer_id, order_number, order_date, trial_date, delivery_date, is_urgent, subtotal, discount, tax_amount, total_amount, paid_amount, balance_amount, rack_location, status, created_by`
* `order_items`: `id, company_id, order_id, service_id, item_tag_code, garment_name, service_type, quantity, unit_price, addon_price, total_price, measurement_snapshot_json, color_brand, stain_notes, instructions, status`
* `order_item_photos`: `id, company_id, order_item_id, photo_type (design|fabric|stain_before|finished), file_path, uploaded_by`
* `order_status_logs`: `id, company_id, order_id, order_item_id, from_status, to_status, changed_by, notes, created_at`

### Karigar / Workshop & Wages
* `karigar_assignments`: `id, company_id, order_item_id, karigar_id, stage, wage_amount, status, assigned_at, completed_at`
* `karigar_payouts`: `id, company_id, karigar_id, amount, payment_mode, notes, paid_at, recorded_by`

### Payments & Invoices
* `payments`: `id, company_id, order_id, amount, payment_mode (cash|upi|card|bank), transaction_ref, payment_type (advance|balance|refund), received_by, paid_at`

### SaaS Billing
* `plans`: `id, name, price_inr, price_usd, billing_cycle, max_branches, max_monthly_orders, whatsapp_api_enabled`
* `subscriptions`: `id, company_id, plan_id, status, starts_at, ends_at`
* `saasp_payments`: `id, company_id, subscription_id, gateway (razorpay|stripe), transaction_id, amount, currency, status`

---

## 8. Suggested Technical Architecture (Laravel)

* **Framework:** Laravel 12 / 13 (Modular Monolith) + MySQL + Bootstrap 5 / Tailwind + Blade/AJAX (with REST API via Laravel Sanctum for mobile/PWA).
* **Modules:** `AuthTenant`, `Customers`, `Measurements`, `Catalog`, `OrdersPOS`, `GarmentTags`, `WorkshopKarigar`, `PaymentsBilling`, `WhatsAppNotifications`, `Reports`, `Subscriptions`.
* **Key Integrations & Packages:**
  * `spatie/laravel-permission` (Tenant-aware roles & permissions)
  * `picqer/php-barcode-generator` or `simplesoftwareio/simple-qrcode` (Garment tag barcodes & QR slips)
  * `barryvdh/laravel-dompdf` (Thermal 58mm/80mm & A4/A5 invoice PDFs)
  * `intervention/image` (Compress & store design/stain photos)
  * `maatwebsite/excel` (Sales & karigar ledger Excel exports)
  * **Razorpay + Stripe SDK** (Indian UPI/Card + Global SaaS payments)

---

## 9. Non-Functional & Hardware Compatibility Requirements

* **Speed at Counter:** Order booking screen must support keyboard navigation and auto-calculation so a 3-item order can be booked in under **30–45 seconds**.
* **Printer & Scanner Compatibility:** Works seamlessly with standard **58mm / 80mm USB & Bluetooth Thermal Printers**, standard barcode label printers, and mobile camera QR/barcode scanning.
* **Data Security & Tenant Isolation:** Strict `company_id` query scoping; Shop A cannot access Shop B's customers, measurements, or financial data.
* **Localization:** Support English and Hindi/Hinglish labels on customer receipts and WhatsApp messages.
* **Mobile Responsiveness:** Counter staff and karigars can operate smoothly on Android smartphones, tablets, or desktop PCs.

---

## 10. Development Roadmap (8-Week MVP Plan)

| Phase | Timeline | Deliverables |
| :--- | :--- | :--- |
| **1. Foundation** | Week 1 | Laravel setup, multi-tenant isolation, shop registration, roles, branch & settings setup. |
| **2. Customers & Measurements** | Week 2 | Customer CRUD, dynamic measurement templates, repeat-order measurement loader, design photo upload. |
| **3. Catalog & Order POS** | Weeks 3–4 | Service pricing, fast order booking screen, stain/condition logging, advance/balance calculation. |
| **4. Printing & Tagging** | Week 5 | Thermal receipt templates (58mm/80mm), barcode/QR garment tags, rack number assignment. |
| **5. Workshop & Karigar** | Week 6 | Status pipeline, barcode scan status update, karigar job assignment, and piece-rate wage ledger. |
| **6. WhatsApp & Reports** | Week 7 | Click-to-WhatsApp bill/ready alerts, daily sales, pending delivery, and karigar reports. |
| **7. SaaS Billing & QA** | Week 8 | Razorpay/Stripe subscriptions, trial limits, thermal printer testing, demo data, and deployment. |

---

## 11. Pricing & Go-To-Market Strategy (India + Global)

### Local India SaaS Pricing (Target: Sirsa, Haryana & Pan-India Shops)
* **Starter Plan — ₹499 / month** (or ₹4,999 / year): 1 Branch, up to 500 orders/month, Digital Measurements, Thermal Billing, Click-to-WhatsApp.
* **Growth Plan — ₹999 / month** (or ₹9,999 / year): Unlimited orders, Karigar Wage Ledger, Barcode Tagging, Stain Photos, Staff Logins.
* **Multi-Branch Pro — ₹1,999 / month**: Up to 3 Branches, Automated WhatsApp API integration, Advanced Analytics.

### One-Time / Self-Hosted Edition
* **Local Single-Shop Lifetime Setup:** ₹14,999 – ₹24,999 (includes installation, thermal printer setup, and staff training).
* **Global Self-Hosted Code License:** $59 (Regular) / $199 (Extended) for developers and agencies.

### Local Validation Plan (Sirsa Launch)
1. Visit **5 local businesses in Sirsa** (2 gents tailors, 2 ladies boutiques, and 1 dry cleaning shop).
2. Show a clickable demo on a laptop/tablet and validate thermal receipt layout and measurement fields.
3. Onboard **3 pilot shops** with a 30-day free trial in exchange for feedback and Google Business reviews for **PurviNovatech**.

---

## 12. Definition of Success (MVP Launch Readiness)
* A shop can register, configure garment types/measurements, and book a tailoring or dry-cleaning order in under 45 seconds.
* Thermal receipts and barcode/QR garment tags print cleanly without formatting issues.
* Garments can be tracked from booking through karigar assignment to ready-for-delivery and final payment.
* Shop owners can view accurate daily cash/UPI collections, pending balances, and overdue deliveries.
* Multi-tenant data isolation and role-based access pass automated and manual testing.

— **END OF DOCUMENT** —
```

Maine **Stitch & Clean** ka complete PRD taiyar kar diya hai, jismein tailoring measurements, dry-cleaning stain/tag tracking, karigar hisab, thermal printing, WhatsApp alerts, aur Sirsa/India + Global pricing model sabhi cover kiye gaye hain.

Aap is document ko seedha edit ya export kar sakte hain. Agle step mein aap kya chahenge—kya hum iska **Database Migration / Laravel Folder Structure** banayein, ya **Sirsa ke shops ke liye ek Sales Pitch / Demo Brochure** taiyar karein?