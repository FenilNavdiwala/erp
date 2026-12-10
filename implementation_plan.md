# Kranti Engineers — Workshop Inventory & Motor Repair ERP
## Complete UI & API Implementation Plan

---

> [!IMPORTANT]
> **Source of Truth:** [Kranti_Engineers_Workshop_Inventory_ERP_Requirements.docx](file:///f:/xampp/htdocs/erp/Kranti_Engineers_Workshop_Inventory_ERP_Requirements.docx)
> **Tech Stack:** Laravel 12 (PHP 8.2+), MySQL, Sanctum API Auth, Blade Views, Vite

---

## Table of Contents

1. [Project Overview & Existing State](#1-project-overview--existing-state)
2. [Identified Modules & Features](#2-identified-modules--features)
3. [User Roles & Permissions](#3-user-roles--permissions)
4. [Database Schema Plan](#4-database-schema-plan)
5. [UI Plan — All Screens](#5-ui-plan--all-screens)
6. [API Plan — All Endpoints](#6-api-plan--all-endpoints)
7. [Dependency & Flow Diagram](#7-dependency--flow-diagram)
8. [Development Phases](#8-development-phases)
9. [Testing Checklist](#9-testing-checklist)
10. [Open Questions & Ambiguities](#10-open-questions--ambiguities)

---

## 1. Project Overview & Existing State

### Current Codebase
| Item | Detail |
|---|---|
| Framework | Laravel 12.x |
| PHP | ^8.2 |
| Auth | Laravel Sanctum (API tokens) |
| Database | MySQL (`erp_db`) via XAMPP |
| Frontend | Blade templates + Vite |
| Existing Models | `User` (default Laravel) |
| Existing Migrations | `users`, `password_reset_tokens`, `sessions`, `cache`, `jobs`, `personal_access_tokens` |
| Existing Routes | Default welcome page (`GET /`) + Sanctum user route (`GET /api/user`) |
| Layout Files | `header.blade.php`, `footer.blade.php` (both empty) |
| Controllers | Base `Controller.php` only |

### System Purpose
A barcode-driven Workshop Inventory & Motor Repair ERP to manage:
- Motor receipt, tracking, and dispatch
- Copper wire & material inventory (weight-based, decimal precision)
- Job cards linking motors to materials, processes, testing, and dispatch
- Complete audit trail of all transactions

---

## 2. Identified Modules & Features

| # | Module | Description | Req. Section |
|---|--------|-------------|--------------|
| M1 | **Authentication & Authorization** | Login, logout, role-based access, Sanctum tokens | §20, §21 |
| M2 | **Dashboard** | Management overview with KPIs, counts, alerts | §19 |
| M3 | **User Management** | CRUD users, assign roles, activate/deactivate | §6 (User Master) |
| M4 | **Role & Permission Management** | Define roles, assign permissions | §20 |
| M5 | **Customer Master** | CRUD customer records | §6 |
| M6 | **Supplier Master** | CRUD supplier records | §6 |
| M7 | **Location Master** | CRUD workshop locations | §6 |
| M8 | **Process Master** | Define workshop process stages | §6 |
| M9 | **Reason Master** | Controlled reasons for adjustments/exceptions | §6 |
| M10 | **Motor Master** | Motor permanent identity & technical details | §6 |
| M11 | **Material Master** | Material definitions with categories, units, reorder levels | §6 |
| M12 | **Copper Master** | Copper SWG/gauge definitions | §6, §11 |
| M13 | **Barcode / QR** | Generation, printing, scanning for motors & materials | §7 |
| M14 | **Motor Inward** | Receive motor, create barcode, create Job Card | §8 |
| M15 | **Material Inward** | Receive materials/copper into store stock | §10 |
| M16 | **Job Card** | Central repair record per motor | §9 |
| M17 | **Motor Status & Location Movement** | Track motor through workshop stages | §14 |
| M18 | **Material Issue** | Issue material from store to a job/motor | §12 |
| M19 | **Material Return** | Return unused material to store | §13 |
| M20 | **Testing** | Enter test results, pass/fail/rework | §15 |
| M21 | **Finished Stock** | Scan motor into finished motor store | §16 |
| M22 | **Dispatch** | Scan and dispatch motor to customer | §16 |
| M23 | **Stock Reconciliation** | Daily closing, physical vs. software comparison | §17 |
| M24 | **Reports** | Motor, material, consumption, pending, dispatch reports | §18 |
| M25 | **Audit Trail** | Log all transactions, changes, user actions | §21 |
| M26 | **Stock Adjustment** | Authorized corrections with reason & approval | §10, §26 |

---

## 3. User Roles & Permissions

### Roles (from §20)

| Role | Code | Description |
|------|------|-------------|
| System Administrator | `admin` | Full access: master data, users, permissions, system settings |
| Management | `management` | View dashboards, reports; limited/no transaction editing |
| Supervisor | `supervisor` | Approve job stages, stock adjustments, rework, final inspection |
| Storekeeper | `storekeeper` | Motor/material inward, issue, return, stock view, barcode ops |
| Technician | `technician` | View assigned jobs, update work progress, record consumption |
| Testing User | `testing` | Enter test results and pass/fail decisions |
| Dispatch User | `dispatch` | View ready motors and record dispatch |

### Permission Matrix

| Permission | Admin | Mgmt | Super | Store | Tech | Test | Disp |
|---|:---:|:---:|:---:|:---:|:---:|:---:|:---:|
| **Dashboard — Full View** | ✅ | ✅ | ✅ | — | — | — | — |
| **Dashboard — Limited View** | — | — | — | ✅ | ✅ | ✅ | ✅ |
| **User Management** | ✅ | — | — | — | — | — | — |
| **Role Management** | ✅ | — | — | — | — | — | — |
| **Customer Master CRUD** | ✅ | — | ✅ | ✅ | — | — | — |
| **Supplier Master CRUD** | ✅ | — | ✅ | ✅ | — | — | — |
| **Location Master CRUD** | ✅ | — | ✅ | — | — | — | — |
| **Process Master CRUD** | ✅ | — | ✅ | — | — | — | — |
| **Reason Master CRUD** | ✅ | — | ✅ | — | — | — | — |
| **Motor Master CRUD** | ✅ | — | ✅ | ✅ | — | — | — |
| **Material Master CRUD** | ✅ | — | ✅ | ✅ | — | — | — |
| **Copper Master CRUD** | ✅ | — | ✅ | ✅ | — | — | — |
| **Motor Inward** | ✅ | — | ✅ | ✅ | — | — | — |
| **Material Inward** | ✅ | — | ✅ | ✅ | — | — | — |
| **Job Card — Create** | ✅ | — | ✅ | ✅ | — | — | — |
| **Job Card — View** | ✅ | ✅ | ✅ | ✅ | ✅ | ✅ | ✅ |
| **Job Card — Update Work** | ✅ | — | ✅ | — | ✅ | — | — |
| **Motor Status Update** | ✅ | — | ✅ | ✅ | ✅ | ✅ | — |
| **Motor Location Update** | ✅ | — | ✅ | ✅ | ✅ | — | — |
| **Material Issue** | ✅ | — | ✅ | ✅ | — | — | — |
| **Material Return** | ✅ | — | ✅ | ✅ | ✅ | — | — |
| **Testing — Enter Results** | ✅ | — | ✅ | — | — | ✅ | — |
| **Finished Stock — Scan In** | ✅ | — | ✅ | ✅ | — | ✅ | — |
| **Dispatch** | ✅ | — | ✅ | — | — | — | ✅ |
| **Stock Reconciliation** | ✅ | — | ✅ | ✅ | — | — | — |
| **Stock Adjustment** | ✅ | — | ✅ | — | — | — | — |
| **Reports — View** | ✅ | ✅ | ✅ | ✅ | — | — | — |
| **Audit Trail — View** | ✅ | ✅ | ✅ | — | — | — | — |
| **Barcode — Reprint** | ✅ | — | ✅ | ✅ | — | — | — |
| **Override Stock Limit** | ✅ | — | ✅ | — | — | — | — |

---

## 4. Database Schema Plan

### Entity-Relationship Summary

```mermaid
erDiagram
    USERS ||--o{ ROLES : has
    ROLES ||--o{ PERMISSIONS : contains
    CUSTOMERS ||--o{ MOTORS : owns
    MOTORS ||--|| JOB_CARDS : has
    MOTORS ||--o{ MOTOR_MOVEMENTS : tracks
    JOB_CARDS ||--o{ PROCESS_ACTIVITIES : contains
    JOB_CARDS ||--o{ STOCK_TRANSACTIONS : links
    JOB_CARDS ||--o{ TEST_RECORDS : has
    JOB_CARDS ||--o| DISPATCHES : has
    MATERIALS ||--o{ MATERIAL_LOTS : batches
    MATERIAL_LOTS ||--o{ STOCK_TRANSACTIONS : involves
    LOCATIONS }o--o{ MOTORS : stores
    LOCATIONS }o--o{ MATERIAL_LOTS : stores
    USERS ||--o{ AUDIT_LOGS : creates
```

### Tables

#### `roles`
| Column | Type | Constraints | Notes |
|--------|------|-------------|-------|
| id | BIGINT UNSIGNED | PK, AI | |
| name | VARCHAR(50) | UNIQUE, NOT NULL | e.g., "admin", "storekeeper" |
| display_name | VARCHAR(100) | NOT NULL | e.g., "System Administrator" |
| description | TEXT | NULLABLE | |
| is_active | BOOLEAN | DEFAULT true | |
| created_at | TIMESTAMP | | |
| updated_at | TIMESTAMP | | |

#### `permissions`
| Column | Type | Constraints | Notes |
|--------|------|-------------|-------|
| id | BIGINT UNSIGNED | PK, AI | |
| name | VARCHAR(100) | UNIQUE, NOT NULL | e.g., "motor.inward.create" |
| display_name | VARCHAR(150) | NOT NULL | |
| module | VARCHAR(50) | NOT NULL | Group permissions by module |
| created_at | TIMESTAMP | | |
| updated_at | TIMESTAMP | | |

#### `role_permission` (pivot)
| Column | Type | Constraints |
|--------|------|-------------|
| role_id | BIGINT UNSIGNED | FK → roles.id |
| permission_id | BIGINT UNSIGNED | FK → permissions.id |
| | | UNIQUE(role_id, permission_id) |

#### `users` (extend existing)
| Column | Type | Constraints | Notes |
|--------|------|-------------|-------|
| id | BIGINT UNSIGNED | PK, AI | Existing |
| name | VARCHAR(255) | NOT NULL | Existing |
| email | VARCHAR(255) | UNIQUE, NOT NULL | Existing |
| password | VARCHAR(255) | NOT NULL | Existing |
| role_id | BIGINT UNSIGNED | FK → roles.id, NOT NULL | **Add** |
| is_active | BOOLEAN | DEFAULT true | **Add** |
| phone | VARCHAR(20) | NULLABLE | **Add** |
| email_verified_at | TIMESTAMP | NULLABLE | Existing |
| remember_token | VARCHAR(100) | NULLABLE | Existing |
| created_at | TIMESTAMP | | Existing |
| updated_at | TIMESTAMP | | Existing |

#### `customers`
| Column | Type | Constraints | Notes |
|--------|------|-------------|-------|
| id | BIGINT UNSIGNED | PK, AI | |
| code | VARCHAR(20) | UNIQUE, NOT NULL | Auto-generated: CUST-0001 |
| name | VARCHAR(255) | NOT NULL | |
| address | TEXT | NULLABLE | |
| city | VARCHAR(100) | NULLABLE | |
| state | VARCHAR(100) | NULLABLE | |
| pincode | VARCHAR(10) | NULLABLE | |
| contact_person | VARCHAR(255) | NULLABLE | |
| phone | VARCHAR(20) | NULLABLE | |
| email | VARCHAR(255) | NULLABLE | |
| gst_number | VARCHAR(20) | NULLABLE | |
| is_active | BOOLEAN | DEFAULT true | |
| created_by | BIGINT UNSIGNED | FK → users.id | |
| created_at | TIMESTAMP | | |
| updated_at | TIMESTAMP | | |

#### `suppliers`
| Column | Type | Constraints | Notes |
|--------|------|-------------|-------|
| id | BIGINT UNSIGNED | PK, AI | |
| code | VARCHAR(20) | UNIQUE, NOT NULL | Auto-generated: SUP-0001 |
| name | VARCHAR(255) | NOT NULL | |
| address | TEXT | NULLABLE | |
| city | VARCHAR(100) | NULLABLE | |
| state | VARCHAR(100) | NULLABLE | |
| pincode | VARCHAR(10) | NULLABLE | |
| contact_person | VARCHAR(255) | NULLABLE | |
| phone | VARCHAR(20) | NULLABLE | |
| email | VARCHAR(255) | NULLABLE | |
| gst_number | VARCHAR(20) | NULLABLE | |
| is_active | BOOLEAN | DEFAULT true | |
| created_by | BIGINT UNSIGNED | FK → users.id | |
| created_at | TIMESTAMP | | |
| updated_at | TIMESTAMP | | |

#### `locations`
| Column | Type | Constraints | Notes |
|--------|------|-------------|-------|
| id | BIGINT UNSIGNED | PK, AI | |
| code | VARCHAR(20) | UNIQUE, NOT NULL | e.g., LOC-STORE, LOC-WS01 |
| name | VARCHAR(100) | NOT NULL | e.g., "Main Store", "Workshop Bay 1" |
| description | TEXT | NULLABLE | |
| is_active | BOOLEAN | DEFAULT true | |
| created_by | BIGINT UNSIGNED | FK → users.id | |
| created_at | TIMESTAMP | | |
| updated_at | TIMESTAMP | | |

#### `processes`
| Column | Type | Constraints | Notes |
|--------|------|-------------|-------|
| id | BIGINT UNSIGNED | PK, AI | |
| name | VARCHAR(100) | UNIQUE, NOT NULL | e.g., "Inspection", "Rewinding" |
| sequence_order | INT | NOT NULL | Display/workflow order |
| is_active | BOOLEAN | DEFAULT true | |
| created_by | BIGINT UNSIGNED | FK → users.id | |
| created_at | TIMESTAMP | | |
| updated_at | TIMESTAMP | | |

#### `reasons`
| Column | Type | Constraints | Notes |
|--------|------|-------------|-------|
| id | BIGINT UNSIGNED | PK, AI | |
| type | ENUM | NOT NULL | 'adjustment', 'scrap', 'return', 'rework', 'cancellation', 'correction' |
| description | VARCHAR(255) | NOT NULL | |
| is_active | BOOLEAN | DEFAULT true | |
| created_by | BIGINT UNSIGNED | FK → users.id | |
| created_at | TIMESTAMP | | |
| updated_at | TIMESTAMP | | |

#### `materials`
| Column | Type | Constraints | Notes |
|--------|------|-------------|-------|
| id | BIGINT UNSIGNED | PK, AI | |
| code | VARCHAR(30) | UNIQUE, NOT NULL | Auto-generated: MAT-0001 |
| name | VARCHAR(255) | NOT NULL | |
| category | ENUM | NOT NULL | 'copper', 'insulation', 'bearing', 'sleeve', 'varnish', 'consumable', 'other' |
| unit | VARCHAR(20) | NOT NULL | 'kg', 'pcs', 'ltr', 'mtr', etc. |
| swg_gauge | VARCHAR(20) | NULLABLE | Only for copper category |
| diameter | DECIMAL(8,3) | NULLABLE | Only for copper, mm |
| min_stock_level | DECIMAL(12,3) | DEFAULT 0 | |
| max_stock_level | DECIMAL(12,3) | NULLABLE | |
| reorder_level | DECIMAL(12,3) | DEFAULT 0 | |
| description | TEXT | NULLABLE | |
| is_active | BOOLEAN | DEFAULT true | |
| created_by | BIGINT UNSIGNED | FK → users.id | |
| created_at | TIMESTAMP | | |
| updated_at | TIMESTAMP | | |

#### `material_lots`
| Column | Type | Constraints | Notes |
|--------|------|-------------|-------|
| id | BIGINT UNSIGNED | PK, AI | |
| material_id | BIGINT UNSIGNED | FK → materials.id | |
| lot_number | VARCHAR(50) | UNIQUE, NOT NULL | Auto: LOT-2026-000001 |
| barcode | VARCHAR(100) | UNIQUE, NOT NULL | |
| supplier_id | BIGINT UNSIGNED | FK → suppliers.id, NULLABLE | |
| purchase_reference | VARCHAR(100) | NULLABLE | Inward doc ref |
| opening_weight | DECIMAL(12,3) | NOT NULL | Initial quantity received |
| current_weight | DECIMAL(12,3) | NOT NULL | Live balance |
| location_id | BIGINT UNSIGNED | FK → locations.id, NULLABLE | |
| inward_date | DATETIME | NOT NULL | System-generated |
| is_active | BOOLEAN | DEFAULT true | |
| received_by | BIGINT UNSIGNED | FK → users.id | |
| created_at | TIMESTAMP | | |
| updated_at | TIMESTAMP | | |

#### `motors`
| Column | Type | Constraints | Notes |
|--------|------|-------------|-------|
| id | BIGINT UNSIGNED | PK, AI | |
| motor_id | VARCHAR(30) | UNIQUE, NOT NULL | MTR-2026-000125 |
| barcode | VARCHAR(100) | UNIQUE, NOT NULL | |
| customer_id | BIGINT UNSIGNED | FK → customers.id | |
| customer_serial_no | VARCHAR(100) | NULLABLE | Customer's own serial |
| make | VARCHAR(100) | NOT NULL | e.g., Siemens |
| model | VARCHAR(100) | NULLABLE | |
| rating_kw | DECIMAL(10,2) | NULLABLE | kW rating |
| rating_hp | DECIMAL(10,2) | NULLABLE | HP rating |
| rpm | INT | NULLABLE | |
| voltage | VARCHAR(20) | NULLABLE | e.g., "415 V" |
| current_rating | VARCHAR(20) | NULLABLE | |
| frame_size | VARCHAR(30) | NULLABLE | e.g., "280M" |
| job_type | ENUM | NOT NULL | 'rewinding', 'repair', 'overhaul' |
| complaint | TEXT | NOT NULL | Customer complaint |
| status | ENUM | NOT NULL | See status list below |
| location_id | BIGINT UNSIGNED | FK → locations.id, NULLABLE | Current physical location |
| received_date | DATETIME | NOT NULL | System-generated |
| received_by | BIGINT UNSIGNED | FK → users.id | |
| photos | JSON | NULLABLE | Array of photo file paths |
| is_active | BOOLEAN | DEFAULT true | Soft-active flag |
| created_at | TIMESTAMP | | |
| updated_at | TIMESTAMP | | |

**Motor Status ENUM values:** `RECEIVED`, `INSPECTION`, `DISMANTLING`, `REWINDING`, `MECHANICAL_REPAIR`, `MACHINING`, `BALANCING`, `VARNISHING_VPI`, `TESTING`, `REWORK`, `FINISHED`, `READY_FOR_DISPATCH`, `DISPATCHED`, `CANCELLED`

#### `job_cards`
| Column | Type | Constraints | Notes |
|--------|------|-------------|-------|
| id | BIGINT UNSIGNED | PK, AI | |
| job_id | VARCHAR(30) | UNIQUE, NOT NULL | JOB-2026-000125 |
| motor_id | BIGINT UNSIGNED | FK → motors.id, UNIQUE | One-to-one |
| initial_condition | TEXT | NULLABLE | |
| inspection_remarks | TEXT | NULLABLE | |
| dismantling_date | DATETIME | NULLABLE | |
| dismantling_technician_id | BIGINT UNSIGNED | FK → users.id, NULLABLE | |
| dismantling_observations | TEXT | NULLABLE | |
| winding_details | TEXT | NULLABLE | Wire SWG, turns, coils, etc. |
| mechanical_work | TEXT | NULLABLE | Bearings, shaft, etc. |
| final_inspection_remarks | TEXT | NULLABLE | |
| final_inspection_by | BIGINT UNSIGNED | FK → users.id, NULLABLE | Supervisor |
| final_inspection_date | DATETIME | NULLABLE | |
| status | ENUM | NOT NULL | 'open', 'in_progress', 'completed', 'closed', 'cancelled' |
| cancellation_reason_id | BIGINT UNSIGNED | FK → reasons.id, NULLABLE | |
| cancellation_remarks | TEXT | NULLABLE | |
| created_by | BIGINT UNSIGNED | FK → users.id | |
| closed_at | DATETIME | NULLABLE | |
| created_at | TIMESTAMP | | |
| updated_at | TIMESTAMP | | |

#### `motor_movements`
| Column | Type | Constraints | Notes |
|--------|------|-------------|-------|
| id | BIGINT UNSIGNED | PK, AI | |
| motor_id | BIGINT UNSIGNED | FK → motors.id | |
| from_status | VARCHAR(30) | NULLABLE | |
| to_status | VARCHAR(30) | NOT NULL | |
| from_location_id | BIGINT UNSIGNED | FK → locations.id, NULLABLE | |
| to_location_id | BIGINT UNSIGNED | FK → locations.id, NULLABLE | |
| remarks | TEXT | NULLABLE | |
| reason_id | BIGINT UNSIGNED | FK → reasons.id, NULLABLE | For corrections |
| moved_by | BIGINT UNSIGNED | FK → users.id | |
| moved_at | DATETIME | NOT NULL | System-generated |
| created_at | TIMESTAMP | | |

#### `stock_transactions`
| Column | Type | Constraints | Notes |
|--------|------|-------------|-------|
| id | BIGINT UNSIGNED | PK, AI | |
| transaction_id | VARCHAR(30) | UNIQUE, NOT NULL | TXN-2026-000001 |
| type | ENUM | NOT NULL | 'inward', 'issue', 'return', 'adjustment', 'scrap' |
| material_lot_id | BIGINT UNSIGNED | FK → material_lots.id | |
| material_id | BIGINT UNSIGNED | FK → materials.id | Denormalized for queries |
| motor_id | BIGINT UNSIGNED | FK → motors.id, NULLABLE | Required for issue/return |
| job_card_id | BIGINT UNSIGNED | FK → job_cards.id, NULLABLE | Required for issue/return |
| quantity | DECIMAL(12,3) | NOT NULL | Positive for inward/return, negative for issue/scrap |
| balance_after | DECIMAL(12,3) | NOT NULL | Lot balance after transaction |
| reference_document | VARCHAR(100) | NULLABLE | Purchase order, challan, etc. |
| reason_id | BIGINT UNSIGNED | FK → reasons.id, NULLABLE | For adjustments |
| remarks | TEXT | NULLABLE | |
| is_override | BOOLEAN | DEFAULT false | Stock limit override |
| approved_by | BIGINT UNSIGNED | FK → users.id, NULLABLE | For adjustments |
| performed_by | BIGINT UNSIGNED | FK → users.id, NOT NULL | |
| transaction_date | DATETIME | NOT NULL | System-generated |
| is_cancelled | BOOLEAN | DEFAULT false | Soft cancel, never delete |
| cancelled_by | BIGINT UNSIGNED | FK → users.id, NULLABLE | |
| cancelled_at | DATETIME | NULLABLE | |
| cancellation_reason | TEXT | NULLABLE | |
| created_at | TIMESTAMP | | |
| updated_at | TIMESTAMP | | |

#### `process_activities`
| Column | Type | Constraints | Notes |
|--------|------|-------------|-------|
| id | BIGINT UNSIGNED | PK, AI | |
| job_card_id | BIGINT UNSIGNED | FK → job_cards.id | |
| process_id | BIGINT UNSIGNED | FK → processes.id | |
| technician_id | BIGINT UNSIGNED | FK → users.id, NULLABLE | |
| started_at | DATETIME | NULLABLE | |
| completed_at | DATETIME | NULLABLE | |
| status | ENUM | NOT NULL | 'pending', 'in_progress', 'completed', 'skipped' |
| remarks | TEXT | NULLABLE | |
| created_by | BIGINT UNSIGNED | FK → users.id | |
| created_at | TIMESTAMP | | |
| updated_at | TIMESTAMP | | |

#### `test_records`
| Column | Type | Constraints | Notes |
|--------|------|-------------|-------|
| id | BIGINT UNSIGNED | PK, AI | |
| job_card_id | BIGINT UNSIGNED | FK → job_cards.id | |
| motor_id | BIGINT UNSIGNED | FK → motors.id | |
| insulation_resistance | VARCHAR(50) | NULLABLE | |
| winding_resistance | VARCHAR(50) | NULLABLE | |
| no_load_current | VARCHAR(50) | NULLABLE | |
| voltage | VARCHAR(50) | NULLABLE | |
| current_phase_balance | VARCHAR(50) | NULLABLE | |
| rpm | VARCHAR(50) | NULLABLE | |
| vibration | VARCHAR(50) | NULLABLE | |
| temperature | VARCHAR(50) | NULLABLE | |
| high_voltage_test | VARCHAR(50) | NULLABLE | |
| remarks | TEXT | NULLABLE | |
| result | ENUM | NOT NULL | 'pass', 'fail', 'rework' |
| tested_by | BIGINT UNSIGNED | FK → users.id | |
| tested_at | DATETIME | NOT NULL | System-generated |
| created_at | TIMESTAMP | | |
| updated_at | TIMESTAMP | | |

#### `dispatches`
| Column | Type | Constraints | Notes |
|--------|------|-------------|-------|
| id | BIGINT UNSIGNED | PK, AI | |
| dispatch_id | VARCHAR(30) | UNIQUE, NOT NULL | DIS-2026-000001 |
| motor_id | BIGINT UNSIGNED | FK → motors.id, UNIQUE | Prevent duplicate dispatch |
| job_card_id | BIGINT UNSIGNED | FK → job_cards.id | |
| customer_id | BIGINT UNSIGNED | FK → customers.id | |
| challan_number | VARCHAR(50) | NULLABLE | |
| transporter | VARCHAR(255) | NULLABLE | |
| vehicle_number | VARCHAR(30) | NULLABLE | |
| remarks | TEXT | NULLABLE | |
| dispatched_by | BIGINT UNSIGNED | FK → users.id | |
| dispatched_at | DATETIME | NOT NULL | System-generated |
| created_at | TIMESTAMP | | |
| updated_at | TIMESTAMP | | |

#### `stock_reconciliations`
| Column | Type | Constraints | Notes |
|--------|------|-------------|-------|
| id | BIGINT UNSIGNED | PK, AI | |
| reconciliation_date | DATE | NOT NULL | |
| status | ENUM | DEFAULT 'draft' | 'draft', 'completed', 'approved' |
| remarks | TEXT | NULLABLE | |
| performed_by | BIGINT UNSIGNED | FK → users.id | |
| approved_by | BIGINT UNSIGNED | FK → users.id, NULLABLE | |
| approved_at | DATETIME | NULLABLE | |
| created_at | TIMESTAMP | | |
| updated_at | TIMESTAMP | | |

#### `stock_reconciliation_items`
| Column | Type | Constraints | Notes |
|--------|------|-------------|-------|
| id | BIGINT UNSIGNED | PK, AI | |
| reconciliation_id | BIGINT UNSIGNED | FK → stock_reconciliations.id | |
| material_lot_id | BIGINT UNSIGNED | FK → material_lots.id, NULLABLE | For material |
| motor_id | BIGINT UNSIGNED | FK → motors.id, NULLABLE | For motor presence check |
| system_quantity | DECIMAL(12,3) | NULLABLE | Software quantity |
| physical_quantity | DECIMAL(12,3) | NULLABLE | Physically counted |
| difference | DECIMAL(12,3) | NULLABLE | Computed |
| item_type | ENUM | NOT NULL | 'material', 'motor' |
| is_matched | BOOLEAN | DEFAULT true | |
| created_at | TIMESTAMP | | |
| updated_at | TIMESTAMP | | |

#### `audit_logs`
| Column | Type | Constraints | Notes |
|--------|------|-------------|-------|
| id | BIGINT UNSIGNED | PK, AI | |
| user_id | BIGINT UNSIGNED | FK → users.id | |
| action | VARCHAR(50) | NOT NULL | 'create', 'update', 'delete', 'login', 'logout', etc. |
| module | VARCHAR(50) | NOT NULL | e.g., 'motor', 'material', 'stock_transaction' |
| record_type | VARCHAR(100) | NOT NULL | Model class name |
| record_id | BIGINT UNSIGNED | NOT NULL | |
| old_values | JSON | NULLABLE | Before state |
| new_values | JSON | NULLABLE | After state |
| ip_address | VARCHAR(45) | NULLABLE | |
| user_agent | TEXT | NULLABLE | |
| created_at | TIMESTAMP | | |

---

## 5. UI Plan — All Screens

### 5.1 Authentication Screens

#### S01: Login Page
| Attribute | Detail |
|-----------|--------|
| **URL** | `/login` |
| **Purpose** | Authenticate users into the system |
| **Components** | Login form, company logo/branding |
| **Fields** | Email (text, required), Password (password, required), Remember Me (checkbox, optional) |
| **Validations** | Email format, non-empty password |
| **User Actions** | Submit login |
| **API Dependency** | `POST /api/auth/login` |
| **States** | Default → Loading (spinner on submit) → Success (redirect to dashboard) → Error (invalid credentials message) |
| **Permissions** | Public (unauthenticated) |

---

### 5.2 Dashboard

#### S02: Management Dashboard
| Attribute | Detail |
|-----------|--------|
| **URL** | `/dashboard` |
| **Purpose** | Overview of workshop KPIs and alerts |
| **Components** | KPI cards, status distribution chart, recent activity feed, low-stock alerts table, pending jobs by age table |
| **KPI Cards** | Total motors in workshop, Motors under rewinding, Motors under mechanical repair, Motors in testing, Finished motors, Ready for dispatch, Today's inward count, Today's dispatch count |
| **Additional Sections** | Copper stock by major SWG (bar chart), Low-stock alerts (table), Pending jobs by age (grouped table) |
| **Validations** | N/A (read-only) |
| **User Actions** | Click KPI to filter/navigate, click motor to view detail |
| **API Dependency** | `GET /api/dashboard/stats`, `GET /api/dashboard/low-stock`, `GET /api/dashboard/pending-jobs` |
| **States** | Loading (skeleton cards) → Populated → Empty (no motors/materials message) → Error |
| **Permissions** | Full view: admin, management, supervisor. Limited view (subset of cards): storekeeper, technician, testing, dispatch |

---

### 5.3 Master Data Screens

#### S03: User Management
| Attribute | Detail |
|-----------|--------|
| **URL** | `/users` |
| **Purpose** | CRUD system users |
| **Components** | Data table with search/filter, Create/Edit modal or form page |
| **Table Columns** | Name, Email, Phone, Role, Status (Active/Inactive), Created Date, Actions |
| **Form Fields** | Name (text, required), Email (email, required, unique), Phone (text, optional), Password (password, required on create, optional on edit), Role (dropdown, required), Active (toggle, default: true) |
| **Validations** | Email uniqueness, password min 8 chars, valid role |
| **User Actions** | Add user, Edit user, Activate/Deactivate user, Search, Filter by role/status |
| **API Dependency** | `GET /api/users`, `POST /api/users`, `PUT /api/users/{id}`, `PATCH /api/users/{id}/toggle-status` |
| **States** | Loading → Table populated → Empty table → Validation errors on form → Success toast |
| **Permissions** | admin only |

#### S04: Role & Permission Management
| Attribute | Detail |
|-----------|--------|
| **URL** | `/roles` |
| **Purpose** | View roles and assign permissions |
| **Components** | Roles list, Permission assignment matrix (checkboxes grouped by module) |
| **Table Columns** | Role Name, Display Name, Users Count, Status, Actions |
| **Form Fields** | Display Name (text, required), Description (textarea, optional), Permissions (checkbox matrix grouped by module) |
| **Validations** | At least one permission selected |
| **User Actions** | Edit role permissions, View role details |
| **API Dependency** | `GET /api/roles`, `GET /api/roles/{id}`, `PUT /api/roles/{id}/permissions`, `GET /api/permissions` |
| **States** | Loading → Populated → Save success/error |
| **Permissions** | admin only |

#### S05: Customer Master
| Attribute | Detail |
|-----------|--------|
| **URL** | `/customers` |
| **Purpose** | CRUD customer records |
| **Components** | Data table with search, Create/Edit modal |
| **Table Columns** | Code, Name, Contact Person, Phone, City, GST No., Status, Actions |
| **Form Fields** | Name (text, required), Address (textarea, optional), City (text, optional), State (text, optional), Pincode (text, optional), Contact Person (text, optional), Phone (text, optional), Email (email, optional), GST Number (text, optional, pattern validated), Active (toggle) |
| **Validations** | Name required, email format if provided, GST format if provided |
| **User Actions** | Add, Edit, Activate/Deactivate, Search |
| **API Dependency** | `GET /api/customers`, `POST /api/customers`, `PUT /api/customers/{id}`, `PATCH /api/customers/{id}/toggle-status` |
| **States** | Loading → Populated → Empty → Form validation errors → Success |
| **Permissions** | admin, supervisor, storekeeper |

#### S06: Supplier Master
| Attribute | Detail |
|-----------|--------|
| **URL** | `/suppliers` |
| **Purpose** | CRUD supplier records |
| **Components** | Same pattern as Customer Master |
| **Table Columns** | Code, Name, Contact Person, Phone, City, GST No., Status, Actions |
| **Form Fields** | Same fields as Customer Master |
| **Validations** | Same as Customer Master |
| **API Dependency** | `GET /api/suppliers`, `POST /api/suppliers`, `PUT /api/suppliers/{id}`, `PATCH /api/suppliers/{id}/toggle-status` |
| **Permissions** | admin, supervisor, storekeeper |

#### S07: Location Master
| Attribute | Detail |
|-----------|--------|
| **URL** | `/locations` |
| **Purpose** | CRUD physical workshop locations |
| **Components** | Data table, Create/Edit modal |
| **Table Columns** | Code, Name, Description, Status, Actions |
| **Form Fields** | Name (text, required), Description (textarea, optional), Active (toggle) |
| **Validations** | Name required, unique |
| **API Dependency** | `GET /api/locations`, `POST /api/locations`, `PUT /api/locations/{id}`, `PATCH /api/locations/{id}/toggle-status` |
| **Permissions** | admin, supervisor |

#### S08: Process Master
| Attribute | Detail |
|-----------|--------|
| **URL** | `/processes` |
| **Purpose** | Define standard workshop process stages |
| **Components** | Sortable table (drag-to-reorder), Create/Edit modal |
| **Table Columns** | Sequence, Name, Status, Actions |
| **Form Fields** | Name (text, required, unique), Active (toggle) |
| **Validations** | Name required, unique |
| **User Actions** | Add, Edit, Reorder (drag), Activate/Deactivate |
| **API Dependency** | `GET /api/processes`, `POST /api/processes`, `PUT /api/processes/{id}`, `PATCH /api/processes/{id}/toggle-status`, `POST /api/processes/reorder` |
| **Permissions** | admin, supervisor |

#### S09: Reason Master
| Attribute | Detail |
|-----------|--------|
| **URL** | `/reasons` |
| **Purpose** | CRUD controlled reasons for exceptions |
| **Components** | Data table with type filter, Create/Edit modal |
| **Table Columns** | Type, Description, Status, Actions |
| **Form Fields** | Type (dropdown: adjustment/scrap/return/rework/cancellation/correction, required), Description (text, required), Active (toggle) |
| **Validations** | Type and description required |
| **API Dependency** | `GET /api/reasons`, `POST /api/reasons`, `PUT /api/reasons/{id}`, `PATCH /api/reasons/{id}/toggle-status` |
| **Permissions** | admin, supervisor |

#### S10: Material Master
| Attribute | Detail |
|-----------|--------|
| **URL** | `/materials` |
| **Purpose** | CRUD material definitions including copper |
| **Components** | Data table with category filter, Create/Edit modal |
| **Table Columns** | Code, Name, Category, Unit, SWG/Gauge (if copper), Reorder Level, Current Total Stock, Status, Actions |
| **Form Fields** | Name (text, required), Category (dropdown, required), Unit (dropdown: kg/pcs/ltr/mtr, required), SWG/Gauge (text, conditionally required for copper), Diameter (number, optional for copper), Min Stock Level (number, optional), Max Stock Level (number, optional), Reorder Level (number, optional), Description (textarea, optional), Active (toggle) |
| **Validations** | Name required, SWG required if category=copper, numeric stock levels |
| **Conditional Logic** | Show SWG/Diameter fields only when category = 'copper' |
| **API Dependency** | `GET /api/materials`, `POST /api/materials`, `PUT /api/materials/{id}`, `PATCH /api/materials/{id}/toggle-status` |
| **Permissions** | admin, supervisor, storekeeper |

---

### 5.4 Operational Screens

#### S11: Motor Inward
| Attribute | Detail |
|-----------|--------|
| **URL** | `/motors/inward` |
| **Purpose** | Receive motor from customer, create barcode & Job Card |
| **Components** | Barcode scanner input, Motor form, Photo upload, Confirmation dialog, Barcode label print preview |
| **Form Fields** | Scan existing barcode (text/scanner, optional), Customer (searchable dropdown, required), Customer Motor Serial No. (text, optional), Make (text, required), Model (text, optional), Rating kW (number, optional), Rating HP (number, optional), RPM (number, optional), Voltage (text, optional), Current Rating (text, optional), Frame Size (text, optional), Job Type (dropdown: rewinding/repair/overhaul, required), Complaint (textarea, required), Location (dropdown, default: receiving store), Photos (file upload, multiple, optional) |
| **Validations** | Customer required, Make required, Job Type required, Complaint required |
| **User Actions** | Fill form → Confirm → System generates Motor ID + Barcode + Job Card → Print barcode label |
| **API Dependency** | `POST /api/motors/inward`, `GET /api/customers?search=`, `GET /api/locations` |
| **States** | Empty form → Validation errors → Loading on submit → Success (show Motor ID, barcode, print option) → Error |
| **Post-Success** | Show generated Motor ID (e.g., MTR-2026-000125), Job ID (e.g., JOB-2026-000125), print barcode dialog |
| **Permissions** | admin, supervisor, storekeeper |

#### S12: Motor List / Search
| Attribute | Detail |
|-----------|--------|
| **URL** | `/motors` |
| **Purpose** | Search, view, and filter all motors |
| **Components** | Barcode scanner search, Data table with filters, Quick status badges |
| **Table Columns** | Motor ID, Customer, Make, Rating, Job Type, Status (color badge), Location, Received Date, Actions (View) |
| **Filters** | Status (multi-select), Location, Customer, Date range, Search (Motor ID, serial, customer name) |
| **User Actions** | Search/scan, Filter, Click to view Motor Detail, Export |
| **API Dependency** | `GET /api/motors?status=&location=&customer=&search=&page=` |
| **States** | Loading → Populated → Empty → Error |
| **Permissions** | All authenticated users (read access) |

#### S13: Motor Detail / History
| Attribute | Detail |
|-----------|--------|
| **URL** | `/motors/{id}` |
| **Purpose** | Complete motor history — one page showing everything for a motor |
| **Components** | Motor info card, Job card summary, Status timeline (visual), Material transactions table, Process activities table, Test records, Dispatch info, Movement history |
| **Sections** | Motor Details (read-only), Job Card, Material Summary (issued/returned/consumed), Process History (timeline), Test Results, Dispatch Record, Movement/Audit History |
| **User Actions** | View all history, Print barcode (reprint), Navigate to related records |
| **API Dependency** | `GET /api/motors/{id}`, `GET /api/motors/{id}/history` |
| **States** | Loading → Populated → Not Found (404) |
| **Permissions** | All authenticated users |

#### S14: Material Inward
| Attribute | Detail |
|-----------|--------|
| **URL** | `/materials/inward` |
| **Purpose** | Receive material/copper into store, generate lot barcode |
| **Components** | Material form, Barcode print preview |
| **Form Fields** | Material (searchable dropdown, required), Supplier (searchable dropdown, optional), Quantity/Weight (number with decimal, required), Purchase Reference (text, optional), Location (dropdown, required), Remarks (textarea, optional) |
| **Validations** | Material required, Quantity > 0, max 3 decimal places |
| **User Actions** | Select material → Enter quantity → Confirm → System generates lot + barcode → Print label |
| **API Dependency** | `POST /api/materials/inward`, `GET /api/materials?search=`, `GET /api/suppliers?search=` |
| **States** | Empty form → Validation → Loading → Success (show lot number + barcode + print) → Error |
| **Permissions** | admin, supervisor, storekeeper |

#### S15: Material Issue
| Attribute | Detail |
|-----------|--------|
| **URL** | `/materials/issue` |
| **Purpose** | Issue material from store to a motor/job |
| **Components** | Motor barcode scanner, Material barcode scanner, Quantity input, Stock availability display, Confirmation dialog |
| **Workflow** | Step 1: Scan Motor/Job barcode → Show motor info → Step 2: Scan/Select material lot → Show available quantity → Step 3: Enter issue quantity → Step 4: Confirm |
| **Form Fields** | Motor/Job Barcode (scanner/text, required), Material Lot (scanner/dropdown, required), Quantity (number, required), Remarks (textarea, optional) |
| **Validations** | Motor must exist and not be DISPATCHED/CANCELLED, Material lot must exist, Quantity > 0, Quantity ≤ available stock (unless authorized override), max 3 decimal places |
| **Warning** | If quantity > available stock: show warning + require override confirmation (supervisor permission) |
| **API Dependency** | `POST /api/stock-transactions/issue`, `GET /api/motors/by-barcode/{barcode}`, `GET /api/material-lots/by-barcode/{barcode}` |
| **States** | Scanner ready → Motor found → Material found → Quantity entered → Confirm dialog → Success → Error / Stock insufficient warning |
| **Permissions** | admin, supervisor, storekeeper |

#### S16: Material Return
| Attribute | Detail |
|-----------|--------|
| **URL** | `/materials/return` |
| **Purpose** | Return unused material from job back to store |
| **Components** | Motor barcode scanner, Material scanner, Issued quantity display, Return quantity input, Confirmation |
| **Workflow** | Step 1: Scan Motor barcode → Show motor info + issued materials list → Step 2: Select/Scan material → Show issued quantity → Step 3: Enter return quantity → Step 4: Confirm |
| **Form Fields** | Motor/Job Barcode (scanner/text, required), Material Lot (from issued materials list, required), Return Quantity (number, required), Remarks (textarea, optional) |
| **Validations** | Motor must exist, Return quantity ≤ issued quantity for that material+motor, Quantity > 0 |
| **API Dependency** | `POST /api/stock-transactions/return`, `GET /api/motors/{id}/issued-materials` |
| **States** | Scanner ready → Motor found + issued materials shown → Return quantity entered → Confirm → Success |
| **Permissions** | admin, supervisor, storekeeper, technician |

#### S17: Motor Status & Location Movement
| Attribute | Detail |
|-----------|--------|
| **URL** | `/motors/movement` |
| **Purpose** | Move motor between status/location stages |
| **Components** | Motor barcode scanner, Current status/location display, New status dropdown, New location dropdown, Confirmation |
| **Workflow** | Scan motor barcode → Display current status & location → Select new status → Select new location → Add remarks → Confirm |
| **Form Fields** | Motor Barcode (scanner/text, required), New Status (dropdown, required — filtered to valid next statuses), New Location (dropdown, optional), Remarks (textarea, optional), Reason (dropdown, required if correction) |
| **Validations** | Motor must exist, cannot move DISPATCHED motor, valid status transition |
| **API Dependency** | `POST /api/motors/{id}/move`, `GET /api/motors/by-barcode/{barcode}` |
| **States** | Scanner ready → Motor found → Status/location selection → Confirm → Success |
| **Permissions** | admin, supervisor, storekeeper, technician, testing |

#### S18: Job Card Detail & Edit
| Attribute | Detail |
|-----------|--------|
| **URL** | `/job-cards/{id}` |
| **Purpose** | View and update job card progress |
| **Components** | Motor info (read-only), Job card sections (accordion/tabs), Material summary, Process activity log, Action buttons |
| **Editable Sections** | Initial Condition / Inspection Remarks, Dismantling (date, technician, observations), Winding Details, Mechanical Work, Final Inspection (supervisor only) |
| **Read-Only Sections** | Material issued/returned/consumed (linked from stock transactions), Test Results, Dispatch |
| **User Actions** | Update section details, Close job (with confirmation), Cancel job (with mandatory reason), Approve final inspection (supervisor) |
| **API Dependency** | `GET /api/job-cards/{id}`, `PUT /api/job-cards/{id}`, `POST /api/job-cards/{id}/close`, `POST /api/job-cards/{id}/cancel` |
| **States** | Loading → Populated → Editing → Save success → Cannot close if testing incomplete |
| **Permissions** | View: all. Edit work details: admin, supervisor, technician. Final inspection: admin, supervisor. Cancel: admin, supervisor |

#### S19: Testing
| Attribute | Detail |
|-----------|--------|
| **URL** | `/testing` |
| **Purpose** | Enter test results for a motor |
| **Components** | Motor barcode scanner, Test parameter form, Pass/Fail/Rework decision, History of previous tests |
| **Workflow** | Scan motor barcode → Verify motor is in TESTING status → Fill test parameters → Select result → Confirm |
| **Form Fields** | Motor Barcode (scanner/text, required), Insulation Resistance (text, optional), Winding Resistance (text, optional), No-Load Current (text, optional), Voltage (text, optional), Current/Phase Balance (text, optional), RPM (text, optional), Vibration (text, optional), Temperature (text, optional), High-Voltage Test (text, optional), Remarks (textarea, optional), Result (radio: Pass/Fail/Rework, required) |
| **Validations** | Motor must be in TESTING or REWORK status, Result required |
| **Post-Submit Logic** | Pass → Motor status = FINISHED. Fail/Rework → Motor status = REWORK |
| **API Dependency** | `POST /api/test-records`, `GET /api/motors/by-barcode/{barcode}` |
| **States** | Scanner ready → Motor found → Form → Confirm → Success (status auto-updated) |
| **Permissions** | admin, supervisor, testing |

#### S20: Finished Stock
| Attribute | Detail |
|-----------|--------|
| **URL** | `/finished-stock` |
| **Purpose** | View finished motors and scan motors into finished stock |
| **Components** | Barcode scanner (to scan in), Finished motors data table |
| **Table Columns** | Motor ID, Customer, Make, Rating, Finished Date, Days in Finished Stock, Actions (View, Dispatch) |
| **Scan Action** | Scan motor barcode → Verify status = FINISHED → Confirm scan into Finished Store → Status = READY_FOR_DISPATCH |
| **API Dependency** | `GET /api/motors?status=FINISHED,READY_FOR_DISPATCH`, `POST /api/motors/{id}/move` |
| **Permissions** | admin, supervisor, storekeeper, testing |

#### S21: Dispatch
| Attribute | Detail |
|-----------|--------|
| **URL** | `/dispatch` |
| **Purpose** | Dispatch completed motor to customer |
| **Components** | Motor barcode scanner, Dispatch form, Ready motors list |
| **Workflow** | Scan motor barcode → Verify status = READY_FOR_DISPATCH → Fill dispatch details → Confirm |
| **Form Fields** | Motor Barcode (scanner/text, required), Challan/Document Number (text, optional), Transporter (text, optional), Vehicle Number (text, optional), Remarks (textarea, optional) |
| **Validations** | Motor must be READY_FOR_DISPATCH, cannot dispatch if job mandatory testing incomplete (§25) |
| **API Dependency** | `POST /api/dispatches`, `GET /api/motors?status=READY_FOR_DISPATCH` |
| **States** | Scanner ready → Motor found → Dispatch form → Confirm dialog → Success |
| **Post-Success** | Motor status → DISPATCHED, Job Card → closed |
| **Permissions** | admin, supervisor, dispatch |

#### S22: Stock Reconciliation
| Attribute | Detail |
|-----------|--------|
| **URL** | `/stock-reconciliation` |
| **Purpose** | Daily stock comparison between physical and software quantities |
| **Components** | Date selector, Material reconciliation table (system qty vs. physical qty), Motor presence checklist, Difference highlights, Approval workflow |
| **Workflow** | Select date → System shows all material lots with system quantities → User enters physical quantities (or scans) → System calculates differences → Supervisor reviews → Approve adjustments |
| **Form Fields** | Date (date picker, required), Per material lot: Physical Quantity (number, required), Per motor: Present checkbox |
| **User Actions** | Enter physical quantities, Submit reconciliation, Approve adjustments (supervisor) |
| **API Dependency** | `POST /api/stock-reconciliations`, `GET /api/stock-reconciliations`, `PUT /api/stock-reconciliations/{id}`, `POST /api/stock-reconciliations/{id}/approve` |
| **States** | Draft → Submitted → Under review → Approved |
| **Permissions** | Create: admin, supervisor, storekeeper. Approve: admin, supervisor |

#### S23: Stock Adjustment
| Attribute | Detail |
|-----------|--------|
| **URL** | `/stock-adjustments` |
| **Purpose** | Authorized stock corrections |
| **Components** | Material lot selector, Adjustment form, Pending approvals list |
| **Form Fields** | Material Lot (searchable/scanner, required), Adjustment Quantity (number, required — positive or negative), Reason (dropdown from reason master, required), Remarks (textarea, required) |
| **Validations** | Reason required, Remarks required, resulting quantity cannot be negative |
| **Approval** | If configured, adjustment requires supervisor approval before applying |
| **API Dependency** | `POST /api/stock-transactions/adjustment`, `GET /api/stock-transactions?type=adjustment` |
| **Permissions** | admin, supervisor |

---

### 5.5 Reports & Audit

#### S24: Reports Dashboard
| Attribute | Detail |
|-----------|--------|
| **URL** | `/reports` |
| **Purpose** | Central page to access all reports |
| **Components** | Report cards/links grid |
| **Reports Available** | Current Motor Stock, Motor Pending, Daily Motor Inward, Daily Motor Dispatch, Copper Stock by SWG, Material Stock, Motor-wise Material Consumption, Technician/Work Report, Rework Report, Low Stock Report, Stock Adjustment Report, Completed Not Dispatched |
| **Permissions** | admin, management, supervisor, storekeeper |

#### S25: Current Motor Stock Report
| Attribute | Detail |
|-----------|--------|
| **URL** | `/reports/motor-stock` |
| **Purpose** | All motors currently inside workshop grouped by status/location |
| **Components** | Filter bar, Grouped data table, Export button (CSV/PDF) |
| **Filters** | Status, Location, Customer, Date range |
| **Table Columns** | Motor ID, Customer, Make, Rating, Job Type, Status, Location, Days in Workshop |
| **API Dependency** | `GET /api/reports/motor-stock` |
| **Permissions** | admin, management, supervisor, storekeeper |

#### S26: Motor Pending Report
| Attribute | Detail |
|-----------|--------|
| **URL** | `/reports/motor-pending` |
| **Purpose** | Customer, motor, job age, current stage |
| **Filters** | Customer, Status, Age range |
| **Table Columns** | Motor ID, Customer, Job Type, Current Stage, Days Pending, Assigned Technician |
| **API Dependency** | `GET /api/reports/motor-pending` |
| **Permissions** | admin, management, supervisor, storekeeper |

#### S27: Daily Motor Inward Report
| Attribute | Detail |
|-----------|--------|
| **URL** | `/reports/daily-inward` |
| **Purpose** | Motors received on a given date |
| **Filters** | Date |
| **Table Columns** | Motor ID, Customer, Make, Rating, Job Type, Received By, Time |
| **API Dependency** | `GET /api/reports/daily-inward?date=` |
| **Permissions** | admin, management, supervisor, storekeeper |

#### S28: Daily Motor Dispatch Report
| Attribute | Detail |
|-----------|--------|
| **URL** | `/reports/daily-dispatch` |
| **Purpose** | Motors dispatched on a given date |
| **Filters** | Date |
| **Table Columns** | Motor ID, Customer, Challan, Dispatched By, Time |
| **API Dependency** | `GET /api/reports/daily-dispatch?date=` |
| **Permissions** | admin, management, supervisor, storekeeper |

#### S29: Copper Stock by SWG Report
| Attribute | Detail |
|-----------|--------|
| **URL** | `/reports/copper-stock` |
| **Purpose** | Opening, inward, issue, return, consumption, closing for each copper SWG |
| **Filters** | Date range, SWG |
| **Table Columns** | SWG/Gauge, Opening, Inward, Issued, Returned, Consumed, Adjustments, Closing |
| **API Dependency** | `GET /api/reports/copper-stock?from=&to=` |
| **Permissions** | admin, management, supervisor, storekeeper |

#### S30: Material Stock Report
| Attribute | Detail |
|-----------|--------|
| **URL** | `/reports/material-stock` |
| **Purpose** | Current balance for all controlled materials |
| **Filters** | Category, Search |
| **Table Columns** | Code, Name, Category, Unit, Current Stock, Reorder Level, Status |
| **API Dependency** | `GET /api/reports/material-stock` |
| **Permissions** | admin, management, supervisor, storekeeper |

#### S31: Motor-wise Material Consumption Report
| Attribute | Detail |
|-----------|--------|
| **URL** | `/reports/motor-consumption` |
| **Purpose** | All material consumed for a selected motor |
| **Filters** | Motor ID (search/scan) |
| **Table Columns** | Material, SWG (if copper), Issued, Returned, Consumed, Unit |
| **API Dependency** | `GET /api/reports/motor-consumption?motor_id=` |
| **Permissions** | admin, management, supervisor, storekeeper |

#### S32: Technician/Work Report
| Attribute | Detail |
|-----------|--------|
| **URL** | `/reports/technician-work` |
| **Purpose** | Jobs and work stages handled by user/technician |
| **Filters** | Technician, Date range |
| **Table Columns** | Technician, Motor ID, Process Stage, Started, Completed, Duration |
| **API Dependency** | `GET /api/reports/technician-work` |
| **Permissions** | admin, management, supervisor |

#### S33: Rework Report
| Attribute | Detail |
|-----------|--------|
| **URL** | `/reports/rework` |
| **Purpose** | Motors returned to rework and reason |
| **Filters** | Date range |
| **Table Columns** | Motor ID, Customer, Original Test Date, Rework Reason, Current Status |
| **API Dependency** | `GET /api/reports/rework` |
| **Permissions** | admin, management, supervisor |

#### S34: Low Stock Report
| Attribute | Detail |
|-----------|--------|
| **URL** | `/reports/low-stock` |
| **Purpose** | Materials below reorder level |
| **Table Columns** | Code, Name, Category, Current Stock, Reorder Level, Deficit |
| **API Dependency** | `GET /api/reports/low-stock` |
| **Permissions** | admin, management, supervisor, storekeeper |

#### S35: Stock Adjustment Report
| Attribute | Detail |
|-----------|--------|
| **URL** | `/reports/stock-adjustments` |
| **Purpose** | All manual corrections with reason and approval |
| **Filters** | Date range, Material |
| **Table Columns** | Date, Material, Lot, Qty, Reason, Remarks, Performed By, Approved By |
| **API Dependency** | `GET /api/reports/stock-adjustments` |
| **Permissions** | admin, management, supervisor |

#### S36: Completed Not Dispatched Report
| Attribute | Detail |
|-----------|--------|
| **URL** | `/reports/completed-not-dispatched` |
| **Purpose** | Finished motors awaiting dispatch |
| **Table Columns** | Motor ID, Customer, Finished Date, Days Waiting, Location |
| **API Dependency** | `GET /api/reports/completed-not-dispatched` |
| **Permissions** | admin, management, supervisor, dispatch |

#### S37: Audit Trail Log
| Attribute | Detail |
|-----------|--------|
| **URL** | `/audit-logs` |
| **Purpose** | View all system activity logs |
| **Components** | Filterable data table, Detail expansion |
| **Filters** | User, Module, Action, Date range |
| **Table Columns** | Date/Time, User, Action, Module, Record, Changes Summary |
| **Expandable Detail** | Old values vs. New values (JSON diff) |
| **API Dependency** | `GET /api/audit-logs?user=&module=&action=&from=&to=&page=` |
| **Permissions** | admin, management, supervisor |

---

### 5.6 Home Screen / Quick Actions

#### S38: Home Screen (Quick Actions)
| Attribute | Detail |
|-----------|--------|
| **URL** | `/` (post-login redirect) |
| **Purpose** | Large action buttons for workshop staff (§22) |
| **Components** | Large icon buttons grid: MOTOR INWARD, MATERIAL INWARD, ISSUE MATERIAL, RETURN MATERIAL, MOVE MOTOR, TESTING, FINISHED STOCK, DISPATCH, STOCK, REPORTS |
| **Behavior** | Each button navigates to the respective screen. Buttons are shown/hidden based on user role/permissions |
| **Permissions** | Role-based visibility (each button shown only if user has access to that module) |

---

### 5.7 Barcode Operations

#### S39: Barcode Scanner / Search
| Attribute | Detail |
|-----------|--------|
| **URL** | Component used across multiple screens |
| **Purpose** | Scan barcode via handheld scanner or camera, or manual text search |
| **Components** | Text input (accepts scanner input), Camera scan button (optional), Search by Motor ID / Serial No. fallback |
| **Behavior** | On scan/enter → API lookup → Show result or "Not Found" → User selects action context |
| **API Dependency** | `GET /api/barcode/lookup/{code}` |

#### S40: Barcode Print / Reprint
| Attribute | Detail |
|-----------|--------|
| **URL** | Modal/dialog accessible from Motor Detail and Material Lot Detail |
| **Purpose** | Print or reprint barcode labels |
| **Components** | Barcode preview (Code128 or QR), Print button, Label size selector |
| **API Dependency** | `GET /api/barcode/generate/{type}/{id}` |
| **Permissions** | admin, supervisor, storekeeper |

---

## 6. API Plan — All Endpoints

### Standard Response Format

**Success:**
```json
{
    "message": "Operation-specific success message.",
    "data": { },
    "success": true
}
```

**Error:**
```json
{
    "message": "Meaningful error message.",
    "data": null,
    "success": false
}
```

---

### 6.1 Authentication APIs

#### `POST /api/auth/login`
| Attribute | Detail |
|-----------|--------|
| **Purpose** | Authenticate user and issue Sanctum token |
| **Auth** | None |
| **Request Body** | `{ "email": "string|required|email", "password": "string|required" }` |
| **Validation** | Email required + valid format, Password required |
| **Business Logic** | Verify credentials, check user is_active, generate Sanctum token, log audit |
| **Success Response** | `201` — `{ "message": "Login successful.", "data": { "user": {...}, "token": "...", "permissions": [...] }, "success": true }` |
| **Error Responses** | `401` — Invalid credentials. `403` — Account deactivated. `422` — Validation error |

#### `POST /api/auth/logout`
| Attribute | Detail |
|-----------|--------|
| **Purpose** | Revoke current Sanctum token |
| **Auth** | Required (Sanctum) |
| **Success Response** | `200` — `{ "message": "Logged out successfully.", "data": null, "success": true }` |

#### `GET /api/auth/me`
| Attribute | Detail |
|-----------|--------|
| **Purpose** | Get current authenticated user with role and permissions |
| **Auth** | Required |
| **Success Response** | `200` — `{ "data": { "user": {...}, "role": {...}, "permissions": [...] } }` |

---

### 6.2 User Management APIs

#### `GET /api/users`
| Attribute | Detail |
|-----------|--------|
| **Purpose** | List all users with pagination |
| **Auth** | Required |
| **Authorization** | admin only |
| **Query Params** | `search`, `role_id`, `is_active`, `page`, `per_page` |
| **Success Response** | `200` — paginated user list |

#### `POST /api/users`
| Attribute | Detail |
|-----------|--------|
| **Purpose** | Create a new user |
| **Auth** | Required |
| **Authorization** | admin only |
| **Request Body** | `{ "name": "required|string|max:255", "email": "required|email|unique:users", "phone": "nullable|string|max:20", "password": "required|string|min:8", "role_id": "required|exists:roles,id", "is_active": "boolean" }` |
| **Validation** | Email unique, password min 8 chars, valid role_id |
| **Success Response** | `201` — Created user |
| **Error Responses** | `422` — Validation. `409` — Duplicate email |

#### `PUT /api/users/{id}`
| Attribute | Detail |
|-----------|--------|
| **Purpose** | Update user details |
| **Auth** | Required |
| **Authorization** | admin only |
| **Request Body** | Same as create, password optional |
| **Success Response** | `200` |
| **Error Responses** | `404` — User not found. `422` — Validation. `409` — Duplicate email |

#### `PATCH /api/users/{id}/toggle-status`
| Attribute | Detail |
|-----------|--------|
| **Purpose** | Activate/deactivate user |
| **Auth** | Required |
| **Authorization** | admin only |
| **Validation** | Cannot deactivate own account |
| **Success Response** | `200` |
| **Error Responses** | `404`, `403` |

---

### 6.3 Role & Permission APIs

#### `GET /api/roles`
| Attribute | Detail |
|-----------|--------|
| **Purpose** | List all roles with user counts |
| **Auth** | Required |
| **Authorization** | admin |
| **Success Response** | `200` — roles list with user_count |

#### `GET /api/roles/{id}`
| Attribute | Detail |
|-----------|--------|
| **Purpose** | Get role with assigned permissions |
| **Auth** | Required |
| **Authorization** | admin |
| **Success Response** | `200` |
| **Error Responses** | `404` |

#### `PUT /api/roles/{id}/permissions`
| Attribute | Detail |
|-----------|--------|
| **Purpose** | Update permissions for a role |
| **Auth** | Required |
| **Authorization** | admin |
| **Request Body** | `{ "permission_ids": [1, 2, 3, ...] }` |
| **Success Response** | `200` |
| **Error Responses** | `404`, `422` |

#### `GET /api/permissions`
| Attribute | Detail |
|-----------|--------|
| **Purpose** | List all permissions grouped by module |
| **Auth** | Required |
| **Authorization** | admin |
| **Success Response** | `200` |

---

### 6.4 Master Data APIs (CRUD pattern)

Each master (Customers, Suppliers, Locations, Processes, Reasons, Materials) follows the same CRUD pattern:

#### Generic Master CRUD Pattern

| Method | Endpoint | Purpose | Status Codes |
|--------|----------|---------|-------------|
| `GET` | `/api/{resource}` | List with pagination, search, filters | `200` |
| `POST` | `/api/{resource}` | Create new record | `201`, `422`, `409` |
| `GET` | `/api/{resource}/{id}` | Get single record | `200`, `404` |
| `PUT` | `/api/{resource}/{id}` | Update record | `200`, `404`, `422`, `409` |
| `PATCH` | `/api/{resource}/{id}/toggle-status` | Activate/Deactivate | `200`, `404` |

**Specific endpoints:**

| Resource | Endpoint Base | Auth Roles |
|----------|--------------|------------|
| Customers | `/api/customers` | admin, supervisor, storekeeper |
| Suppliers | `/api/suppliers` | admin, supervisor, storekeeper |
| Locations | `/api/locations` | admin, supervisor |
| Processes | `/api/processes` | admin, supervisor |
| Reasons | `/api/reasons` | admin, supervisor |
| Materials | `/api/materials` | admin, supervisor, storekeeper |

#### Additional Process API

#### `POST /api/processes/reorder`
| Attribute | Detail |
|-----------|--------|
| **Purpose** | Update sequence order of processes |
| **Auth** | Required |
| **Authorization** | admin, supervisor |
| **Request Body** | `{ "order": [{"id": 1, "sequence_order": 1}, ...] }` |
| **Success Response** | `200` |

---

### 6.5 Motor APIs

#### `POST /api/motors/inward`
| Attribute | Detail |
|-----------|--------|
| **Purpose** | Receive motor, generate Motor ID + barcode, create Job Card |
| **Auth** | Required |
| **Authorization** | admin, supervisor, storekeeper |
| **Request Body** | `{ "customer_id": "required|exists:customers,id", "customer_serial_no": "nullable|string", "make": "required|string|max:100", "model": "nullable|string", "rating_kw": "nullable|numeric", "rating_hp": "nullable|numeric", "rpm": "nullable|integer", "voltage": "nullable|string", "current_rating": "nullable|string", "frame_size": "nullable|string", "job_type": "required|in:rewinding,repair,overhaul", "complaint": "required|string", "location_id": "nullable|exists:locations,id", "photos": "nullable|array" }` |
| **Business Logic** | Generate unique Motor ID (MTR-YYYY-NNNNNN), Generate barcode, Create Motor record (status=RECEIVED), Create Job Card (JOB-YYYY-NNNNNN), Create initial motor movement record, Log audit |
| **Success Response** | `201` — `{ "data": { "motor": {...}, "job_card": {...}, "barcode": "..." } }` |
| **Error Responses** | `422` — Validation |

#### `GET /api/motors`
| Attribute | Detail |
|-----------|--------|
| **Purpose** | List motors with pagination and filters |
| **Auth** | Required |
| **Authorization** | All authenticated |
| **Query Params** | `search`, `status`, `location_id`, `customer_id`, `date_from`, `date_to`, `page`, `per_page` |
| **Success Response** | `200` — Paginated motor list |

#### `GET /api/motors/{id}`
| Attribute | Detail |
|-----------|--------|
| **Purpose** | Get full motor detail with all related records |
| **Auth** | Required |
| **Success Response** | `200` — Motor with job_card, movements, stock_transactions, test_records, dispatch |
| **Error Responses** | `404` |

#### `GET /api/motors/{id}/history`
| Attribute | Detail |
|-----------|--------|
| **Purpose** | Complete timeline history of a motor |
| **Auth** | Required |
| **Success Response** | `200` — Chronological array of all events |

#### `GET /api/motors/by-barcode/{barcode}`
| Attribute | Detail |
|-----------|--------|
| **Purpose** | Lookup motor by barcode scan |
| **Auth** | Required |
| **Success Response** | `200` — Motor record |
| **Error Responses** | `404` — Barcode not found |

#### `POST /api/motors/{id}/move`
| Attribute | Detail |
|-----------|--------|
| **Purpose** | Update motor status and/or location |
| **Auth** | Required |
| **Authorization** | admin, supervisor, storekeeper, technician, testing |
| **Request Body** | `{ "to_status": "required|in:RECEIVED,...,CANCELLED", "to_location_id": "nullable|exists:locations,id", "remarks": "nullable|string", "reason_id": "nullable|exists:reasons,id" }` |
| **Validation** | Motor cannot be DISPATCHED, Valid status transition, Reason required if correction |
| **Business Logic** | Update motor status & location, Create motor_movement record, Log audit |
| **Success Response** | `200` |
| **Error Responses** | `404`, `422`, `409` (invalid transition) |

#### `GET /api/motors/{id}/issued-materials`
| Attribute | Detail |
|-----------|--------|
| **Purpose** | Get materials issued to this motor (for return workflow) |
| **Auth** | Required |
| **Success Response** | `200` — Array of issued materials with quantities and returnable balance |

---

### 6.6 Material Lot APIs

#### `POST /api/materials/inward`
| Attribute | Detail |
|-----------|--------|
| **Purpose** | Record material inward and create lot with barcode |
| **Auth** | Required |
| **Authorization** | admin, supervisor, storekeeper |
| **Request Body** | `{ "material_id": "required|exists:materials,id", "supplier_id": "nullable|exists:suppliers,id", "quantity": "required|numeric|gt:0|decimal:0,3", "purchase_reference": "nullable|string", "location_id": "required|exists:locations,id", "remarks": "nullable|string" }` |
| **Business Logic** | Generate lot number (LOT-YYYY-NNNNNN), Generate barcode, Create material_lot record, Create stock_transaction (type=inward), Log audit |
| **Success Response** | `201` — `{ "data": { "lot": {...}, "barcode": "..." } }` |

#### `GET /api/material-lots`
| Attribute | Detail |
|-----------|--------|
| **Purpose** | List all material lots with current quantities |
| **Auth** | Required |
| **Query Params** | `material_id`, `search`, `has_stock` (boolean), `page` |
| **Success Response** | `200` |

#### `GET /api/material-lots/by-barcode/{barcode}`
| Attribute | Detail |
|-----------|--------|
| **Purpose** | Lookup material lot by barcode |
| **Auth** | Required |
| **Success Response** | `200` — Lot with material details and current quantity |
| **Error Responses** | `404` |

---

### 6.7 Stock Transaction APIs

#### `POST /api/stock-transactions/issue`
| Attribute | Detail |
|-----------|--------|
| **Purpose** | Issue material from store to a motor/job |
| **Auth** | Required |
| **Authorization** | admin, supervisor, storekeeper |
| **Request Body** | `{ "material_lot_id": "required|exists:material_lots,id", "motor_id": "required|exists:motors,id", "quantity": "required|numeric|gt:0|decimal:0,3", "is_override": "boolean", "remarks": "nullable|string" }` |
| **Validation** | Quantity ≤ current_weight of lot (unless is_override=true and user has override permission), Motor not DISPATCHED/CANCELLED, Quantity > 0 |
| **Business Logic** | Deduct from lot current_weight, Create stock_transaction (type=issue, quantity=-qty), Link to motor & job_card, Log audit |
| **Success Response** | `201` |
| **Error Responses** | `422` — Validation / insufficient stock. `403` — Override not permitted. `404` — Lot or motor not found |

#### `POST /api/stock-transactions/return`
| Attribute | Detail |
|-----------|--------|
| **Purpose** | Return unused material from motor/job to store |
| **Auth** | Required |
| **Authorization** | admin, supervisor, storekeeper, technician |
| **Request Body** | `{ "material_lot_id": "required|exists:material_lots,id", "motor_id": "required|exists:motors,id", "quantity": "required|numeric|gt:0|decimal:0,3", "remarks": "nullable|string" }` |
| **Validation** | Return quantity ≤ (total issued - already returned) for this motor+lot combo, Quantity > 0 |
| **Business Logic** | Add to lot current_weight, Create stock_transaction (type=return, quantity=+qty), Link to motor & job_card, Log audit |
| **Success Response** | `201` |
| **Error Responses** | `422`, `404` |

#### `POST /api/stock-transactions/adjustment`
| Attribute | Detail |
|-----------|--------|
| **Purpose** | Authorized stock correction |
| **Auth** | Required |
| **Authorization** | admin, supervisor |
| **Request Body** | `{ "material_lot_id": "required|exists:material_lots,id", "quantity": "required|numeric|decimal:0,3", "reason_id": "required|exists:reasons,id", "remarks": "required|string" }` |
| **Validation** | Reason required, Remarks required, resulting lot quantity ≥ 0 |
| **Business Logic** | Update lot current_weight, Create stock_transaction (type=adjustment), Log audit |
| **Success Response** | `201` |
| **Error Responses** | `422`, `404` |

#### `GET /api/stock-transactions`
| Attribute | Detail |
|-----------|--------|
| **Purpose** | List stock transactions with filters |
| **Auth** | Required |
| **Query Params** | `type`, `material_id`, `motor_id`, `date_from`, `date_to`, `page` |
| **Success Response** | `200` — Paginated transactions |

---

### 6.8 Test Record APIs

#### `POST /api/test-records`
| Attribute | Detail |
|-----------|--------|
| **Purpose** | Enter test results for a motor |
| **Auth** | Required |
| **Authorization** | admin, supervisor, testing |
| **Request Body** | `{ "motor_id": "required|exists:motors,id", "insulation_resistance": "nullable|string", "winding_resistance": "nullable|string", "no_load_current": "nullable|string", "voltage": "nullable|string", "current_phase_balance": "nullable|string", "rpm": "nullable|string", "vibration": "nullable|string", "temperature": "nullable|string", "high_voltage_test": "nullable|string", "remarks": "nullable|string", "result": "required|in:pass,fail,rework" }` |
| **Validation** | Motor must be in TESTING or REWORK status |
| **Business Logic** | Create test_record, Update motor status: pass → FINISHED, fail/rework → REWORK, Create motor_movement, Log audit |
| **Success Response** | `201` |
| **Error Responses** | `422`, `404`, `409` (motor not in testable status) |

#### `GET /api/test-records`
| Attribute | Detail |
|-----------|--------|
| **Purpose** | List test records |
| **Auth** | Required |
| **Query Params** | `motor_id`, `result`, `date_from`, `date_to`, `page` |
| **Success Response** | `200` |

---

### 6.9 Dispatch APIs

#### `POST /api/dispatches`
| Attribute | Detail |
|-----------|--------|
| **Purpose** | Record motor dispatch to customer |
| **Auth** | Required |
| **Authorization** | admin, supervisor, dispatch |
| **Request Body** | `{ "motor_id": "required|exists:motors,id", "challan_number": "nullable|string", "transporter": "nullable|string", "vehicle_number": "nullable|string", "remarks": "nullable|string" }` |
| **Validation** | Motor status must be READY_FOR_DISPATCH, Motor not already dispatched (unique constraint), Job card mandatory testing must be complete |
| **Business Logic** | Create dispatch record, Update motor status → DISPATCHED, Close Job Card, Create motor_movement, Log audit |
| **Success Response** | `201` |
| **Error Responses** | `422`, `404`, `409` (already dispatched / not ready) |

#### `GET /api/dispatches`
| Attribute | Detail |
|-----------|--------|
| **Purpose** | List dispatches with filters |
| **Auth** | Required |
| **Query Params** | `date_from`, `date_to`, `customer_id`, `page` |
| **Success Response** | `200` |

---

### 6.10 Job Card APIs

#### `GET /api/job-cards`
| Attribute | Detail |
|-----------|--------|
| **Purpose** | List job cards with filters |
| **Auth** | Required |
| **Query Params** | `status`, `search`, `page` |
| **Success Response** | `200` |

#### `GET /api/job-cards/{id}`
| Attribute | Detail |
|-----------|--------|
| **Purpose** | Get complete job card with all sections |
| **Auth** | Required |
| **Success Response** | `200` — Job card with motor, materials, processes, tests, dispatch |
| **Error Responses** | `404` |

#### `PUT /api/job-cards/{id}`
| Attribute | Detail |
|-----------|--------|
| **Purpose** | Update job card work details |
| **Auth** | Required |
| **Authorization** | admin, supervisor, technician |
| **Request Body** | Partial update of: `initial_condition`, `inspection_remarks`, `dismantling_date`, `dismantling_technician_id`, `dismantling_observations`, `winding_details`, `mechanical_work` |
| **Success Response** | `200` |
| **Error Responses** | `404`, `422`, `403` |

#### `POST /api/job-cards/{id}/close`
| Attribute | Detail |
|-----------|--------|
| **Purpose** | Close a completed job card |
| **Auth** | Required |
| **Authorization** | admin, supervisor |
| **Validation** | Motor must be DISPATCHED or testing must be completed |
| **Success Response** | `200` |
| **Error Responses** | `404`, `409` (testing incomplete) |

#### `POST /api/job-cards/{id}/cancel`
| Attribute | Detail |
|-----------|--------|
| **Purpose** | Cancel a job card with mandatory reason |
| **Auth** | Required |
| **Authorization** | admin, supervisor |
| **Request Body** | `{ "reason_id": "required|exists:reasons,id", "remarks": "required|string" }` |
| **Business Logic** | Update job card status → cancelled, Update motor status → CANCELLED, Preserve all history, Log audit |
| **Success Response** | `200` |
| **Error Responses** | `404`, `422` |

---

### 6.11 Stock Reconciliation APIs

#### `POST /api/stock-reconciliations`
| Attribute | Detail |
|-----------|--------|
| **Purpose** | Create a new reconciliation with items |
| **Auth** | Required |
| **Authorization** | admin, supervisor, storekeeper |
| **Request Body** | `{ "reconciliation_date": "required|date", "items": [{ "material_lot_id": "nullable", "motor_id": "nullable", "physical_quantity": "nullable|numeric", "item_type": "required|in:material,motor" }], "remarks": "nullable|string" }` |
| **Success Response** | `201` |

#### `GET /api/stock-reconciliations`
| Attribute | Detail |
|-----------|--------|
| **Purpose** | List reconciliations |
| **Auth** | Required |
| **Query Params** | `status`, `date_from`, `date_to`, `page` |
| **Success Response** | `200` |

#### `GET /api/stock-reconciliations/{id}`
| Attribute | Detail |
|-----------|--------|
| **Purpose** | Get reconciliation with items and differences |
| **Auth** | Required |
| **Success Response** | `200` |

#### `POST /api/stock-reconciliations/{id}/approve`
| Attribute | Detail |
|-----------|--------|
| **Purpose** | Approve reconciliation and apply adjustments |
| **Auth** | Required |
| **Authorization** | admin, supervisor |
| **Business Logic** | Create stock_transaction adjustments for each difference, Update lot quantities, Log audit |
| **Success Response** | `200` |
| **Error Responses** | `404`, `409` (already approved) |

---

### 6.12 Barcode APIs

#### `GET /api/barcode/lookup/{code}`
| Attribute | Detail |
|-----------|--------|
| **Purpose** | Universal barcode lookup — returns motor or material lot |
| **Auth** | Required |
| **Success Response** | `200` — `{ "data": { "type": "motor|material_lot", "record": {...} } }` |
| **Error Responses** | `404` — Barcode not found |

#### `GET /api/barcode/generate/{type}/{id}`
| Attribute | Detail |
|-----------|--------|
| **Purpose** | Generate barcode image for printing |
| **Auth** | Required |
| **Authorization** | admin, supervisor, storekeeper |
| **Path Params** | `type` = motor|material_lot, `id` = record ID |
| **Success Response** | `200` — Barcode image (SVG/PNG) or base64 data |
| **Error Responses** | `404` |

---

### 6.13 Dashboard APIs

#### `GET /api/dashboard/stats`
| Attribute | Detail |
|-----------|--------|
| **Purpose** | Get dashboard KPI counts |
| **Auth** | Required |
| **Success Response** | `200` — `{ "data": { "total_motors": N, "rewinding": N, "mechanical_repair": N, "testing": N, "finished": N, "ready_for_dispatch": N, "today_inward": N, "today_dispatch": N } }` |

#### `GET /api/dashboard/low-stock`
| Attribute | Detail |
|-----------|--------|
| **Purpose** | Materials below reorder level |
| **Auth** | Required |
| **Success Response** | `200` — Array of low-stock materials |

#### `GET /api/dashboard/pending-jobs`
| Attribute | Detail |
|-----------|--------|
| **Purpose** | Pending jobs grouped by age |
| **Auth** | Required |
| **Success Response** | `200` — Jobs grouped by age buckets |

#### `GET /api/dashboard/copper-stock-summary`
| Attribute | Detail |
|-----------|--------|
| **Purpose** | Copper stock summary by major SWG |
| **Auth** | Required |
| **Success Response** | `200` — Array of SWG with current totals |

---

### 6.14 Report APIs

All report endpoints follow the pattern: `GET /api/reports/{report-name}`

| Endpoint | Purpose | Key Params |
|----------|---------|-----------|
| `GET /api/reports/motor-stock` | Current motor stock by status/location | `status`, `location_id`, `customer_id` |
| `GET /api/reports/motor-pending` | Pending motors with age | `customer_id`, `status` |
| `GET /api/reports/daily-inward` | Motors received on date | `date` |
| `GET /api/reports/daily-dispatch` | Motors dispatched on date | `date` |
| `GET /api/reports/copper-stock` | Copper SWG opening/closing | `date_from`, `date_to`, `swg` |
| `GET /api/reports/material-stock` | Current material balances | `category`, `search` |
| `GET /api/reports/motor-consumption` | Material consumption per motor | `motor_id` (required) |
| `GET /api/reports/technician-work` | Work by technician | `user_id`, `date_from`, `date_to` |
| `GET /api/reports/rework` | Rework history | `date_from`, `date_to` |
| `GET /api/reports/low-stock` | Below reorder level | — |
| `GET /api/reports/stock-adjustments` | Adjustment history | `date_from`, `date_to`, `material_id` |
| `GET /api/reports/completed-not-dispatched` | Finished but not dispatched | — |

All report APIs:
- **Auth:** Required
- **Authorization:** admin, management, supervisor, storekeeper (varies per report)
- **Support:** Pagination, CSV/PDF export via `?export=csv|pdf`
- **Success:** `200`

---

### 6.15 Audit Log APIs

#### `GET /api/audit-logs`
| Attribute | Detail |
|-----------|--------|
| **Purpose** | List audit log entries |
| **Auth** | Required |
| **Authorization** | admin, management, supervisor |
| **Query Params** | `user_id`, `module`, `action`, `date_from`, `date_to`, `page`, `per_page` |
| **Success Response** | `200` — Paginated audit logs |

---

## 7. Dependency & Flow Diagram

### Data Flow Architecture

```mermaid
flowchart TD
    subgraph "Setup (Phase 1)"
        A1[User & Role Management] --> A2[Permissions Setup]
        A3[Customer Master]
        A4[Supplier Master]
        A5[Location Master]
        A6[Process Master]
        A7[Reason Master]
        A8[Material Master]
    end

    subgraph "Barcode & Stock (Phase 2)"
        B1[Material Inward] --> B2[Lot + Barcode Created]
        B3[Motor Inward] --> B4[Motor ID + Barcode Created]
        B4 --> B5[Job Card Auto-Created]
    end

    subgraph "Job Card & Movement (Phase 3)"
        B5 --> C1[Motor Status Movement]
        C1 -->|Scan| C2[Location Update]
        C1 --> C3[Process Activity Logged]
    end

    subgraph "Material Consumption (Phase 4)"
        D1[Scan Motor] --> D2[Scan Material]
        D2 --> D3[Issue Material]
        D3 --> D4[Stock Deducted]
        D5[Return Material] --> D6[Stock Restored]
        D4 --> D7[Consumption = Issued - Returned]
    end

    subgraph "Testing & Dispatch (Phase 5)"
        E1[Motor → TESTING Status] --> E2[Enter Test Results]
        E2 -->|Pass| E3[Motor → FINISHED]
        E2 -->|Fail/Rework| E4[Motor → REWORK]
        E3 --> E5[Scan into Finished Stock]
        E5 --> E6[Motor → READY_FOR_DISPATCH]
        E6 --> E7[Dispatch: Scan + Record]
        E7 --> E8[Motor → DISPATCHED / Job Closed]
    end

    subgraph "Reports & Audit (Phase 6-7)"
        F1[Dashboard KPIs]
        F2[Stock Reports]
        F3[Motor Reports]
        F4[Consumption Reports]
        F5[Audit Trail]
        F6[Stock Reconciliation]
    end

    A8 --> B1
    A3 --> B3
    A5 --> B3
    A5 --> B1
    A4 --> B1
    B5 --> D1
    B2 --> D2
    C3 --> E1
    E8 --> F1
    D7 --> F4
    D4 --> F2
```

### Authentication & Authorization Flow

```mermaid
sequenceDiagram
    participant U as User
    participant F as Frontend
    participant A as API
    participant M as Middleware
    participant DB as Database

    U->>F: Login (email + password)
    F->>A: POST /api/auth/login
    A->>DB: Verify credentials
    DB-->>A: User record
    A->>A: Check is_active
    A->>DB: Create Sanctum token
    A-->>F: Token + User + Permissions
    F->>F: Store token, cache permissions
    F-->>U: Redirect to Dashboard

    Note over F,A: Subsequent requests
    U->>F: Action (e.g., Issue Material)
    F->>F: Check frontend permissions
    F->>A: API request + Bearer token
    A->>M: auth:sanctum middleware
    M->>DB: Validate token
    M->>M: Check role permission
    alt Authorized
        M->>A: Proceed
        A->>DB: Execute business logic
        A-->>F: 200/201 Success
    else Unauthorized
        M-->>F: 403 Forbidden
    end
```

### Motor Lifecycle Flow

```mermaid
stateDiagram-v2
    [*] --> RECEIVED: Motor Inward
    RECEIVED --> INSPECTION: Move
    INSPECTION --> DISMANTLING: Move
    DISMANTLING --> REWINDING: Move
    DISMANTLING --> MECHANICAL_REPAIR: Move
    REWINDING --> MECHANICAL_REPAIR: Move
    MECHANICAL_REPAIR --> MACHINING: Move
    MECHANICAL_REPAIR --> BALANCING: Move
    MACHINING --> BALANCING: Move
    BALANCING --> VARNISHING_VPI: Move
    VARNISHING_VPI --> TESTING: Move
    REWINDING --> TESTING: Move (skip if not needed)
    TESTING --> FINISHED: Test Pass
    TESTING --> REWORK: Test Fail
    REWORK --> REWINDING: Redo work
    REWORK --> TESTING: Retest
    FINISHED --> READY_FOR_DISPATCH: Scan into finished stock
    READY_FOR_DISPATCH --> DISPATCHED: Dispatch scan
    DISPATCHED --> [*]

    RECEIVED --> CANCELLED: Cancel with reason
    INSPECTION --> CANCELLED: Cancel with reason
    DISMANTLING --> CANCELLED: Cancel with reason
    CANCELLED --> [*]
```

### Material Transaction Flow

```mermaid
flowchart LR
    A[Material Inward<br>+100 kg] --> B[Store Stock<br>Balance: 100 kg]
    B --> C{Issue to Motor<br>-12.5 kg}
    C --> D[Store Stock<br>Balance: 87.5 kg]
    C --> E[Motor Consumption<br>Issued: 12.5 kg]
    E --> F{Return Unused<br>+1.2 kg}
    F --> G[Store Stock<br>Balance: 88.7 kg]
    F --> H[Motor Consumption<br>Actual: 11.3 kg]
    D --> I{Stock Adjustment<br>-0.5 kg scrap}
    I --> J[Store Stock<br>Balance: 88.2 kg]
```

---

## 8. Development Phases

### Phase 1 — Basic Setup (Foundation)
| # | Task | Dependencies | Priority |
|---|------|-------------|----------|
| 1.1 | Database migrations (all tables) | None | P0 |
| 1.2 | Eloquent models + relationships | 1.1 | P0 |
| 1.3 | Seeder for roles, permissions, default admin user | 1.2 | P0 |
| 1.4 | Auth API (login/logout/me) + Sanctum setup | 1.3 | P0 |
| 1.5 | Authorization middleware + permission checking | 1.4 | P0 |
| 1.6 | Base Blade layout (header, footer, sidebar, main) | None | P0 |
| 1.7 | Login page UI | 1.6 | P0 |
| 1.8 | Dashboard page (shell) | 1.7 | P0 |
| 1.9 | User Management CRUD (API + UI) | 1.5 | P0 |
| 1.10 | Role & Permission Management (API + UI) | 1.9 | P0 |
| 1.11 | Customer Master CRUD (API + UI) | 1.5 | P0 |
| 1.12 | Supplier Master CRUD (API + UI) | 1.5 | P0 |
| 1.13 | Location Master CRUD (API + UI) | 1.5 | P0 |
| 1.14 | Process Master CRUD (API + UI) | 1.5 | P0 |
| 1.15 | Reason Master CRUD (API + UI) | 1.5 | P0 |
| 1.16 | Material Master CRUD (API + UI) | 1.5 | P0 |
| 1.17 | Audit Log service (automatic logging) | 1.2 | P0 |
| 1.18 | Home Screen (quick action buttons) | 1.7 | P1 |

### Phase 2 — Barcode & Stock
| # | Task | Dependencies | Priority |
|---|------|-------------|----------|
| 2.1 | Barcode generation service (Code128/QR) | None | P0 |
| 2.2 | Barcode print label template | 2.1 | P0 |
| 2.3 | Barcode universal lookup API | 2.1 | P0 |
| 2.4 | Material Inward (API + UI) | 1.16, 2.1 | P0 |
| 2.5 | Motor Inward (API + UI) + auto Job Card | 1.11, 2.1 | P0 |
| 2.6 | Barcode scanner component (reusable) | 2.3 | P0 |
| 2.7 | Motor List / Search page | 2.5 | P0 |
| 2.8 | Material Lot list page | 2.4 | P0 |

### Phase 3 — Job Card & Movement
| # | Task | Dependencies | Priority |
|---|------|-------------|----------|
| 3.1 | Job Card API (CRUD + close + cancel) | 2.5 | P0 |
| 3.2 | Job Card Detail UI | 3.1 | P0 |
| 3.3 | Motor Movement API | 2.5 | P0 |
| 3.4 | Motor Movement UI (scan + status update) | 3.3, 2.6 | P0 |
| 3.5 | Motor Detail / History page | 3.3 | P0 |
| 3.6 | Process Activity recording | 3.1, 1.14 | P1 |

### Phase 4 — Material Consumption
| # | Task | Dependencies | Priority |
|---|------|-------------|----------|
| 4.1 | Material Issue API | 2.4, 2.5 | P0 |
| 4.2 | Material Issue UI (scan workflow) | 4.1, 2.6 | P0 |
| 4.3 | Material Return API | 4.1 | P0 |
| 4.4 | Material Return UI | 4.3, 2.6 | P0 |
| 4.5 | Consumption calculation (issued - returned) | 4.3 | P0 |
| 4.6 | Stock Adjustment API + UI | 2.4 | P1 |

### Phase 5 — Testing & Dispatch
| # | Task | Dependencies | Priority |
|---|------|-------------|----------|
| 5.1 | Test Record API | 3.1 | P0 |
| 5.2 | Testing UI | 5.1, 2.6 | P0 |
| 5.3 | Finished Stock page | 3.3 | P0 |
| 5.4 | Dispatch API | 5.1 | P0 |
| 5.5 | Dispatch UI | 5.4, 2.6 | P0 |

### Phase 6 — Reports & Dashboard
| # | Task | Dependencies | Priority |
|---|------|-------------|----------|
| 6.1 | Dashboard KPI APIs | 2.5, 2.4 | P0 |
| 6.2 | Dashboard UI (full) | 6.1 | P0 |
| 6.3 | Report APIs (all 12 reports) | All Phase 1-5 | P0 |
| 6.4 | Report UI pages | 6.3 | P0 |
| 6.5 | CSV/PDF export service | 6.3 | P1 |
| 6.6 | Reports Dashboard page | 6.4 | P0 |

### Phase 7 — Controls & Polish
| # | Task | Dependencies | Priority |
|---|------|-------------|----------|
| 7.1 | Stock Reconciliation API + UI | 4.1 | P0 |
| 7.2 | Audit Trail viewer (API + UI) | 1.17 | P0 |
| 7.3 | Barcode reprint functionality | 2.1 | P1 |
| 7.4 | Exception handling (§26 special cases) | All | P1 |
| 7.5 | Rate limiting on auth endpoints | 1.4 | P1 |
| 7.6 | Final responsive UI pass | All UI | P1 |
| 7.7 | End-to-end acceptance test (§28) | All | P0 |

---

## 9. Testing Checklist

### Authentication & Authorization Tests
| # | Test Case | Type | Expected Result |
|---|-----------|------|-----------------|
| T001 | Login with valid credentials | Happy path | 201, token returned |
| T002 | Login with invalid password | Error | 401, "Invalid credentials" |
| T003 | Login with non-existent email | Error | 401, "Invalid credentials" |
| T004 | Login with deactivated account | Error | 403, "Account deactivated" |
| T005 | Login with empty fields | Validation | 422, field errors |
| T006 | Access protected endpoint without token | Auth | 401 |
| T007 | Access admin-only endpoint as storekeeper | Authorization | 403 |
| T008 | Logout and reuse old token | Auth | 401 |
| T009 | Multiple concurrent sessions | Edge case | Both valid |

### Master Data Tests (per master)
| # | Test Case | Type | Expected Result |
|---|-----------|------|-----------------|
| T010 | Create with valid data | Happy path | 201 |
| T011 | Create with missing required fields | Validation | 422 |
| T012 | Create with duplicate unique field | Conflict | 409 |
| T013 | Update with valid data | Happy path | 200 |
| T014 | Update non-existent record | Not found | 404 |
| T015 | Toggle status active/inactive | Happy path | 200 |
| T016 | List with search filter | Happy path | 200, filtered results |
| T017 | List with pagination | Happy path | 200, correct page |
| T018 | Unauthorized user attempts CRUD | Authorization | 403 |

### Motor Inward Tests
| # | Test Case | Type | Expected Result |
|---|-----------|------|-----------------|
| T020 | Inward with all required fields | Happy path | 201, Motor ID + Job Card created |
| T021 | Inward with missing customer | Validation | 422 |
| T022 | Inward with missing complaint | Validation | 422 |
| T023 | Generated Motor ID is unique | Integrity | Unique sequential ID |
| T024 | Generated barcode is unique | Integrity | Unique barcode |
| T025 | Job Card auto-created on inward | Business logic | Job exists, linked to motor |
| T026 | Motor initial status is RECEIVED | Business logic | status = RECEIVED |
| T027 | Audit log created for inward | Audit | Log entry exists |

### Material Inward Tests
| # | Test Case | Type | Expected Result |
|---|-----------|------|-----------------|
| T030 | Inward with valid data | Happy path | 201, Lot created |
| T031 | Inward with quantity = 0 | Validation | 422, quantity must be > 0 |
| T032 | Inward with negative quantity | Validation | 422 |
| T033 | Inward with more than 3 decimal places | Validation | 422 |
| T034 | Lot barcode is unique | Integrity | Unique |
| T035 | Stock transaction of type 'inward' created | Business logic | Transaction exists |

### Material Issue Tests
| # | Test Case | Type | Expected Result |
|---|-----------|------|-----------------|
| T040 | Issue within available stock | Happy path | 201, stock deducted |
| T041 | Issue exceeding available stock (no override) | Business rule | 422, insufficient stock |
| T042 | Issue exceeding stock with override (authorized) | Override | 201, is_override = true |
| T043 | Issue exceeding stock with override (unauthorized) | Authorization | 403 |
| T044 | Issue to DISPATCHED motor | Business rule | 422/409, cannot issue |
| T045 | Issue to CANCELLED motor | Business rule | 422/409, cannot issue |
| T046 | Issue with quantity 0 | Validation | 422 |
| T047 | Issue with decimal quantity (e.g., 8.500) | Happy path | 201 |
| T048 | Balance after transaction is correct | Integrity | balance_after matches |
| T049 | Issue linked to correct motor and job card | Business logic | FK relationships correct |

### Material Return Tests
| # | Test Case | Type | Expected Result |
|---|-----------|------|-----------------|
| T050 | Return within issued quantity | Happy path | 201, stock restored |
| T051 | Return exceeding issued quantity | Validation | 422 |
| T052 | Return for motor with no issues | Validation | 422, nothing to return |
| T053 | Consumption calculation correct | Business logic | consumption = issued - returned |
| T054 | Multiple partial returns | Edge case | Cumulative return ≤ issued |

### Motor Movement Tests
| # | Test Case | Type | Expected Result |
|---|-----------|------|-----------------|
| T060 | Move motor to valid next status | Happy path | 200 |
| T061 | Move DISPATCHED motor | Business rule | 409, cannot move |
| T062 | Movement history recorded | Business logic | Motor movement entry created |
| T063 | Correction requires reason | Validation | 422 if reason missing |
| T064 | Motor location updated | Business logic | location_id updated |

### Testing Module Tests
| # | Test Case | Type | Expected Result |
|---|-----------|------|-----------------|
| T070 | Enter test results — PASS | Happy path | 201, motor → FINISHED |
| T071 | Enter test results — FAIL | Happy path | 201, motor → REWORK |
| T072 | Enter test results — REWORK | Happy path | 201, motor → REWORK |
| T073 | Test motor not in TESTING status | Business rule | 409 |
| T074 | Multiple test records for same motor | Edge case | All preserved in history |

### Dispatch Tests
| # | Test Case | Type | Expected Result |
|---|-----------|------|-----------------|
| T080 | Dispatch READY_FOR_DISPATCH motor | Happy path | 201, motor → DISPATCHED |
| T081 | Dispatch non-ready motor | Business rule | 409 |
| T082 | Duplicate dispatch same motor | Business rule | 409, already dispatched |
| T083 | Dispatch without completed testing | Business rule | 409 |
| T084 | Job card closed after dispatch | Business logic | job status = closed |
| T085 | Dispatched motor not in physical stock | Business logic | Not returned in active queries |

### Stock Reconciliation Tests
| # | Test Case | Type | Expected Result |
|---|-----------|------|-----------------|
| T090 | Create reconciliation with differences | Happy path | 201 |
| T091 | Approve reconciliation | Happy path | 200, adjustments applied |
| T092 | Approve already-approved reconciliation | Conflict | 409 |
| T093 | Adjustment creates audit record | Audit | Log entry exists |

### Report Tests
| # | Test Case | Type | Expected Result |
|---|-----------|------|-----------------|
| T100 | Each report returns correct data shape | Happy path | 200, valid data |
| T101 | Reports with no data | Empty state | 200, empty array |
| T102 | Reports with date filters | Filter | Correct date range |
| T103 | CSV export produces valid file | Export | Downloadable CSV |

### UI State Tests
| # | Test Case | Type | Expected Result |
|---|-----------|------|-----------------|
| T110 | Loading states shown during API calls | UX | Spinner/skeleton visible |
| T111 | Empty states with helpful message | UX | "No records found" or similar |
| T112 | Success toast on successful operations | UX | Toast appears |
| T113 | Validation errors displayed per field | UX | Inline error messages |
| T114 | 403 error shows "Access Denied" | UX | Friendly message, no raw error |
| T115 | 404 error shows "Not Found" | UX | Friendly message |
| T116 | 500 error shows generic message | UX | "Something went wrong" |
| T117 | Network failure handled gracefully | UX | Retry option or message |
| T118 | Responsive layout on mobile/tablet | Responsive | All screens usable |
| T119 | Role-based menu/button visibility | Permissions | Hidden elements for unauthorized |

### End-to-End Acceptance Test (§28)
| # | Step | Verification |
|---|------|-------------|
| T120 | Receive one motor and generate barcode | Motor ID created, barcode printable |
| T121 | Create Job Card | Job card linked to motor |
| T122 | Issue two different copper sizes using scan | Stock deducted from both lots |
| T123 | Return unused copper | Balance auto-updated |
| T124 | Verify actual consumption | Consumption = issued - returned |
| T125 | Move motor through 3 stages | Status history shows 3 movements |
| T126 | Enter testing results — PASS | Motor → FINISHED |
| T127 | Move to finished stock | Motor → READY_FOR_DISPATCH |
| T128 | Dispatch by scanning barcode | Motor → DISPATCHED, job closed |
| T129 | Search Motor ID — see complete history | All records connected |
| T130 | Run copper stock report | Balance matches physical |
| T131 | Perform stock adjustment + verify audit | Adjustment + audit record visible |

---

## 10. Open Questions & Ambiguities

> [!WARNING]
> The following items require clarification before implementation decisions can be made.

| # | Question | Ref. Section | Impact |
|---|----------|-------------|--------|
| Q1 | **Motor status transitions** — Should the system enforce strict linear status transitions, or can a motor skip stages (e.g., go directly from DISMANTLING to TESTING)? | §14 | Motor movement validation logic |
| Q2 | **Testing configurability** — "Configurable so Kranti Engineers can decide which tests are mandatory for each job type" — Does this require a separate configuration UI, or can it be done via settings/seed? | §15 | Additional UI/API for test configuration |
| Q3 | **Photo storage** — Maximum photos per motor? File size limits? Should photos be stored on local disk or cloud storage? | §8 | Storage strategy |
| Q4 | **Barcode format** — Code128 or QR Code? What physical label size is used? | §7 | Barcode generation library choice |
| Q5 | **Multi-unit materials** — Are any materials tracked by unit other than weight (e.g., bearings by pieces)? The document says "copper by weight" but mentions "other materials" broadly. | §10, §11 | Material master unit handling |
| Q6 | **Concurrent coils** — Can multiple copper lots of the same SWG exist simultaneously? (The schema supports this, but UI flow should clarify which lot is selected during issue.) | §11 | Material issue UI workflow |
| Q7 | **Approval workflow** — Should stock adjustments require explicit supervisor approval before being applied, or is supervisor performing the adjustment sufficient? | §21, §26 | Approval queue feature |
| Q8 | **Motor re-entry** — Can the same physical motor come back for a second repair (new Job Card)? If so, does it get a new Motor ID or reuse the old one? | §5, §8 | Motor ID uniqueness rules |
| Q9 | **Offline/mobile** — Is offline barcode scanning needed in the first version? The requirements mention mobile scanning but also mark "Mobile app with offline mode" as future scope. | §7, §33 | Scope decision |
| Q10 | **Report export formats** — PDF and/or CSV? Any specific PDF template requirements? | §18 | Export library choice |

> [!NOTE]
> Implementation should proceed with documented assumptions for Q1-Q10 where reasonable, but **no business rule assumptions** should be made without explicit confirmation from the Kranti Engineers team.

---

> [!TIP]
> **Recommended assumptions (pending confirmation):**
> - Q1: Allow flexible transitions with supervisor override, but log all non-standard transitions
> - Q4: Use Code128 for motor labels (compact), QR for material lots (supports more data)
> - Q5: Support both weight (kg) and piece (pcs) units — already in material master design
> - Q6: Yes, multiple lots per SWG — UI shows lot list sorted by oldest-first (FIFO)
> - Q8: New Motor ID for new job; link via customer_serial_no for history
> - Q9: Web-only for v1; mobile browser compatible but no offline mode
