# ⚡ Mini CRM — Client & Order Management System

A lightweight, dark-themed **Mini CRM** web application built with **PHP 8+, MySQL (PDO)**, and modern responsive CSS. Designed for agencies, freelancers, and online stores to manage clients, track orders, monitor payments, and calculate balances due.

## ✨ Features

* **Live KPI Dashboard:** Displays active orders, total revenue, collected payments, and remaining balance due.
* **Full CRUD Operations:** Create, view, edit, and delete client/order records.
* **Search & Status Filtering:** Quickly filter by client name, phone, city, service, or order status (`Pending`, `In Progress`, `Completed`, `Cancelled`).
* **Secure Database Layer:** Uses **PDO with prepared statements** to protect against SQL injection and proper output escaping against XSS.
* **Responsive Dark UI:** Clean, distraction-free interface optimized for both desktop and mobile screens.

## 🚀 Quick Start

1. **Import the database:** Import `database.sql` into MySQL / phpMyAdmin.
2. **Configure connection:** Update credentials in `db.php` if needed.
3. **Run locally:**
   ```bash
   php -S localhost:8000
