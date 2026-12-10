# Kranti Engineers — Workshop Inventory & Motor Repair ERP
## Client User Manual & Standard Operating Procedures (SOP)

**Document Version:** 1.0  
**Target System:** Kranti Engineers ERP Platform  
**Date:** October 2026  

---

## Table of Contents
1. [Introduction & Purpose](#1-introduction--purpose)
2. [System Roles & Access Matrix](#2-system-roles--access-matrix)
3. [End-to-End Workflow Diagram](#3-end-to-end-workflow-diagram)
4. [Master Data Management](#4-master-data-management)
5. [Standard Operating Procedures (Step-by-Step)](#5-standard-operating-procedures-step-by-step)
   - [SOP 1: Motor Inward & Barcoding](#sop-1-motor-inward--barcoding)
   - [SOP 2: Material & Copper Wire Inward](#sop-2-material--copper-wire-inward)
   - [SOP 3: Job Card Creation & Allocation](#sop-3-job-card-creation--allocation)
   - [SOP 4: Material Requisition & Issue to Job](#sop-4-material-requisition--issue-to-job)
   - [SOP 5: Material Return to Store](#sop-5-material-return-to-store)
   - [SOP 6: Workshop Process Progress & Tracking](#sop-6-workshop-process-progress--tracking)
   - [SOP 7: Quality Testing & Inspection](#sop-7-quality-testing--inspection)
   - [SOP 8: Finished Stock & Dispatch](#sop-8-finished-stock--dispatch)
   - [SOP 9: Daily Stock Reconciliation](#sop-9-daily-stock-reconciliation)
6. [Barcodes & QR Code Guidelines](#6-barcodes--qr-code-guidelines)
7. [Reports & Management Dashboard](#7-reports--management-dashboard)
8. [Troubleshooting & FAQs](#8-troubleshooting--faqs)

---

## 1. Introduction & Purpose

The **Kranti Engineers Workshop Inventory & Motor Repair ERP** is designed to streamline workshop activities for industrial motor rewinding, maintenance, and precision copper wire stock tracking.

### Key Objectives:
- **Zero Material Leakage:** High-precision tracking of copper wire (grams and kg with decimal accuracy) and workshop supplies.
- **Traceability:** Barcode/QR identification for every customer motor from the gate to final dispatch.
- **Job Card Integrity:** Complete recording of labor, technicians, process milestones, test parameters, and consumed components.
- **Real-Time Visibility:** Transparent status updates for customer queries regarding motor repair progress.

---

## 2. System Roles & Access Matrix

The system enforces strict Role-Based Access Control (RBAC):

| Role | Responsibilities | Key Screens Accessible |
| :--- | :--- | :--- |
| **System Administrator** | User accounts, role definitions, system parameters, audit trails. | Master Data, User Management, Audit Logs, Settings |
| **Management** | Workshop throughput analytics, pending repair monitoring, profitability. | Dashboard, Reports, Analytics, Audit Trail (Read-only) |
| **Supervisor** | Technician job assignments, rework decisions, stock write-offs. | Job Cards, Process Workflow, Rework Bay, Approvals |
| **Storekeeper** | Inward receipt of motors/spares, material issues, returns, stock count. | Motor Inward, Material Inward, Issue/Return, Reconciliation |
| **Technician** | Work logging, process status, spare consumption requests. | My Job Cards, Process Checklist, Material Request |
| **Testing User** | Testing bay measurements (IR, HV, Resistance, Vibration, No-Load). | Quality Bay, Test Certificates, Pass/Fail Decision |
| **Dispatch User** | Final packaging confirmation, delivery challans, customer dispatch. | Finished Goods, Gate Pass, Dispatch Challan |

---

## 3. End-to-End Workflow Diagram

```
[Customer Motor Arrives]
          │
          ▼
┌─────────────────────────┐
│   1. Motor Inward       │ ──► [Generate Motor Barcode / Job Tag]
└─────────────────────────┘
          │
          ▼
┌─────────────────────────┐
│   2. Job Card Created   │ ──► [Initial Inspection, Scope of Work]
└─────────────────────────┘
          │
          ├─────────────────────────────────────────┐
          │                                         │
          ▼                                         ▼
┌─────────────────────────┐               ┌─────────────────────────┐
│  3. Workshop Processes  │               │ 4. Store Operations     │
│   - Dismantling         │               │   - Issue Copper / Wire │
│   - Stripping / Rewind  │ ◄──────────── │   - Return Excess Wire  │
│   - Varnishing / Baking │               └─────────────────────────┘
│   - Assembly            │
└─────────────────────────┘
          │
          ▼
┌─────────────────────────┐
│   5. Quality Testing    │ ──► [FAIL/REWORK: Sent back to Supervisor]
└─────────────────────────┘
          │ (PASS)
          ▼
┌─────────────────────────┐
│  6. Finished Goods Bay  │ ──► [Stored in Rack Location]
└─────────────────────────┘
          │
          ▼
┌─────────────────────────┐
│  7. Customer Dispatch   │ ──► [Generate Delivery Challan / Invoice Ready]
└─────────────────────────┘
```

---

## 4. Master Data Management

Before starting daily transactions, ensure masters are properly configured:

1. **Customers:** Enter Company Name, GSTIN, Contact Person, Phone, Email, Billing & Shipping addresses.
2. **Suppliers:** Add copper suppliers, varnish suppliers, and bearings vendors.
3. **Materials & Copper Master:**
   - Define materials with Category (e.g., *Copper Wire, Insulating Paper, Varnish, Bearings, Terminal Plate*).
   - Configure copper gauges (SWG 16 to SWG 36) with accurate tare weight rules and unit of measure (Kg / Meters / Pieces).
   - Set Minimum Reorder Levels to enable automatic dashboard low-stock warnings.
4. **Workshop Locations:** Configure physical bays (e.g., `Inward Bay`, `Rewinding Table 1`, `Baking Oven A`, `Testing Bay`, `Finished Rack R1`).
5. **Process Master:** Ensure standard milestones are mapped: Dismantling -> Stripping -> Rewinding -> Varnish/Bake -> Assembly -> Final Testing.

---

## 5. Standard Operating Procedures (Step-by-Step)

### SOP 1: Motor Inward & Barcoding
- **Actor:** Storekeeper / Inward Clerk
- **When:** Whenever a customer delivers a motor for repair or rewinding.
- **Steps:**
  1. Navigate to **Motors > Inward Motor** (`/motors/create`).
  2. Select the **Customer** from the dropdown (or click *Add Customer* if first-time).
  3. Enter physical motor details:
     - Motor Serial Number / Nameplate Details.
     - Brand / Make (e.g., ABB, Siemens, Crompton, Kirloskar).
     - HP / KW rating, RPM, Frame size, Voltage, and Phase.
  4. Note the customer-reported fault (e.g., *Burnt winding, bearing noise, low insulation resistance*).
  5. Select incoming accessories (e.g., *With Pulley, With Coupling, Without Terminal Box Cover*).
  6. Click **Save & Generate Barcode**.
  7. Print the weatherproof Barcode label and attach it firmly to the motor frame.

---

### SOP 2: Material & Copper Wire Inward
- **Actor:** Storekeeper
- **When:** Delivery arrives from material vendors.
- **Steps:**
  1. Navigate to **Inventory > Material Inward** (`/inventory/inward`).
  2. Enter Vendor Name, Delivery Challan (DC) / Invoice Number, and Date.
  3. For Copper Wire rolls:
     - Select Gauge / SWG.
     - Enter Gross Weight, Spool/Bobbin Tare Weight.
     - The system auto-calculates Net Copper Weight with decimal precision.
  4. For consumables (Varnish, Sleeves, Nomex paper, Bearings):
     - Enter quantity, unit price, and designated warehouse shelf location.
  5. Click **Submit Inward Batch**. Stock balances will update in real time.

---

### SOP 3: Job Card Creation & Allocation
- **Actor:** Supervisor
- **When:** Motor has passed inward inspection and is scheduled for repair.
- **Steps:**
  1. Open **Job Cards > Create Job Card** (`/job-cards/create`) or click *Create Job* directly on the Inward Motor record.
  2. Assign the **Lead Technician** and designated workbench.
  3. Specify Repair Scope:
     - Full Stator Rewinding.
     - Rotor Balancing / Shaft Repair.
     - Bearing Replacement (Drive End / Non-Drive End).
     - Varnish, Heating & Baking.
  4. Specify Target Completion Date.
  5. Click **Create Job Card**. The system will allocate a unique Job Card ID (e.g., `JC-2026-0089`).

---

### SOP 4: Material Requisition & Issue to Job
- **Actor:** Storekeeper (authorized upon Technician's Job Card)
- **When:** Technician requires copper spools, insulation materials, or bearings for a job.
- **Steps:**
  1. Go to **Inventory > Issue Material** (`/inventory/issue`).
  2. Scan or enter the **Job Card ID**.
  3. Select the material item or scan the spool barcode.
  4. Enter the issued weight/quantity (e.g., `14.650 kg` SWG 21 copper).
  5. Click **Confirm Issue**.
  6. The stock ledger immediately transfers quantity from *General Store* to *Work-In-Progress (Job Card Costing)*.

---

### SOP 5: Material Return to Store
- **Actor:** Storekeeper
- **When:** Rewinding is complete and leftover unused copper spool or unneeded parts are returned.
- **Steps:**
  1. Go to **Inventory > Material Return** (`/inventory/return`).
  2. Enter or scan the **Job Card ID**.
  3. Select the item being returned.
  4. Place the leftover spool on the scale and record Net Return Weight.
  5. Click **Process Return**.
  6. The system recalculates *Actual Copper Consumed = Issued - Returned*. Scrap copper can be routed to the Scrap Bin ledger.

---

### SOP 6: Workshop Process Progress & Tracking
- **Actor:** Technician / Workshop Supervisor
- **When:** Completing individual work stages.
- **Steps:**
  1. Navigate to **Job Cards > My Active Jobs** (`/job-cards`).
  2. Open the motor's active Job Card.
  3. Update stage milestone:
     - Mark *Stripping & Data Recording* -> Complete.
     - Enter winding specifications: Turns per coil, Pitch, Connection type, Coil weight.
     - Mark *Rewinding & Insertion* -> Complete.
     - Mark *Varnishing & Oven Baking* (Record Oven Temperature & Hours).
     - Mark *Assembly & Mechanical Checks*.
  4. Click **Update Job Status**.

---

### SOP 7: Quality Testing & Inspection
- **Actor:** Testing Bay Engineer
- **When:** Motor is fully assembled and delivered to the testing station.
- **Steps:**
  1. Go to **Testing > New Test Record** (`/testing/create`).
  2. Scan the Motor Barcode or Job Card tag.
  3. Enter electrical and mechanical test readings:
     - **Insulation Resistance (Megger Test):** Phase-to-Phase and Phase-to-Earth (MΩ).
     - **High Voltage (HV / Hi-Pot) Test:** Applied kV, Leakage current (mA), Result.
     - **Resistance Balance:** R-Y, Y-B, B-R values (Ohms).
     - **No-Load Running Test:** Voltage (V), No-load Current (A) on all 3 phases, RPM, Vibration level (mm/s), Temperature rise.
     - **Direction of Rotation & Noise check**.
  4. Mark Decision:
     - **PASS:** System automatically advances motor to *Ready for Dispatch*.
     - **FAIL / REWORK:** Provide failure defect reason. System automatically alerts the Supervisor and routes the motor back to the workshop bay.
  5. Click **Save & Generate Quality Test Certificate**.

---

### SOP 8: Finished Stock & Dispatch
- **Actor:** Dispatch Officer / Storekeeper
- **When:** Customer arrives for pickup or logistics carrier collects the repaired motor.
- **Steps:**
  1. Navigate to **Dispatch > Record Dispatch** (`/dispatch/create`).
  2. Scan the Motor Barcode. The system verifies that Quality Testing has PASSED.
  3. Enter Dispatch Details:
     - Dispatch Mode: Customer Pickup / Company Vehicle / Transporter.
     - Vehicle Number & Driver / Representative Name & Contact.
     - Delivery Challan Number (auto-generated or manual book reference).
  4. Record customer sign-off or gate pass acknowledgment.
  5. Click **Confirm Dispatch**.
  6. Print the Delivery Challan & Attach the Quality Test Certificate. Motor status updates to `Dispatched`.

---

### SOP 9: Daily Stock Reconciliation
- **Actor:** Storekeeper & Supervisor
- **When:** Every evening or weekly store audit.
- **Steps:**
  1. Navigate to **Stock Reconciliation** (`/reconciliation`).
  2. Select Warehouse Category (e.g., *Copper Spool Rack*).
  3. Review the Software Book Quantity vs. physical count.
  4. If discrepancies exist, enter Physical Count and select a controlled reason code (*Cutting loss, Scrap variance, Measurement rounding*).
  5. Submit for Supervisor approval. Supervisor reviews and signs off adjustment.

---

## 6. Barcodes & QR Code Guidelines

1. **Format:** Standard Code-128 or QR Code formats are generated.
2. **Printer Recommendation:** Thermal transfer barcode printers (e.g., Zebra, TSC) using polyester or tear-resistant synthetic labels capable of resisting oil and heat.
3. **Scanners:** Standard USB or wireless 2D handheld barcode guns. Can also be scanned with Android/iOS tablet cameras.
4. **Motor Barcode Layout:** Contains Motor Serial No, Job Card No, Customer Name, and QR URL.

---

## 7. Reports & Management Dashboard

Navigate to **Reports** (`/reports`) to access analytics:
- **Motor Status Summary:** Live count of Inward, In-Progress, Testing, Ready, and Dispatched motors.
- **Job Card Turnaround Time (TAT):** Average days taken per motor repair by HP category.
- **Copper Consumption Report:** Theoretical wire required vs. actual wire consumed per job.
- **Customer History Ledger:** All motors repaired for a specific client over any date range.
- **Scrap & Variance Report:** Total scrap copper recorded versus reorder requirements.

---

## 8. Troubleshooting & FAQs

| Issue | Likely Cause | Solution |
| :--- | :--- | :--- |
| **Cannot dispatch motor** | Motor test status is pending or failed. | Complete the test record in Testing Bay and ensure it is marked as `PASS`. |
| **Material issue rejected due to insufficient stock** | Physical stock was received but not entered in Material Inward. | Perform Material Inward first to update current stock balance. |
| **Barcode scanner types random characters** | Scanner keyboard language mismatch. | Set barcode scanner mode to standard US Keyboard layout. |
| **Job Card not visible to Technician** | Lead technician assignment was left unassigned. | Supervisor must edit the Job Card and select the Technician. |
| **Forgot password** | Credentials locked or forgotten. | Contact System Administrator (`admin@krantierp.com`) to reset password in User Master. |

---
*End of User Manual & SOP Guide.*
