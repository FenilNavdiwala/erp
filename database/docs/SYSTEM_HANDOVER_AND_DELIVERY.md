# Kranti Engineers — Workshop Inventory & Motor Repair ERP
## Client Handover & System Delivery Document

**Client Organization:** Kranti Engineers  
**System Delivered:** Workshop Inventory & Motor Repair ERP  
**Release Version:** 1.0.0 Production Ready  
**Delivery Date:** October 2026  
**Document Classification:** Confidential & Client Proprietary  

---

## Table of Contents
1. [Project Executive Summary](#1-project-executive-summary)
2. [Module Completeness & Acceptance Matrix](#2-module-completeness--acceptance-matrix)
3. [Technology Architecture & Stack](#3-technology-architecture--stack)
4. [Deployment & Server Environment Specifications](#4-deployment--server-environment-specifications)
5. [Default User Credentials & Security Handover](#5-default-user-credentials--security-handover)
6. [Data Backup, Recovery & Disaster Management](#6-data-backup-recovery--disaster-management)
7. [System Maintenance & Housekeeping](#7-system-maintenance--housekeeping)
8. [Sign-Off & Handover Acceptance](#8-sign-off--handover-acceptance)

---

## 1. Project Executive Summary

The custom Workshop Inventory & Motor Repair ERP system was engineered specifically for **Kranti Engineers** to digitize end-to-end motor repair operations, automate copper wire weight calculations, enforce stage-by-stage quality assurance, and provide real-time material traceability from motor arrival to client dispatch.

### Key Delivered Capabilities:
- Unified web application accessible across workshop workstations, testing bays, and management offices.
- Granular decimal-precision weight ledger for expensive raw materials like Copper Enamelled Wires (SWG 16 to SWG 36).
- Integrated Barcode / QR label generation for motors, job cards, and storage bins.
- Strict Role-Based Access Control (RBAC) ensuring data integrity across 7 organizational roles.
- End-to-end audit logging for all critical transactions, stock movements, and test certifications.

---

## 2. Module Completeness & Acceptance Matrix

All modules identified in the initial project specifications have been implemented, tested, and verified:

| Module Ref | Module Name | Scope & Capabilities Delivered | Verification Status |
| :---: | :--- | :--- | :---: |
| **M1** | **Authentication & Security** | Session auth + Sanctum API tokens, password encryption (Bcrypt/Argon2), role checks, session timeout. | ✅ Accepted |
| **M2** | **Executive Dashboard** | Live KPI counters (Total Active Motors, Pending Rewinding, Testing Bay, Low Stock Items, Ready for Dispatch). | ✅ Accepted |
| **M3** | **User Management** | Create, edit, activate/deactivate staff accounts; role assignment; password reset. | ✅ Accepted |
| **M4** | **Role & Permissions** | Fine-grained permissions across 7 discrete workshop tiers (Admin, Management, Supervisor, Storekeeper, Technician, Testing, Dispatch). | ✅ Accepted |
| **M5** | **Customer Master** | Complete customer database with GSTIN, contacts, billing/shipping addresses, repair history. | ✅ Accepted |
| **M6** | **Supplier Master** | Vendor records for raw copper suppliers, varnishes, insulation, bearings. | ✅ Accepted |
| **M7** | **Workshop Location Master** | Workshop racks, testing bays, storage shelves, workbench designations. | ✅ Accepted |
| **M8** | **Process & Milestone Master** | Configurable process steps: Dismantling, Stripping, Rewinding, Varnishing, Baking, Assembly. | ✅ Accepted |
| **M9** | **Reason Master** | Reason codes for stock write-offs, variance, scrap generation, and rework loops. | ✅ Accepted |
| **M10** | **Motor Master** | Technical specification database: HP, KW, RPM, Frame, Voltage, Phase, Poles, Application. | ✅ Accepted |
| **M11** | **Material Master** | Item catalog with unit of measures (kg, gm, nos, mtr), reorder thresholds, pricing. | ✅ Accepted |
| **M12** | **Copper Wire Master** | Dedicated gauge specifications (SWG), tare spool calculations, net weight logic. | ✅ Accepted |
| **M13** | **Barcode & QR Generation** | Printable tags for motors, bins, job cards; scan-ready across all transactions. | ✅ Accepted |
| **M14** | **Motor Inward Receipt** | Customer motor entry, initial damage diagnosis, accessories intake, auto barcode generation. | ✅ Accepted |
| **M15** | **Material Inward** | Vendor purchase inward, spool weight deduction, batch tracking, stock ledger entry. | ✅ Accepted |
| **M16** | **Job Card Processing** | Central repair dossier tracking labor, assigned technician, timeline, rewinding specs. | ✅ Accepted |
| **M17** | **Motor Status & Stage Move** | Stage progression from bay to bay with timestamp and technician accountability. | ✅ Accepted |
| **M18** | **Material Issue to Job** | Store to WIP transfer, deduction from store balance, automatic job costing. | ✅ Accepted |
| **M19** | **Material Return & Scrap** | Leftover wire return, net consumption reconciliation, scrap copper recording. | ✅ Accepted |
| **M20** | **Quality Testing Bay** | Electrical & mechanical test entries: Megger (IR), HV, resistance, no-load current, RPM, vibration. | ✅ Accepted |
| **M21** | **Finished Stock Management** | Verification of tested motors, packaging checklist, finished rack allocation. | ✅ Accepted |
| **M22** | **Dispatch & Gate Pass** | Delivery Challan generation, customer pickup verification, gate pass printing. | ✅ Accepted |
| **M23** | **Stock Reconciliation** | Physical vs. System book quantity reconciliation, discrepancy approval workflow. | ✅ Accepted |
| **M24** | **Reporting & Analytics** | Consumption reports, turnaround times (TAT), pending job alerts, customer repair ledgers. | ✅ Accepted |
| **M25** | **Audit Trail** | System-wide audit log tracking every user action, IP, timestamp, and data change. | ✅ Accepted |

---

## 3. Technology Architecture & Stack

- **Backend Framework:** Laravel 12.x (Modern PHP 8.2+)
- **Database Engine:** MySQL 8.0+ / MariaDB 10.4+
- **API Architecture:** Laravel Sanctum (Stateful session authentication + Token-based REST API)
- **Frontend Layer:** Responsive Blade Templates, CSS3, JavaScript, Vite asset bundler
- **Security Protocols:** CSRF token verification on all POST/PUT/DELETE forms, SQL parameter binding via Eloquent ORM, XSS output escaping

```
┌────────────────────────────────────────────────────────┐
│                   Client Browser / Devices             │
│        (PC / Workshop Laptops / Barcode Scanners)      │
└───────────────────────────┬────────────────────────────┘
                            │ HTTPS / HTTP
                            ▼
┌────────────────────────────────────────────────────────┐
│             Web Server (Apache / Nginx)                │
└───────────────────────────┬────────────────────────────┘
                            │
                            ▼
┌────────────────────────────────────────────────────────┐
│             Laravel 12 Application Core               │
│  ├── Routes (Web & API)                                │
│  ├── Middleware (Auth, Role, CSRF, AuditLog)           │
│  ├── Controllers & Services (Motors, Inventory, Jobs)  │
│  └── Eloquent Models & Business Rules                  │
└───────────────────────────┬────────────────────────────┘
                            │
                            ▼
┌────────────────────────────────────────────────────────┐
│                Database (MySQL / MariaDB)              │
│    - Master Tables, Transaction Logs, Inventory Ledger │
└────────────────────────────────────────────────────────┘
```

---

## 4. Deployment & Server Environment Specifications

### Minimum Hardware Recommendations (Workshop Local Server / Cloud VM)
- **Processor:** Quad-Core 2.4 GHz or higher (Intel Core i5 / AMD Ryzen 5 or Cloud vCPU equivalent)
- **Memory (RAM):** 8 GB RAM (16 GB recommended if serving 20+ simultaneous workshop users)
- **Storage:** 120 GB SSD with high I/O throughput (NVMe preferred for database performance)
- **Network:** 100 Mbps / Gigabit Local Area Network (LAN) for workshop terminals

### Software Prerequisites
- **Operating System:** Windows Server / Ubuntu Linux 22.04 LTS / Windows 10/11 with XAMPP
- **Web Server:** Apache 2.4+ (with `mod_rewrite` enabled) or Nginx
- **PHP Version:** PHP 8.2 or PHP 8.3
  - *Required PHP Extensions:* `pdo_mysql`, `mbstring`, `openssl`, `tokenizer`, `xml`, `ctype`, `json`, `bcmath`, `fileinfo`, `gd`, `zip`
- **Database:** MySQL 8.0+ / MariaDB 10.4+

### Application Environment File (`.env`) Checklist
Ensure the following keys are populated in your production `.env`:
```ini
APP_NAME="Kranti Engineers ERP"
APP_ENV=production
APP_DEBUG=false
APP_URL=http://your-server-ip-or-domain

DB_CONNECTION=mysql
DB_HOST=127.0.0.1
DB_PORT=3306
DB_DATABASE=erp_db
DB_USERNAME=your_db_user
DB_PASSWORD=your_secure_db_password

SESSION_DRIVER=database
QUEUE_CONNECTION=database
```

---

## 5. Default User Credentials & Security Handover

> [!WARNING]
> The accounts below are seeded defaults for testing and commissioning. **The System Administrator must immediately change all default passwords upon final deployment.**

| Role | Email Address | Default Password | Primary Function |
| :--- | :--- | :--- | :--- |
| **System Admin** | `admin@krantierp.com` | `admin123` | Full administrative control |
| **Management** | `management@krantierp.com` | `admin123` | Executive oversight & reports |
| **Supervisor** | `supervisor@krantierp.com` | `admin123` | Workshop floor supervisor |
| **Storekeeper** | `storekeeper@krantierp.com` | `admin123` | Material & motor storekeeper |
| **Technician** | `technician@krantierp.com` | `admin123` | Lead rewinding technician |
| **Testing** | `testing@krantierp.com` | `admin123` | Testing bay inspector |
| **Dispatch** | `dispatch@krantierp.com` | `admin123` | Gate pass & dispatch officer |

### Recommended Handover Security Tasks:
1. Log in with `admin@krantierp.com` and change password via **Profile Settings**.
2. Create real staff user accounts with unique corporate or personal email addresses.
3. Deactivate or rename the seeded demonstration accounts.
4. Keep database credentials in `.env` secure and restrict file permissions.

---

## 6. Data Backup, Recovery & Disaster Management

### Daily Automated Database Backup Procedure
It is strongly recommended to schedule daily backups of the MySQL database:

#### Option A: Windows PowerShell / Task Scheduler Backup Script
Create a backup batch script (`backup_erp.bat`):
```bat
@echo off
set TIMESTAMP=%date:~10,4%%date:~4,2%%date:~7,2%_%time:~0,2%%time:~3,2%
set BACKUP_DIR=C:\ERP_Backups
if not exist "%BACKUP_DIR%" mkdir "%BACKUP_DIR%"
"C:\xampp\mysql\bin\mysqldump.exe" -u root -p[PASSWORD] erp_db > "%BACKUP_DIR%\erp_backup_%TIMESTAMP%.sql"
```

#### Option B: Linux Cron Job
```bash
0 22 * * * /usr/bin/mysqldump -u erp_user -p'secret' erp_db | gzip > /var/backups/erp/erp_$(date +\%F).sql.gz
```

### Recovery Procedure:
To restore database from backup:
```bash
mysql -u root -p erp_db < backup_file.sql
```

---

## 7. System Maintenance & Housekeeping

Run standard Laravel optimization commands periodically or after configuration changes:
```powershell
# Clear and optimize configuration cache
php artisan config:cache

# Clear and optimize route cache
php artisan route:cache

# Clear and optimize view cache
php artisan view:cache

# Clear application logs if they exceed storage thresholds
php artisan log:clear
```

---

## 8. Sign-Off & Handover Acceptance

By signing below, both parties acknowledge the successful delivery, installation, demonstration, and functional acceptance of the **Kranti Engineers Workshop Inventory & Motor Repair ERP system (v1.0)**.

### For Client (Kranti Engineers):
- **Authorized Representative:** __________________________________
- **Designation / Title:** __________________________________
- **Signature:** __________________________________
- **Date:** ______ / ______ / 2026

### For Development & Delivery Team:
- **Project Lead:** __________________________________
- **Designation / Title:** __________________________________
- **Signature:** __________________________________
- **Date:** ______ / ______ / 2026

---
*Document Ref: KE-ERP-DELIVERY-2026-V1*
