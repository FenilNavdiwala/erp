<?php

use App\Http\Controllers\AuthController;
use App\Http\Controllers\CopperController;
use App\Http\Controllers\CustomerController;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\DispatchController;
use App\Http\Controllers\GeoController;
use App\Http\Controllers\InventoryOperationController;
use App\Http\Controllers\JobTypeController;
use App\Http\Controllers\JobCardController;
use App\Http\Controllers\LocationController;
use App\Http\Controllers\MaterialCategoryController;
use App\Http\Controllers\MaterialController;
use App\Http\Controllers\MotorController;
use App\Http\Controllers\ProcessController;
use App\Http\Controllers\ReasonController;
use App\Http\Controllers\ReconciliationController;
use App\Http\Controllers\RewindingSpecController;
use App\Http\Controllers\RoleController;
use App\Http\Controllers\SupplierController;
use App\Http\Controllers\TestingController;
use App\Http\Controllers\UserController;
use Illuminate\Support\Facades\Route;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\File;

/*
|--------------------------------------------------------------------------
| API Routes
|--------------------------------------------------------------------------
*/

// Public Auth Endpoints
Route::prefix('auth')->group(function () {
    Route::post('/login', [AuthController::class, 'login']);
});

// Authenticated API routes with JWT enforcement
Route::middleware(['web', 'auth.api'])->group(function () {
    // Geo Endpoints
    Route::get('countries', [GeoController::class, 'getCountries']);
    Route::get('countries/{country}', [GeoController::class, 'getCountry']);
    Route::get('states', [GeoController::class, 'getStates']);
    Route::get('states/{state}', [GeoController::class, 'getState']);
    Route::get('cities', [GeoController::class, 'getCities']);
    Route::get('cities/{city}', [GeoController::class, 'getCity']);
    Route::prefix('auth')->group(function () {
        Route::post('/logout', [AuthController::class, 'logout']);
        Route::get('/me', [AuthController::class, 'me']);
    });

    // Dashboard — all authenticated
    Route::prefix('dashboard')->group(function () {
        Route::get('/stats', [DashboardController::class, 'stats']);
        Route::get('/low-stock', [DashboardController::class, 'lowStock']);
        Route::get('/pending-jobs', [DashboardController::class, 'pendingJobs']);
    });

    // Universal barcode lookup — all authenticated
    Route::get('barcode/lookup/{code}', [\App\Http\Controllers\BarcodeController::class, 'lookup']);
    Route::get('material-categories', [MaterialCategoryController::class, 'index']);

    // Motor view / lookup
    Route::middleware('permission:motors.view')->group(function () {
        Route::get('motors', [MotorController::class, 'index']);
        Route::get('motors/by-barcode/{barcode}', [MotorController::class, 'findByBarcode']);
        Route::get('motors/{motor}/issued-materials', [InventoryOperationController::class, 'getMotorIssuedMaterials']);
        Route::get('motors/{motor}/issued-lots', [InventoryOperationController::class, 'getIssuedLotsForMotor']);
    });
    Route::get('material-lots/by-barcode/{barcode}', [InventoryOperationController::class, 'findByBarcode']);

    Route::middleware('permission:customers.view')->get('customers', [CustomerController::class, 'index']);
    Route::middleware('permission:customers.add')->post('customers', [CustomerController::class, 'store']);
    Route::middleware('permission:customers.edit')->put('customers/{customer}', [CustomerController::class, 'update']);
    Route::middleware('permission:customers.edit')->patch('customers/{customer}/toggle-status', [CustomerController::class, 'toggleStatus']);
    Route::middleware('permission:customers.delete')->delete('customers/{customer}', [CustomerController::class, 'destroy']);

    // Job Cards view
    Route::middleware('permission:job_cards.view')->group(function () {
        Route::get('job-cards', [JobCardController::class, 'index']);
        Route::get('job-cards/{jobCard}', [JobCardController::class, 'show']);
        Route::get('job-cards/{jobCard}/rewinding', [JobCardController::class, 'rewindingShow']);
        Route::post('job-cards/{jobCard}/rewinding/verify', [JobCardController::class, 'verifyRewindingPassword']);
        Route::post('job-cards/{jobCard}/rewinding/lock', [JobCardController::class, 'lockRewinding']);
    });

    Route::post('job-cards/rewinding/change-password', [JobCardController::class, 'changeRewindingPassword']);

    // Centralized Rewinding Specifications Module API
    Route::middleware('permission:rewinding_specs.view')->group(function () {
        Route::get('rewinding-specifications', [RewindingSpecController::class, 'index']);
        Route::post('rewinding-specifications/verify', [RewindingSpecController::class, 'verifyPassword']);
        Route::post('rewinding-specifications/lock', [RewindingSpecController::class, 'lock']);
        Route::get('rewinding-specifications/export/excel', [RewindingSpecController::class, 'exportExcel']);
        Route::get('rewinding-specifications/export/pdf', [RewindingSpecController::class, 'exportPdf']);
    });

    // Motor inward & inventory operations
    Route::middleware('permission:motors.inward')->group(function () {
        Route::post('motors/inward', [MotorController::class, 'storeInward']);
        Route::post('job-types', [JobTypeController::class, 'store']);
        Route::put('job-types/{jobType}', [JobTypeController::class, 'update']);
        Route::delete('job-types/{jobType}', [JobTypeController::class, 'destroy']);
    });
    Route::post('materials/inward', [InventoryOperationController::class, 'storeInward'])->middleware('permission:materials.inward');
    Route::post('stock-transactions/issue', [InventoryOperationController::class, 'storeIssue'])->middleware('permission:materials.issue');
    Route::post('stock-reconciliations', [ReconciliationController::class, 'store'])->middleware('permission:stock_reconciliation.manage');

    Route::middleware('permission:materials.manage,materials.add,materials.edit,materials.view')->group(function () {
        Route::apiResource('materials', MaterialController::class)->except(['create', 'edit', 'show', 'destroy']);
        Route::patch('materials/{material}/toggle-status', [MaterialController::class, 'toggleStatus']);
    });
    Route::middleware('permission:categories.manage,categories.add,categories.edit')->group(function () {
        Route::post('material-categories', [MaterialCategoryController::class, 'store']);
        Route::put('material-categories/{materialCategory}', [MaterialCategoryController::class, 'update']);
        Route::patch('material-categories/{materialCategory}/toggle-status', [MaterialCategoryController::class, 'toggleStatus']);
    });
    Route::middleware('permission:materials.manage,copper.view,copper.add,copper.edit')->group(function () {
        Route::get('copper', [CopperController::class, 'index']);
        Route::post('copper', [CopperController::class, 'store']);
        Route::put('copper/{material}', [CopperController::class, 'update']);
        Route::patch('copper/{material}/toggle-status', [CopperController::class, 'toggleStatus']);
    });
    Route::middleware('permission:suppliers.manage,suppliers.add,suppliers.edit,suppliers.view')->group(function () {
        Route::apiResource('suppliers', SupplierController::class)->except(['create', 'edit', 'show', 'destroy']);
        Route::patch('suppliers/{supplier}/toggle-status', [SupplierController::class, 'toggleStatus']);
    });

    // Motor movement / job work
    Route::post('motors/{motor}/move', [MotorController::class, 'move'])->middleware('permission:motors.move');
    Route::middleware('permission:job_cards.update_work')->group(function () {
        Route::put('job-cards/{jobCard}', [JobCardController::class, 'update']);
        Route::put('job-cards/{jobCard}/rewinding', [JobCardController::class, 'updateRewinding']);
        Route::post('job-cards/{jobCard}/activity', [JobCardController::class, 'addProcessActivity']);
    });

    // Material return
    Route::post('stock-transactions/return', [InventoryOperationController::class, 'storeReturn'])->middleware('permission:materials.return');

    // Testing
    Route::post('test-records', [TestingController::class, 'store'])->middleware('permission:testing.record');

    // Dispatch
    Route::post('dispatches', [DispatchController::class, 'store'])->middleware('permission:dispatch.record');

    // Supervisor / adjustment / approval / master setup controls
    Route::middleware('permission:materials.adjust')->group(function () {
        Route::post('stock-transactions/adjustment', [InventoryOperationController::class, 'storeAdjustment']);
        Route::post('stock-transactions/{transaction}/cancel', [InventoryOperationController::class, 'cancelTransaction']);
    });
    Route::post('stock-reconciliations/{reconciliation}/approve', [ReconciliationController::class, 'approve'])->middleware('permission:stock_reconciliation.approve');
    Route::post('job-cards/{jobCard}/final-inspection', [JobCardController::class, 'finalInspection'])->middleware('permission:job_cards.final_inspection');
    Route::post('job-cards/{jobCard}/cancel', [JobCardController::class, 'cancel'])->middleware('permission:job_cards.cancel');

    Route::middleware('permission:locations.manage,locations.add,locations.edit,locations.view')->group(function () {
        Route::apiResource('locations', LocationController::class)->except(['create', 'edit', 'show', 'destroy']);
        Route::patch('locations/{location}/toggle-status', [LocationController::class, 'toggleStatus']);
    });
    Route::middleware('permission:processes.manage,processes.add,processes.edit,processes.view')->group(function () {
        Route::apiResource('processes', ProcessController::class)->except(['create', 'edit', 'show', 'destroy']);
        Route::patch('processes/{process}/toggle-status', [ProcessController::class, 'toggleStatus']);
        Route::post('processes/reorder', [ProcessController::class, 'reorder']);
    });
    Route::middleware('permission:reasons.manage,reasons.add,reasons.edit,reasons.view')->group(function () {
        Route::apiResource('reasons', ReasonController::class)->except(['create', 'edit', 'show', 'destroy']);
        Route::patch('reasons/{reason}/toggle-status', [ReasonController::class, 'toggleStatus']);
    });
    Route::middleware('permission:customers.add,customers.edit,suppliers.add,suppliers.edit')->group(function () {
        Route::post('countries', [GeoController::class, 'storeCountry']);
        Route::post('states', [GeoController::class, 'storeState']);
        Route::post('cities', [GeoController::class, 'storeCity']);
    });

    // Superadmin only
    Route::middleware('role:superadmin')->group(function () {
        Route::apiResource('organizations', \App\Http\Controllers\OrganizationController::class)->except(['create', 'edit', 'show', 'destroy']);
        Route::patch('organizations/{organization}/toggle-status', [\App\Http\Controllers\OrganizationController::class, 'toggleStatus']);
    });

    // System Users & Dynamic System Roles (permission-gated)
    Route::middleware('permission:users.view,users.manage')->get('users', [UserController::class, 'index']);
    Route::middleware('permission:users.manage,users.add')->post('users', [UserController::class, 'store']);
    Route::middleware('permission:users.manage,users.edit')->group(function () {
        Route::put('users/{user}', [UserController::class, 'update']);
        Route::patch('users/{user}/toggle-status', [UserController::class, 'toggleStatus']);
        Route::patch('users/{user}/customer-permission', [UserController::class, 'updateCustomerPermission']);
        Route::patch('users/{user}/rewinding-permission', [UserController::class, 'updateRewindingPermission']);
    });
    Route::middleware('permission:roles.view,roles.manage')->group(function () {
        Route::get('roles', [RoleController::class, 'index']);
        Route::get('roles/{role}', [RoleController::class, 'show']);
        Route::get('permissions', [RoleController::class, 'getPermissions']);
    });
    Route::middleware('permission:roles.manage,roles.add')->post('roles', [RoleController::class, 'store']);
    Route::middleware('permission:roles.manage,roles.edit')->group(function () {
        Route::put('roles/{role}', [RoleController::class, 'update']);
        Route::patch('roles/{role}/toggle-status', [RoleController::class, 'toggleStatus']);
        Route::put('roles/{role}/permissions', [RoleController::class, 'updatePermissions']);
    });
    Route::middleware('permission:roles.manage,roles.delete')->delete('roles/{role}', [RoleController::class, 'destroy']);
});

Route::get('/migrate', function () {
    try {
        Artisan::call('migrate', ['--force' => true]);
        $migrationOutput = Artisan::output();

        // TEMP: seed shared tax masters for live Hostinger (no SSH). Remove after first successful seed.
        // $seedSharedTaxOutput = '';
        // $seedSharedTaxStatus = 'skipped';
        // try {
        //     $seedExit = Artisan::call('setup:seed-shared-tax');
        //     $seedSharedTaxOutput = Artisan::output();
        //     $seedSharedTaxStatus = $seedExit === 0 ? 'success' : 'error';
        // } catch (\Throwable $seedEx) {
        //     $seedSharedTaxStatus = 'error';
        //     $seedSharedTaxOutput = 'seed-shared-tax failed: ' . $seedEx->getMessage();
        // }

        $target = storage_path('app/public');
        $link = public_path('storage');
        $storageLinkOutput = '';
        $storageStatus = [
            'target' => $target,
            'link' => $link,
            'linked' => false,
            'target_exists' => false,
            'bills_dir_ready' => false,
            'method' => null,
        ];

        // Ensure storage/app/public (+ bills) exist and are writable
        if (!File::isDirectory($target)) {
            File::makeDirectory($target, 0755, true);
            $storageLinkOutput .= "Created target directory: {$target}\n";
        }
        $billsDir = $target . DIRECTORY_SEPARATOR . 'bills';
        if (!File::isDirectory($billsDir)) {
            File::makeDirectory($billsDir, 0755, true);
            $storageLinkOutput .= "Created bills directory: {$billsDir}\n";
        }
        $storageStatus['target_exists'] = File::isDirectory($target);
        $storageStatus['bills_dir_ready'] = File::isDirectory($billsDir);

        // Force-remove existing public/storage (real dir, symlink, or broken link).
        // Artisan storage:link refuses to run when anything already exists here.
        if (file_exists($link) || is_link($link)) {
            $removed = false;

            if (is_link($link)) {
                $removed = @unlink($link);
                $storageLinkOutput .= $removed
                    ? "Removed existing symlink: {$link}\n"
                    : "Failed to unlink symlink: {$link}\n";
            } elseif (is_dir($link)) {
                // Windows junctions often look like directories; try unlink/rmdir first.
                $removed = @rmdir($link) || @unlink($link);
                if (!$removed) {
                    $backupPath = public_path('storage_backup_' . now()->format('Ymd_His'));
                    File::move($link, $backupPath);
                    $removed = true;
                    $storageLinkOutput .= "Moved existing public/storage directory to {$backupPath}\n";
                } else {
                    $storageLinkOutput .= "Removed existing public/storage directory/junction\n";
                }
            } else {
                $removed = @unlink($link) || File::delete($link);
                $storageLinkOutput .= $removed
                    ? "Removed existing public/storage file\n"
                    : "Failed to remove existing public/storage file\n";
            }

            if (!$removed && (file_exists($link) || is_link($link))) {
                throw new \RuntimeException(
                    "Could not remove existing public/storage. Delete it manually via Hostinger File Manager, then open /api/migrate again."
                );
            }
        }

        // Prefer artisan storage:link
        Artisan::call('storage:link');
        $artisanOut = trim(Artisan::output());
        $storageLinkOutput .= ($artisanOut !== '' ? $artisanOut . "\n" : "storage:link ran with empty output\n");

        // Fallback: PHP symlink() when artisan did not create the link
        if (!file_exists($link) && !is_link($link)) {
            if (@symlink($target, $link)) {
                $storageLinkOutput .= "Created symlink via PHP symlink()\n";
                $storageStatus['method'] = 'php_symlink';
            } else {
                $storageLinkOutput .= "ERROR: symlink() failed. Host may disable symbolic links.\n";
                $storageLinkOutput .= "WhatsApp bill PDFs still work via /wa-media/bills/{file} (no storage link required).\n";
                $storageStatus['method'] = 'failed';
            }
        } else {
            $storageStatus['method'] = 'artisan_storage_link';
        }

        $storageStatus['linked'] = is_link($link) || (file_exists($link) && realpath($link) && realpath($target) && realpath($link) === realpath($target));
        if (!$storageStatus['linked'] && file_exists($link)) {
            // Still present but may be a junction / non-standard link — treat as OK if readable
            $storageStatus['linked'] = is_dir($link) && is_readable($link);
        }

        Artisan::call('config:clear');
        $configClearOutput = Artisan::output();

        Artisan::call('route:clear');
        $routeClearOutput = Artisan::output();

        return response()->json([
            'status' => $storageStatus['linked'] || $storageStatus['bills_dir_ready'] ? 'success' : 'error',
            'message' => $storageStatus['linked']
                ? 'Migrations ran and public/storage link is ready.'
                : 'Migrations ran, but public/storage link could not be verified. Use /wa-media/bills for WhatsApp PDFs.',
            'storage' => $storageStatus,
            'output' => [
                'migrate' => $migrationOutput,
                // 'seed_shared_tax' => [
                //     'status' => $seedSharedTaxStatus,
                //     'output' => $seedSharedTaxOutput,
                // ],
                'storage_link' => $storageLinkOutput,
                'config_clear' => $configClearOutput,
                'route_clear' => $routeClearOutput,
            ],
        ]);
    } catch (\Exception $e) {
        return response()->json([
            'status' => 'error',
            'message' => 'Migration / storage link failed: ' . $e->getMessage(),
            'output' => Artisan::output(),
        ], 500);
    }
});