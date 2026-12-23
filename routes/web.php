<?php

use App\Http\Controllers\AlertController;
use App\Http\Controllers\AttendanceController;
use App\Http\Controllers\AuditLogController;
use App\Http\Controllers\AuthController;
use App\Http\Controllers\BarcodeController;
use App\Http\Controllers\CopperController;
use App\Http\Controllers\CustomerController;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\DispatchController;
use App\Http\Controllers\EmployeeAdvanceController;
use App\Http\Controllers\FinishedStockController;
use App\Http\Controllers\InventoryOperationController;
use App\Http\Controllers\MaterialInventoryController;
use App\Http\Controllers\InvoiceController;
use App\Http\Controllers\JobCardController;
use App\Http\Controllers\JobTypeController;
use App\Http\Controllers\LocationController;
use App\Http\Controllers\MaterialCategoryController;
use App\Http\Controllers\MaterialController;
use App\Http\Controllers\MotorController;
use App\Http\Controllers\PasswordResetController;
use App\Http\Controllers\PayrollController;
use App\Http\Controllers\ProcessController;
use App\Http\Controllers\PurchaseOrderController;
use App\Http\Controllers\QuotationController;
use App\Http\Controllers\ReasonController;
use App\Http\Controllers\ReconciliationController;
use App\Http\Controllers\ReportController;
use App\Http\Controllers\RewindingSpecController;
use App\Http\Controllers\ProfileController;
use App\Http\Controllers\RoleController;
use App\Http\Controllers\StaffWorkController;
use App\Http\Controllers\SupplierController;
use App\Http\Controllers\TestConfigController;
use App\Http\Controllers\TestingController;
use App\Http\Controllers\UserController;
use App\Http\Controllers\VendorWorkPriceController;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Route;

/*
|--------------------------------------------------------------------------
| Web Routes
|--------------------------------------------------------------------------
*/

Route::get('/', function () {
    if (Auth::check()) {
        return redirect()->route('dashboard');
    }
    return redirect()->route('login');
});

// Authentication
Route::get('/login', [AuthController::class, 'showLogin'])->name('login');
Route::get('/login/captcha', [AuthController::class, 'captcha'])->name('login.captcha');
Route::post('/login', [AuthController::class, 'login']);
Route::post('/logout', [AuthController::class, 'logout'])->name('logout');
Route::get('/forgot-password', [PasswordResetController::class, 'requestForm'])->name('password.request');
Route::post('/forgot-password', [PasswordResetController::class, 'send'])->name('password.email');
Route::get('/reset-password/{token}', [PasswordResetController::class, 'resetForm'])->name('password.reset');
Route::post('/reset-password', [PasswordResetController::class, 'reset'])->name('password.update');

// Authenticated Routes (prevent.back stops browser Back from showing cached pages after logout)
Route::middleware(['auth', 'prevent.back'])->group(function () {
    // Universal Barcode Lookup
    Route::get('/api/barcode/lookup/{code}', [BarcodeController::class, 'lookup'])->name('barcode.lookup');

    // Dashboard - all authenticated roles
    Route::get('/dashboard', [DashboardController::class, 'index'])->name('dashboard');

    // User Profile - all authenticated roles
    Route::get('/profile', [ProfileController::class, 'edit'])->name('profile.edit');
    Route::put('/profile', [ProfileController::class, 'update'])->name('profile.update');
    Route::put('/profile/password', [ProfileController::class, 'updatePassword'])->name('profile.password');

    Route::get('/alerts', [AlertController::class, 'index'])->name('alerts.index');
    Route::post('/alerts/read-all', [AlertController::class, 'readAll'])->name('alerts.read-all');
    Route::post('/alerts/{alert}/read', [AlertController::class, 'read'])->name('alerts.read');

    Route::get('/customers/{customer}/history', [CustomerController::class, 'history'])
        ->middleware('permission:motors.view')
        ->name('customers.history');

    Route::get('/motors/inward', [MotorController::class, 'inward'])->middleware('permission:motors.inward')->name('motors.inward');
    Route::post('/motors/inward', [MotorController::class, 'storeInward'])->middleware('permission:motors.inward')->name('motors.inward.store');
    Route::get('/job-types', [JobTypeController::class, 'index'])->middleware('permission:motors.inward')->name('job-types.index');
    Route::get('/motors/{motor}/edit', [MotorController::class, 'edit'])->middleware('permission:motors.edit')->name('motors.edit');
    Route::put('/motors/{motor}', [MotorController::class, 'update'])->middleware('permission:motors.edit')->name('motors.update');

    // Motor Stage Movement
    Route::middleware('permission:motors.move')->group(function () {
        Route::get('/motors/movement', [MotorController::class, 'movement'])->name('motors.movement');
        Route::post('/motors/{motor}/move', [MotorController::class, 'move'])->name('motors.move');
    });

    // Motors View & History
    Route::middleware('permission:motors.view')->group(function () {
        Route::get('/motors', [MotorController::class, 'index'])->name('motors.index');
        Route::get('/motors/{motor}', [MotorController::class, 'show'])->name('motors.show');
    });

    // Job Cards View
    Route::middleware('permission:job_cards.view')->group(function () {
        Route::get('/job-cards', [JobCardController::class, 'index'])->name('job-cards.index');
        Route::get('/my-jobs', [JobCardController::class, 'mine'])->name('job-cards.mine');
        Route::get('/job-cards/{jobCard}', [JobCardController::class, 'show'])->name('job-cards.show');
        Route::get('/job-cards/{jobCard}/print', [JobCardController::class, 'print'])->name('job-cards.print');
        Route::get('/job-cards/{jobCard}/pdf', [JobCardController::class, 'pdf'])->name('job-cards.pdf');
        Route::get('/job-cards/{jobCard}/rewinding', [JobCardController::class, 'rewindingShow'])->name('job-cards.rewinding.show');
        Route::get('/job-cards/{jobCard}/rewinding/pdf', [JobCardController::class, 'rewindingPdf'])->name('job-cards.rewinding.pdf');
        Route::post('/job-cards/{jobCard}/rewinding/verify', [JobCardController::class, 'verifyRewindingPassword'])->name('job-cards.rewinding.verify');
        Route::post('/job-cards/{jobCard}/rewinding/lock', [JobCardController::class, 'lockRewinding'])->name('job-cards.rewinding.lock');
    });

    Route::post('/job-cards/rewinding/change-password', [JobCardController::class, 'changeRewindingPassword'])
        ->name('job-cards.rewinding.change-password');

    // Centralized Rewinding Specifications Module (Super Admin & Permitted Admins)
    Route::middleware('permission:rewinding_specs.view')->group(function () {
        Route::get('/rewinding-specifications', [RewindingSpecController::class, 'index'])->name('rewinding-specs.index');
        Route::post('/rewinding-specifications/verify', [RewindingSpecController::class, 'verifyPassword'])->name('rewinding-specs.verify');
        Route::post('/rewinding-specifications/lock', [RewindingSpecController::class, 'lock'])->name('rewinding-specs.lock');
        Route::get('/rewinding-specifications/export/excel', [RewindingSpecController::class, 'exportExcel'])->name('rewinding-specs.export.excel');
        Route::get('/rewinding-specifications/export/pdf', [RewindingSpecController::class, 'exportPdf'])->name('rewinding-specs.export.pdf');
    });

    // Job Card Work & Process Updates
    Route::middleware('permission:job_cards.update_work')->group(function () {
        Route::put('/job-cards/{jobCard}', [JobCardController::class, 'update'])->name('job-cards.update');
        Route::put('/job-cards/{jobCard}/rewinding', [JobCardController::class, 'updateRewinding'])->name('job-cards.rewinding.update');
        Route::post('/job-cards/{jobCard}/activity', [JobCardController::class, 'addProcessActivity'])->name('job-cards.activity');
        Route::post('/job-cards/{jobCard}/activity/{process}/assign', [JobCardController::class, 'assignProcessActivityUsers'])->name('job-cards.activity.assign');
        Route::post('/job-cards/{jobCard}/sync-stages', [JobCardController::class, 'syncStages'])->name('job-cards.sync-stages');
    });
    Route::post('/job-cards/{jobCard}/generate-quotation', [JobCardController::class, 'generateQuotation'])
        ->middleware('role:admin')
        ->name('job-cards.generate-quotation');

    // Job Card Final Inspection & Cancel
    Route::post('/job-cards/{jobCard}/final-inspection', [JobCardController::class, 'finalInspection'])
        ->middleware('permission:job_cards.final_inspection')
        ->name('job-cards.final-inspection');
    Route::post('/job-cards/{jobCard}/cancel', [JobCardController::class, 'cancel'])
        ->middleware('permission:job_cards.cancel')
        ->name('job-cards.cancel');

    // Material Inventory hub
    Route::middleware('permission:materials.view,materials.manage,materials.inward,materials.issue,materials.adjust,copper.view')->group(function () {
        Route::get('/inventory', [MaterialInventoryController::class, 'index'])->name('inventory.hub');
        Route::get('/inventory/overview', [MaterialInventoryController::class, 'overview'])->name('inventory.overview');
        Route::get('/inventory/stock', [MaterialInventoryController::class, 'stock'])->name('inventory.stock');
        Route::get('/inventory/history', [MaterialInventoryController::class, 'history'])->name('inventory.history');
        Route::get('/inventory/barcode/{code}', [MaterialInventoryController::class, 'barcode'])->where('code', '.*')->name('inventory.barcode');
        Route::get('/inventory/export/excel', [MaterialInventoryController::class, 'exportExcel'])->name('inventory.export.excel');
        Route::get('/inventory/export/pdf', [MaterialInventoryController::class, 'exportPdf'])->name('inventory.export.pdf');
    });
    Route::post('/inventory/stock-in', [MaterialInventoryController::class, 'stockIn'])->middleware('permission:materials.inward')->name('inventory.stock-in');
    Route::post('/inventory/stock-out', [MaterialInventoryController::class, 'stockOut'])->middleware('permission:materials.issue')->name('inventory.stock-out');
    Route::post('/inventory/transfer', [MaterialInventoryController::class, 'transfer'])->middleware('permission:materials.adjust,materials.inward')->name('inventory.transfer');
    Route::post('/inventory/adjust', [MaterialInventoryController::class, 'adjust'])->middleware('permission:materials.adjust')->name('inventory.adjust');

    // Material Inward & Issue
    Route::get('/materials/inward', [InventoryOperationController::class, 'inward'])->middleware('permission:materials.inward')->name('inventory.inward');
    Route::post('/materials/inward', [InventoryOperationController::class, 'storeInward'])->middleware('permission:materials.inward')->name('materials.inward.store');
    Route::get('/materials/issue', [InventoryOperationController::class, 'issue'])->middleware('permission:materials.issue')->name('inventory.issue');
    Route::post('/materials/issue', [InventoryOperationController::class, 'storeIssue'])->middleware('permission:materials.issue')->name('materials.issue.store');
    Route::put('/materials/issue/{transaction}', [InventoryOperationController::class, 'updateIssue'])->middleware('permission:materials.issue')->name('materials.issue.update');
    Route::delete('/materials/issue/{transaction}', [InventoryOperationController::class, 'destroyIssue'])->middleware('permission:materials.issue')->name('materials.issue.destroy');

    // Material Return
    Route::middleware('permission:materials.return')->group(function () {
        Route::get('/materials/return', [InventoryOperationController::class, 'returnView'])->name('inventory.return');
        Route::post('/materials/return', [InventoryOperationController::class, 'storeReturn'])->name('materials.return.store');
    });

    // Stock Adjustments + soft-cancel
    Route::middleware('permission:materials.adjust')->group(function () {
        Route::get('/stock-adjustments', [InventoryOperationController::class, 'adjustments'])->name('inventory.adjustments');
        Route::post('/stock-adjustments', [InventoryOperationController::class, 'storeAdjustment'])->name('stock-adjustments.store');
        Route::post('/stock-transactions/{transaction}/cancel', [InventoryOperationController::class, 'cancelTransaction'])->name('stock-transactions.cancel');
    });

    // Quality Testing
    Route::middleware('permission:testing.record')->group(function () {
        Route::get('/testing', [TestingController::class, 'index'])->name('testing.index');
        Route::post('/testing', [TestingController::class, 'store'])->name('testing.store');
    });
    Route::get('/motors/{motor}/test-certificate', [TestingController::class, 'certificate'])
        ->middleware('permission:motors.view')
        ->name('testing.certificate');

    // Finished Stock
    Route::middleware('permission:finished_stock.scan')->group(function () {
        Route::get('/finished-stock', [FinishedStockController::class, 'index'])->name('finished-stock.index');
        Route::post('/finished-stock/{motor}/mark-ready', [FinishedStockController::class, 'markReady'])->name('finished-stock.mark-ready');
    });

    // Outward Dispatch
    Route::middleware('permission:dispatch.record')->group(function () {
        Route::get('/dispatch', [DispatchController::class, 'index'])->name('dispatch.index');
        Route::post('/dispatch', [DispatchController::class, 'store'])->name('dispatch.store');
    });
    Route::get('/dispatch/{dispatch}/print', [DispatchController::class, 'print'])
        ->middleware('permission:motors.view')
        ->name('dispatch.print');

    // Stock Reconciliation
    Route::middleware('permission:stock_reconciliation.manage')->group(function () {
        Route::get('/stock-reconciliation', [ReconciliationController::class, 'index'])->name('stock-reconciliation.index');
        Route::post('/stock-reconciliation', [ReconciliationController::class, 'store'])->name('stock-reconciliation.store');
        Route::get('/stock-reconciliation/{reconciliation}', [ReconciliationController::class, 'show'])->name('stock-reconciliation.show');
    });
    Route::middleware('permission:stock_reconciliation.approve')->group(function () {
        Route::post('/stock-reconciliation/{reconciliation}/approve', [ReconciliationController::class, 'approve'])->name('stock-reconciliation.approve');
    });

    // Reports & Audit Trail
    Route::middleware('permission:reports.view')->group(function () {
        Route::get('/reports', [ReportController::class, 'index'])->name('reports.index');
        Route::get('/reports/export', [ReportController::class, 'export'])->name('reports.export');
        Route::get('/reports/pdf', [ReportController::class, 'exportPdf'])->name('reports.pdf');
    });
    Route::middleware('permission:audit_logs.view')->group(function () {
        Route::get('/audit-logs', [AuditLogController::class, 'index'])->name('audit-logs.index');
    });

    // Masters - Materials, Copper & Customers
    Route::middleware('permission:customers.view')->get('/customers', [CustomerController::class, 'index'])->name('customers.index');
    Route::middleware('permission:customers.print')->get('/customers/{customer}/print', [CustomerController::class, 'print'])->name('customers.print');

    Route::get('/materials', [MaterialController::class, 'index'])->middleware('permission:materials.view,materials.manage')->name('materials.index');
    Route::get('/material-categories', [MaterialCategoryController::class, 'page'])->middleware('permission:categories.view,categories.manage')->name('material-categories.index');
    Route::get('/copper', [CopperController::class, 'index'])->middleware('permission:copper.view,materials.manage')->name('copper.index');

    // Masters - Workshop Setup
    Route::get('/suppliers', [SupplierController::class, 'index'])->middleware('permission:suppliers.view,suppliers.manage')->name('suppliers.index');
    Route::get('/locations', [LocationController::class, 'index'])->middleware('permission:locations.view,locations.manage')->name('locations.index');
    Route::get('/processes', [ProcessController::class, 'index'])->middleware('permission:processes.view,processes.manage')->name('processes.index');
    Route::get('/reasons', [ReasonController::class, 'index'])->middleware('permission:reasons.view,reasons.manage')->name('reasons.index');
    Route::get('/test-configs', [TestConfigController::class, 'index'])->middleware('permission:testing.configure')->name('test-configs.index');
    Route::put('/test-configs', [TestConfigController::class, 'update'])->middleware('permission:testing.configure')->name('test-configs.update');

    // Masters - System Users & Roles
    Route::middleware('permission:users.view,users.manage')->group(function () {
        Route::get('/users', [UserController::class, 'index'])->name('users.index');
    });
    Route::middleware('permission:roles.view,roles.manage')->group(function () {
        Route::get('/roles', [RoleController::class, 'index'])->name('roles.index');
    });

    // Multi-Organization Management & Switching (Superadmin)
    Route::middleware('role:superadmin')->group(function () {
        Route::get('/organizations', [\App\Http\Controllers\OrganizationController::class, 'index'])->name('organizations.index');
        Route::post('/organizations/switch', [\App\Http\Controllers\OrganizationController::class, 'switchActive'])->name('organizations.switch');
    });

    Route::middleware('role:admin')->group(function () {
        Route::get('/quotations/create', [QuotationController::class, 'create'])->name('quotations.create');
        Route::post('/quotations', [QuotationController::class, 'store'])->name('quotations.store');
        Route::put('/quotations/{quotation}', [QuotationController::class, 'update'])->name('quotations.update');
        Route::post('/quotations/{quotation}/status', [QuotationController::class, 'updateStatus'])->name('quotations.status');
        Route::get('/quotations', [QuotationController::class, 'index'])->name('quotations.index');
        Route::get('/quotations/{quotation}/print', [QuotationController::class, 'print'])->name('quotations.print');
        Route::get('/quotations/{quotation}/pdf', [QuotationController::class, 'pdf'])->name('quotations.pdf');
        Route::get('/quotations/{quotation}', [QuotationController::class, 'show'])->name('quotations.show');
        Route::get('/vendor-work-prices', [VendorWorkPriceController::class, 'index'])->name('vendor-work-prices.index');
        Route::post('/vendor-work-prices', [VendorWorkPriceController::class, 'store'])->name('vendor-work-prices.store');
        Route::put('/vendor-work-prices/{vendorWorkPrice}', [VendorWorkPriceController::class, 'update'])->name('vendor-work-prices.update');
        Route::delete('/vendor-work-prices/{vendorWorkPrice}', [VendorWorkPriceController::class, 'destroy'])->name('vendor-work-prices.destroy');
    });

    Route::middleware('permission:invoices.manage')->group(function () {
        Route::get('/invoices/create', [InvoiceController::class, 'create'])->name('invoices.create');
        Route::post('/invoices', [InvoiceController::class, 'store'])->name('invoices.store');
        Route::post('/invoices/{invoice}/cancel', [InvoiceController::class, 'cancel'])->name('invoices.cancel');
    });
    Route::middleware('permission:invoices.view,invoices.manage')->group(function () {
        Route::get('/invoices', [InvoiceController::class, 'index'])->name('invoices.index');
        Route::get('/invoices/{invoice}/print', [InvoiceController::class, 'print'])->name('invoices.print');
        Route::get('/invoices/{invoice}', [InvoiceController::class, 'show'])->name('invoices.show');
    });
    Route::middleware('permission:payments.record')->group(function () {
        Route::post('/invoices/{invoice}/payments', [InvoiceController::class, 'storePayment'])->name('invoices.payments.store');
    });

    Route::middleware('permission:purchase_orders.manage')->group(function () {
        Route::get('/purchase-orders', [PurchaseOrderController::class, 'index'])->name('purchase-orders.index');
        Route::get('/purchase-orders/create', [PurchaseOrderController::class, 'create'])->name('purchase-orders.create');
        Route::post('/purchase-orders', [PurchaseOrderController::class, 'store'])->name('purchase-orders.store');
        Route::get('/purchase-orders/{purchaseOrder}', [PurchaseOrderController::class, 'show'])->name('purchase-orders.show');
        Route::post('/purchase-orders/{purchaseOrder}/receive', [PurchaseOrderController::class, 'receive'])->name('purchase-orders.receive');
        Route::post('/purchase-orders/{purchaseOrder}/cancel', [PurchaseOrderController::class, 'cancel'])->name('purchase-orders.cancel');
    });

    // HR & Payroll Module
    Route::middleware('permission:attendance.view,attendance.add,attendance.edit')->group(function () {
        Route::get('/attendance', [AttendanceController::class, 'index'])->name('attendance.index');
        Route::get('/attendance/summary', [AttendanceController::class, 'summary'])->name('attendance.summary');
    });
    Route::post('/attendance/bulk', [AttendanceController::class, 'storeBulk'])->middleware('permission:attendance.add,attendance.edit')->name('attendance.store-bulk');

    Route::middleware('permission:payroll.view,payroll.add,payroll.edit')->group(function () {
        Route::get('/employee-advances', [EmployeeAdvanceController::class, 'index'])->name('employee-advances.index');
        Route::get('/payroll', [PayrollController::class, 'index'])->name('payroll.index');
        Route::get('/payroll/{payrollRun}', [PayrollController::class, 'show'])->name('payroll.show');
        Route::get('/payroll/{payrollRun}/export-csv', [PayrollController::class, 'exportBankCsv'])->name('payroll.export-csv');
        Route::get('/payroll/payslips/{payslip}/print', [PayrollController::class, 'printPayslip'])->name('payroll.payslip.print');
    });
    Route::post('/employee-advances', [EmployeeAdvanceController::class, 'store'])->middleware('permission:payroll.add')->name('employee-advances.store');
    Route::post('/employee-advances/{advance}/cancel', [EmployeeAdvanceController::class, 'cancel'])->middleware('permission:payroll.edit')->name('employee-advances.cancel');
    Route::post('/payroll', [PayrollController::class, 'store'])->middleware('permission:payroll.add')->name('payroll.store');
    Route::put('/payroll/payslips/{payslip}', [PayrollController::class, 'updatePayslip'])->middleware('permission:payroll.edit')->name('payroll.payslips.update');
    Route::post('/payroll/{payrollRun}/approve', [PayrollController::class, 'approve'])->middleware('permission:payroll.edit')->name('payroll.approve');
    Route::post('/payroll/{payrollRun}/mark-paid', [PayrollController::class, 'markPaid'])->middleware('permission:payroll.edit')->name('payroll.mark-paid');

    // Staff Regular Work & Daily Updates
    Route::middleware('permission:work_assignments.view,work_assignments.add,work_assignments.edit')->group(function () {
        Route::get('/work-assignments', [StaffWorkController::class, 'index'])->name('work-assignments.index');
        Route::get('/work-assignments/{assignment}/history', [StaffWorkController::class, 'history'])->name('work-assignments.history');
    });
    Route::post('/work-assignments', [StaffWorkController::class, 'store'])->middleware('permission:work_assignments.add')->name('work-assignments.store');
    Route::post('/work-assignments/{assignment}/updates', [StaffWorkController::class, 'addUpdate'])->middleware('permission:work_assignments.edit,work_assignments.add')->name('work-assignments.updates.store');
    Route::delete('/work-assignments/{assignment}', [StaffWorkController::class, 'destroy'])->middleware('permission:work_assignments.delete')->name('work-assignments.destroy');
});
