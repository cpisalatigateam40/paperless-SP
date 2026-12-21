<?php

use Illuminate\Support\Facades\Route;
use App\Http\Controllers\AuthController;
use App\Http\Controllers\UserController;
use App\Http\Controllers\AreaController;
use App\Http\Controllers\RoleController;
use App\Http\Controllers\PermissionController;
use App\Http\Controllers\SectionController;
use App\Http\Controllers\RawMaterialController;
use App\Http\Controllers\StorageRmCleanlinessController;
use App\Http\Controllers\ProcessAreaCleanlinessController;
use App\Http\Controllers\GmpController;
use App\Http\Controllers\MetalDetectorController;
use App\Http\Controllers\ReportBoilingTankController;
use App\Http\Controllers\FragileItemController;
use App\Http\Controllers\MasterWaterbathController;
use App\Http\Controllers\ReportFragileItemController;
use App\Http\Controllers\QcEquipmentController;
use App\Http\Controllers\ReportQcEquipmentController;
use App\Http\Controllers\ScaleController;
use App\Http\Controllers\ReportScaleController;
use App\Http\Controllers\MasterPasteurController;
use App\Http\Controllers\ThermometerController;
use App\Http\Controllers\RoomEquipmentController;
use App\Http\Controllers\ReportReCleanlinessController;
use App\Http\Controllers\ReportRepairCleanlinessController;
use App\Http\Controllers\ProductController;
use App\Http\Controllers\ReportConveyorCleanlinessController;
use App\Http\Controllers\ReportSolventController;
use App\Http\Controllers\ReportRmArrivalController;
use App\Http\Controllers\PremixController;
use App\Http\Controllers\ReportPremixController;
use App\Http\Controllers\ReportForeignObjectController;
use App\Http\Controllers\ReportMagnetTrapController;
use App\Http\Controllers\SharpToolController;
use App\Http\Controllers\ReportSharpToolController;
use App\Http\Controllers\ReportProductChangeController;
use App\Http\Controllers\ReportPreOperationController;
use App\Http\Controllers\ReportProductionNonconformityController;
use App\Http\Controllers\ReportChlorineResidueController;
use App\Http\Controllers\ReportRepackVerifController;
use App\Http\Controllers\ReportLabSampleController;
use App\Http\Controllers\ReportReturnController;
use App\Http\Controllers\ReportMetalDetectorController;
use App\Http\Controllers\ReportRetainController;
use App\Http\Controllers\ReportIqfFreezingController;
use App\Http\Controllers\ReportVacuumConditionController;
use App\Http\Controllers\ReportMdProductController;
use App\Http\Controllers\ReportRetainExterminationController;
use App\Http\Controllers\ReportMaurerCookingController;
use App\Http\Controllers\ReportStufferController;
use App\Http\Controllers\ReportFessmanCookingController;
use App\Http\Controllers\ReportFreezPackagingController;
use App\Http\Controllers\ReportCheckweigherBoxController;
use App\Http\Controllers\ReportRetainSampleController;
use App\Http\Controllers\ReportProductVerifController;
use App\Http\Controllers\GmpKaryawanSanitasiController;
use App\Http\Controllers\ReportTofuVerifController;
use App\Http\Controllers\ReportProdLossVacumController;
use App\Http\Controllers\ReportWeightStufferController;
use App\Http\Controllers\ReportPackagingVerifController;
use App\Http\Controllers\FormulaController;
use App\Http\Controllers\ReportEmulsionMakingController;
use App\Http\Controllers\ReportProcessProdController;
use App\Http\Controllers\StandardStufferController;
use App\Http\Controllers\MaurerStandardController;
use App\Http\Controllers\FessmanStandardController;
use App\Http\Controllers\ReportBasoCookingController;
use App\Http\Controllers\ReportRtgSteamerController;
use App\Http\Controllers\ReportPasteurController;
use App\Http\Controllers\ReportSauceController;
use App\Http\Controllers\ReportAlatVerificationController;
use App\Http\Controllers\ReportSiomayController;
use App\Http\Controllers\ReportWaterbathController;
use App\Http\Controllers\ShiftController;
use App\Http\Controllers\ReportThawingController;
use App\Http\Controllers\ReportStartupLabelController;
use App\Http\Controllers\ReportMtCleanController;
use App\Http\Controllers\MasterChecklistItemController;
use App\Http\Controllers\ReportChangeoverCleaningController;
use App\Http\Controllers\MasterSmokeHouseController;
use App\Http\Controllers\ReportSmokeHouseController;
use App\Http\Controllers\SteamerStandardController;
use App\Http\Controllers\ReportSteamerCookingController;
use App\Http\Controllers\FormNumberController;
use	App\Http\Controllers\SsoLoginController;
use App\Http\Controllers\ReportAuditPackingPrimerController;
use App\Http\Controllers\MasterBoilingTankStandardController;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\TraceabilityController;
use App\Http\Controllers\ReportMdRejectController;


Route::get('/', function () {
    return redirect()->route('login');
});

Route::get('/login', [AuthController::class, 'showLoginForm'])->name('login');
Route::post('/login', [AuthController::class, 'login']);
Route::post('/logout', [AuthController::class, 'logout'])->name('logout');

Route::get('/sso/login',	[SsoLoginController::class,	'login'])->name('sso.login');
Route::post('/sso/logout', [\App\Http\Controllers\SsoLoginController::class, 'ssoLogout']);

Route::middleware(['auth'])->group(function () {
    
    Route::get('/shift/select', [ShiftController::class, 'showShiftSelection'])->name('shift.select');
    Route::post('/shift/store', [ShiftController::class, 'storeShiftSelection'])->name('shift.store');
    Route::get('/shift/change', [ShiftController::class, 'changeShift'])->name('shift.change');

    Route::middleware(['shift.selected'])->group(function () {
    
    Route::get('/dashboard', [DashboardController::class, 'index'])->name('dashboard');

    // USER ROUTES
    Route::prefix('users')
        ->name('users.')
        ->controller(UserController::class)
        ->group(function () {
            Route::get('/', 'index')->name('index');
            Route::get('/create', 'create')->name('create');
            Route::post('/', 'store')->name('store');
            Route::get('/{uuid}/edit', 'edit')->name('edit');
            Route::put('/{uuid}', 'update')->name('update');
            Route::delete('/{uuid}', 'destroy')->name('destroy');
        });

    Route::resource('form-numbers', FormNumberController::class)
    ->except(['show'])
    ->middleware('permission:view master data');

    // USER ROUTES
    Route::prefix('area')
        ->name('areas.')
        ->controller(AreaController::class)
        ->group(function () {
            Route::get('/', 'index')->name('index');
            Route::get('/create', 'create')->name('create');
            Route::post('/', 'store')->name('store');
            Route::get('/{uuid}/edit', 'edit')->name('edit');
            Route::put('/{uuid}', 'update')->name('update');
            Route::delete('/{uuid}', 'destroy')->name('destroy');
        });

    Route::resource('steamer-standards', SteamerStandardController::class)
        ->parameters(['steamer-standards' => 'steamer_standard:uuid'])
        ->except(['show']);

    // ROLE ROUTES
    Route::prefix('roles')
        ->name('roles.')
        ->controller(RoleController::class)
        ->group(function () {
            Route::get('/', 'index')->name('index');
            Route::get('/create', 'create')->name('create');
            Route::post('/', 'store')->name('store');
            Route::get('/{id}/edit', 'edit')->name('edit');
            Route::put('/{id}', 'update')->name('update');
            Route::delete('/{id}', 'destroy')->name('destroy');

            Route::get('/{role}/manage-access', 'manageAccess')->name('manage-access');
            Route::post('/{role}/manage-access', 'updateAccess')->name('manage-access.update');
        });

    // PERMISSION ROUTES
    Route::prefix('permissions')
        ->name('permissions.')
        ->controller(PermissionController::class)
        ->group(function () {
            Route::get('/', 'index')->name('index');
            Route::get('/create', 'create')->name('create');
            Route::post('/', 'store')->name('store');
            Route::get('/{id}/edit', 'edit')->name('edit');
            Route::put('/{permission}', 'update')->name('update');
            Route::delete('/{id}', 'destroy')->name('destroy');
        });

    // SECTION ROUTES
    Route::prefix('section')
        ->name('sections.')
        ->controller(SectionController::class)
        ->group(function () {
            Route::get('/', 'index')->name('index');
            Route::get('/create', 'create')->name('create');
            Route::post('/', 'store')->name('store');
            Route::get('/{uuid}/edit', 'edit')->name('edit');
            Route::put('/{uuid}', 'update')->name('update');
            Route::delete('/{uuid}', 'destroy')->name('destroy');
        });

    // RAW MATERIAL ROUTES
    Route::prefix('raw-material')
        ->name('raw-materials.')
        ->controller(RawMaterialController::class)
        ->group(function () {
            Route::get('/', 'index')->name('index');
            Route::get('/create', 'create')->name('create');
            Route::post('/', 'store')->name('store');
            Route::get('/{uuid}/edit', 'edit')->name('edit');
            Route::put('/{uuid}', 'update')->name('update');
            Route::delete('/{uuid}', 'destroy')->name('destroy');
            Route::post('/import', 'import')->name('import');
            Route::get('/template', 'downloadTemplate')->name('template');
            Route::post('/import', 'import')->name('import');
        });

    Route::resource('metal_detectors', MetalDetectorController::class)
    ->parameters(['metal_detectors' => 'metal_detector:uuid']);

    Route::prefix('master-checklist-items')
        ->name('master_checklist_items.')
        ->controller(MasterChecklistItemController::class)
        ->group(function () {
            Route::get('/', 'index')->name('index');
            Route::get('/create', 'create')->name('create');
            Route::post('/', 'store')->name('store');
            Route::get('/{uuid}', 'show')->name('show');
            Route::get('/{uuid}/edit', 'edit')->name('edit');
            Route::put('/{uuid}', 'update')->name('update');
            Route::delete('/{uuid}', 'destroy')->name('destroy');
        });

    Route::prefix('master-smoke-houses')
        ->name('master-smoke-houses.')
        ->controller(MasterSmokeHouseController::class)
        ->group(function () {
            Route::get('/', 'index')->name('index');
            Route::get('/create', 'create')->name('create');
            Route::post('/', 'store')->name('store');
            Route::get('/{uuid}/edit', 'edit')->name('edit');
            Route::put('/{uuid}', 'update')->name('update');
            Route::delete('/{uuid}', 'destroy')->name('destroy');

            // untuk ajax tambah detail berdasarkan produk jika nanti diperlukan
            Route::get('/{product_uuid}/add-detail', 'addDetail')->name('add-detail');
        });

    Route::get('master_waterbaths/by-product/{productUuid}', [MasterWaterbathController::class, 'byProduct'])
        ->name('master_waterbaths.by_product');
    Route::resource('master_waterbaths', MasterWaterbathController::class);

    Route::prefix('master-boiling-tank-standard')
    ->name('master_boiling_tank_standards.')
    ->controller(MasterBoilingTankStandardController::class)
    ->group(function () {
        Route::get('/', 'index')->name('index');
        Route::get('/create', 'create')->name('create');
        Route::get('/by-product/{product_uuid}', 'getByProduct')->name('by_product'); // <-- static, sebelum /{uuid}
        Route::post('/', 'store')->name('store');
        Route::get('/{master_boiling_tank_standard}/edit', 'edit')->name('edit');
        Route::put('/{master_boiling_tank_standard}', 'update')->name('update');
        Route::delete('/{master_boiling_tank_standard}', 'destroy')->name('destroy');
    });

    // STORAGE RM ROUTES
    Route::get('cleanliness/audit-data', [StorageRmCleanlinessController::class, 'auditIndex'])->name('cleanliness.audit');
    Route::get('cleanliness/copy-to-audit/{uuid}', [StorageRmCleanlinessController::class, 'copyToAudit'])->name('cleanliness.copy-to-audit');
    Route::post('cleanliness/auto-audit/{uuid}', [StorageRmCleanlinessController::class, 'autoNormalizeAudit'])
    ->name('cleanliness.auto-audit');
    Route::get('cleanliness/template', [StorageRmCleanlinessController::class, 'downloadTemplate'])
    ->name('cleanliness.template');
    Route::post('cleanliness/import', [StorageRmCleanlinessController::class, 'importExcel'])
            ->name('cleanliness.import');
    Route::prefix('storage-rm-cleanliness')
        ->name('cleanliness.')
        ->controller(StorageRmCleanlinessController::class)
        ->group(function () {
            Route::get('/', 'index')->name('index');
            Route::get('/create', 'create')->name('create');
            Route::post('/create', 'store')->name('store');
            Route::post('/export-excel', 'exportExcel')->name('export');
            Route::post('/bulk-auto-audit', 'bulkAutoNormalizeAudit')->name('bulk-auto-audit');
            Route::delete('/{id}', 'destroy')->name('destroy');
            Route::post('/{id}/approve', 'approve')->name('approve');
            Route::get('/{report}/add-detail', 'createDetail')->name('detail.create');
            Route::post('/{report}/add-detail', 'storeDetail')->name('detail.store');
            Route::get('/{uuid}/pdf', 'exportPdf')->whereUuid('uuid')->name('export.pdf');
            Route::post('/{id}/known', 'known')->name('known');
            Route::get('/{uuid}/edit', 'edit')->name('edit');
            Route::put('/{uuid}', 'update')->name('update');
        });
    Route::post('storage-rm-cleanliness/bulk-known', [StorageRmCleanlinessController::class, 'bulkKnown'])->name('storage-rm-cleanliness.bulk-known');
    Route::post('storage-rm-cleanliness/bulk-approve', [StorageRmCleanlinessController::class, 'bulkApprove'])->name('storage-rm-cleanliness.bulk-approve');
    Route::get('storage-rm-cleanliness/bulk-known-count', [StorageRmCleanlinessController::class, 'bulkKnownCount'])->name('storage-rm-cleanliness.bulk-known-count');
    Route::get('storage-rm-cleanliness/bulk-approve-count', [StorageRmCleanlinessController::class, 'bulkApproveCount'])->name('storage-rm-cleanliness.bulk-approve-count');
    Route::get('storage-rm-cleanliness/export-pdf-bulk', [StorageRmCleanlinessController::class, 'exportPdfBulk'])
        ->name('storage-rm-cleanliness.export_pdf_bulk');

    // PROCESS AREA ROUTES
    Route::get('process-area-cleanliness/audit-data', [ProcessAreaCleanlinessController::class, 'auditIndex'])
        ->name('process-area-cleanliness.audit');
    Route::get('process-area-cleanliness/copy-to-audit/{uuid}', [ProcessAreaCleanlinessController::class, 'copyToAudit'])
        ->name('process-area-cleanliness.copy-to-audit');
    Route::post('process-area-cleanliness/auto-audit/{uuid}', [ProcessAreaCleanlinessController::class, 'autoNormalizeAudit'])
    ->name('process-area-cleanliness.auto-audit');
    Route::get('process-area-cleanliness/template', [ProcessAreaCleanlinessController::class, 'downloadTemplate'])
        ->name('process-area-cleanliness.template');
    Route::post('process-area-cleanliness/import', [ProcessAreaCleanlinessController::class, 'importExcel'])
        ->name('process-area-cleanliness.import');
    Route::prefix('process-area-cleanliness')
        ->name('process-area-cleanliness.')
        ->controller(ProcessAreaCleanlinessController::class)
        ->group(function () {
            Route::get('/', 'index')->name('index');
            Route::get('/create', 'create')->name('create');
            Route::post('/create', 'store')->name('store');
            Route::post('/export-excel', 'exportExcel')->name('export');
            Route::post('/bulk-auto-audit', 'bulkAutoNormalizeAudit')->name('bulk-auto-audit');
            Route::delete('/{id}', 'destroy')->name('destroy');
            Route::post('/{id}/approve', 'approve')->name('approve');
            Route::get('/{report}/add-detail', 'createDetail')->name('detail.create');
            Route::post('/{report}/add-detail', 'storeDetail')->name('detail.store');
            Route::get('/{uuid}/pdf', 'exportPdf')->whereUuid('uuid')->name('export.pdf');
            Route::post('/{id}/known', 'known')->name('known');
            Route::get('/{uuid}/edit', 'edit')->name('edit');
            Route::put('/{uuid}/update', 'update')->name('update');
        });
    Route::post('process-area-cleanliness/bulk-known', [ProcessAreaCleanlinessController::class, 'bulkKnown'])->name('process-area-cleanliness.bulk-known');
    Route::post('process-area-cleanliness/bulk-approve', [ProcessAreaCleanlinessController::class, 'bulkApprove'])->name('process-area-cleanliness.bulk-approve');
    Route::get('process-area-cleanliness/bulk-known-count', [ProcessAreaCleanlinessController::class, 'bulkKnownCount'])->name('process-area-cleanliness.bulk-known-count');
    Route::get('process-area-cleanliness/bulk-approve-count', [ProcessAreaCleanlinessController::class, 'bulkApproveCount'])->name('process-area-cleanliness.bulk-approve-count');
    Route::get('process-area-cleanliness/export-pdf-bulk', [ProcessAreaCleanlinessController::class, 'exportPdfBulk'])
        ->name('process-area-cleanliness.export_pdf_bulk');

    // GMP EMPLOYEE ROUTES
    Route::prefix('gmp-employee')
        ->name('gmp-employee.')
        ->controller(GmpController::class)
        ->group(function () {
            Route::get('/', 'index')->name('index');
            Route::get('/create', 'create')->name('create');
            Route::post('/store', 'store')->name('store');
            Route::post('/export-excel', 'exportExcel')->name('export');
            Route::get('/{uuid}/edit', 'edit')->whereUuid('uuid')->name('edit');
            Route::put('/{uuid}', 'update')->whereUuid('uuid')->name('update');
            Route::delete('/{id}', 'destroy')->name('destroy');
            Route::get('{report}/detail/create', 'createDetail')->name('detail.create');
            Route::post('{report}/detail/store', 'storeDetail')->name('detail.store');
            Route::get('/{uuid}/pdf', 'exportPdf')->whereUuid('uuid')->name('export.pdf');
            Route::post('/{id}/approve', 'approve')->name('approve');
            Route::post('/{id}/known', 'known')->name('known');
            Route::get('/{uuid}/editnext', 'editNext')->whereUuid('uuid')->name('editnext');
            Route::put('/{uuid}/updatenext', 'updateNext')->whereUuid('uuid')->name('updatenext');

        });
    Route::post('gmp-employee/bulk-known', [GmpController::class, 'bulkKnown'])->name('gmp-employee.bulk-known');
    Route::post('gmp-employee/bulk-approve', [GmpController::class, 'bulkApprove'])->name('gmp-employee.bulk-approve');
    Route::get('gmp-employee/bulk-known-count', [GmpController::class, 'bulkKnownCount'])->name('gmp-employee.bulk-known-count');
    Route::get('gmp-employee/bulk-approve-count', [GmpController::class, 'bulkApproveCount'])->name('gmp-employee.bulk-approve-count');
    Route::get('gmp-employee/export-pdf-bulk', [GmpController::class, 'exportPdfBulk'])
        ->name('gmp-employee.export_pdf_bulk');


    Route::post('gmp/bulk-known', [GmpKaryawanSanitasiController::class, 'bulkKnown'])->name('gmp.bulk-known');
    Route::post('gmp/bulk-approve', [GmpKaryawanSanitasiController::class, 'bulkApprove'])->name('gmp.bulk-approve');
    Route::get('gmp/bulk-known-count', [GmpKaryawanSanitasiController::class, 'bulkKnownCount'])->name('gmp.bulk-known-count');
    Route::get('gmp/bulk-approve-count', [GmpKaryawanSanitasiController::class, 'bulkApproveCount'])->name('gmp.bulk-approve-count');
    Route::get('gmp/export-pdf-bulk', [GmpKaryawanSanitasiController::class, 'exportPdfBulk'])
        ->name('gmp.export_pdf_bulk');
    Route::get('gmp/audit-data', [GmpKaryawanSanitasiController::class, 'auditIndex'])->name('gmp.audit');
    Route::get('gmp/copy-to-audit/{uuid}', [GmpKaryawanSanitasiController::class, 'copyToAudit'])->name('gmp.copy-to-audit');
    Route::post('gmp/auto-audit/{uuid}', [GmpKaryawanSanitasiController::class, 'autoNormalizeAudit'])
    ->name('gmp.auto-audit');
    Route::prefix('gmp')
    ->name('gmp.')
    ->controller(GmpKaryawanSanitasiController::class)
    ->group(function () {
        Route::get('/', 'index')->name('index');
        Route::get('/create', 'create')->name('create');
        Route::post('/', 'store')->name('store');
        Route::post('/bulk-auto-audit', 'bulkAutoNormalizeAudit')->name('bulk-auto-audit');
        Route::get('/{gmpHeader}/edit', 'edit')->name('edit');
        Route::put('/{gmpHeader}', 'update')->name('update');
        Route::delete('/{gmpHeader}', 'destroy')->name('destroy');
        Route::get('/{gmpHeader}/export', 'exportPdf')->name('export');
        Route::post('/{id}/known', 'known')->name('known');
        Route::post('/{id}/approve', 'approve')->name('approve');
        Route::post('/export-excel', 'exportExcel')->name('export_excel');
    });

    // FRAGILE ITEM MD ROUTES
    Route::prefix('fragile-item')
        ->name('fragile-item.')
        ->controller(FragileItemController::class)
        ->group(function () {
            Route::get('/', 'index')->name('index');
            Route::get('/create', 'create')->name('create');
            Route::post('/', 'store')->name('store');
            Route::get('/{fragileItem}/edit', 'edit')->name('edit');
            Route::put('/{fragileItem}', 'update')->name('update');
            Route::delete('/{fragileItem}', 'destroy')->name('destroy');
            Route::get('/template', 'downloadTemplate')->name('template');
            Route::post('/import', 'import')->name('import');
        });

    // REPORT FRAGILE ITEM MD ROUTES
    Route::get('report-fragile-item/audit-data', [ReportFragileItemController::class, 'auditIndex'])
        ->name('report-fragile-item.audit');
    Route::get('report-fragile-item/copy-to-audit/{uuid}', [ReportFragileItemController::class, 'copyToAudit'])
        ->name('report-fragile-item.copy-to-audit');
    Route::post('report-fragile-item/auto-audit/{uuid}', [ReportFragileItemController::class, 'autoNormalizeAudit'])
    ->name('report-fragile-item.auto-audit');
    Route::get('report-fragile-item/template', [ReportFragileItemController::class, 'downloadTemplate'])
        ->name('report-fragile-item.template');
    Route::post('report-fragile-item/import', [ReportFragileItemController::class, 'importExcel'])
        ->name('report-fragile-item.import');
    Route::prefix('report-fragile-item')
        ->name('report-fragile-item.')
        ->controller(ReportFragileItemController::class)
        ->group(function () {
            Route::get('/', 'index')->name('index');
            Route::get('/create', 'create')->name('create');
            Route::post('/', 'store')->name('store');
            Route::post('/export-excel', 'exportExcel')->name('export_excel');
            Route::post('/bulk-auto-audit', 'bulkAutoNormalizeAudit')->name('bulk-auto-audit');
            Route::get('/{uuid}/edit', 'edit')->name('edit');
            Route::put('/{uuid}', 'update')->name('update');
            Route::delete('/{uuid}', 'destroy')->name('destroy');
            Route::post('/{id}/approve', 'approve')->name('approve');
            Route::get('/{uuid}/export', 'exportPdf')->name('export');
            Route::post('/{id}/known', 'known')->name('known');
            Route::get('/{uuid}/edit-next', 'editNext')->name('edit-next');
            Route::put('/{uuid}/update-next', 'updateNext')->name('update-next');
        });
    Route::post('report-fragile-item/bulk-known', [ReportFragileItemController::class, 'bulkKnown'])->name('report-fragile-item.bulk-known');
    Route::post('report-fragile-item/bulk-approve', [ReportFragileItemController::class, 'bulkApprove'])->name('report-fragile-item.bulk-approve');
    Route::get('report-fragile-item/bulk-known-count', [ReportFragileItemController::class, 'bulkKnownCount'])->name('report-fragile-item.bulk-known-count');
    Route::get('report-fragile-item/bulk-approve-count', [ReportFragileItemController::class, 'bulkApproveCount'])->name('report-fragile-item.bulk-approve-count');
    Route::get('report-fragile-item/export-pdf-bulk', [ReportFragileItemController::class, 'exportPdfBulk'])
        ->name('report-fragile-item.export_pdf_bulk');

    // QC EQUIPMENT ROUTES
    Route::prefix('qc-equipment')
        ->name('qc-equipment.')
        ->controller(QcEquipmentController::class)
        ->group(function () {
            Route::get('/', 'index')->name('index');
            Route::get('/create', 'create')->name('create');
            Route::post('/', 'store')->name('store');
            Route::get('/{qcEquipment}/edit', 'edit')->name('edit');
            Route::put('/{qcEquipment}', 'update')->name('update');
            Route::delete('/{qcEquipment}', 'destroy')->name('destroy');
        });

    // REPORT QC EQUIPMENT ROUTES
    Route::prefix('report-qc-equipment')
        ->name('report-qc-equipment.')
        ->controller(ReportQcEquipmentController::class)
        ->group(function () {
            Route::get('/', 'index')->name('index');
            Route::get('/create', 'create')->name('create');
            Route::post('/', 'store')->name('store');
            Route::get('/{uuid}/edit', 'edit')->name('edit');
            Route::put('/{uuid}', 'update')->name('update');
            Route::delete('/{uuid}', 'destroy')->name('destroy');
            Route::post('/{id}/approve', 'approve')->name('approve');
            Route::get('/{uuid}/export', 'exportPdf')->name('export');
        });

    // SCALES MD ROUTES
    Route::prefix('scales')
        ->name('scales.')
        ->controller(ScaleController::class)
        ->group(function () {
            Route::get('/', 'index')->name('index');
            Route::get('/create', 'create')->name('create');
            Route::post('/', 'store')->name('store');
            Route::get('/{uuid}/edit', 'edit')->name('edit');
            Route::put('/{uuid}', 'update')->name('update');
            Route::delete('/{uuid}', 'destroy')->name('destroy');
            Route::get('/template', 'downloadTemplate')->name('template');
            Route::post('/import', 'import')->name('import');
        });

    // REPORT SCALES ROUTES
    Route::prefix('report-scales')
        ->name('report-scales.')
        ->controller(ReportScaleController::class)
        ->group(function () {
            Route::get('/', 'index')->name('index'); // daftar laporan
            Route::get('/create', 'create')->name('create'); // form create (isi + detail)
            Route::post('/', 'store')->name('store'); // simpan header + detail
            Route::post('/export-excel', 'exportExcel')->name('export');
            Route::get('/{uuid}/edit', 'edit')->name('edit'); // edit header
            Route::put('/{uuid}', 'update')->name('update'); // update header
            Route::delete('/{uuid}', 'destroy')->name('destroy'); // hapus laporan
            Route::post('/{id}/approve', 'approve')->name('approve');
            Route::get('/{uuid}/export-pdf', 'exportPdf')->name('export-pdf');
            Route::post('/{id}/known', 'known')->name('known');
            Route::get('/{uuid}/edit-next', 'editNext')->name('edit-next');
            Route::put('/{uuid}/update-next', 'updateNext')->name('update-next');
        });
    Route::post('report-scales/bulk-known', [ReportScaleController::class, 'bulkKnown'])->name('report-scales.bulk-known');
    Route::post('report-scales/bulk-approve', [ReportScaleController::class, 'bulkApprove'])->name('report-scales.bulk-approve');
    Route::get('report-scales/bulk-known-count', [ReportScaleController::class, 'bulkKnownCount'])->name('report-scales.bulk-known-count');
    Route::get('report-scales/bulk-approve-count', [ReportScaleController::class, 'bulkApproveCount'])->name('report-scales.bulk-approve-count');
    Route::get('report-scales/export-pdf-bulk', [ReportScaleController::class, 'exportPdfBulk'])
        ->name('report-scales.export_pdf_bulk');

    // THERMOMETER MD ROUTES
    Route::prefix('thermometers')
        ->name('thermometers.')
        ->controller(ThermometerController::class)
        ->group(function () {
            Route::get('/', 'index')->name('index');
            Route::get('/create', 'create')->name('create');
            Route::post('/', 'store')->name('store');
            Route::get('/{uuid}/edit', 'edit')->name('edit');
            Route::put('/{uuid}', 'update')->name('update');
            Route::delete('/{uuid}', 'destroy')->name('destroy');
            Route::get('/template', 'downloadTemplate')->name('template');
            Route::post('/import', 'import')->name('import');
        });

    // VERKEBRUANG MD ROUTES
    Route::prefix('rooms')
        ->name('rooms.')
        ->controller(RoomEquipmentController::class)
        ->group(function () {
            Route::get('/', 'index')->name('index');
            Route::post('/', 'storeRoom')->name('store');
            Route::delete('/{uuid}', 'destroyRoom')->name('destroy');
            Route::get('/template', 'downloadRoomTemplate')->name('template');
            Route::post('/import', 'importRoom')->name('import');
        });

    Route::put('/equipments/{uuid}', [RoomEquipmentController::class, 'updateEquipment'])->name('equipments.update');
    Route::prefix('equipments')
        ->name('equipments.')
        ->controller(RoomEquipmentController::class)
        ->group(function () {
            Route::post('/', 'storeEquipment')->name('store');
            Route::delete('/{uuid}', 'destroyEquipment')->name('destroy');
            Route::get('/template', 'downloadEquipmentTemplate')->name('template');
            Route::post('/import', 'importEquipment')->name('import');
        });

    // REPORT RE ROUTES
    Route::get('report-re-cleanliness/audit-data', [ReportReCleanlinessController::class, 'auditIndex'])
        ->name('report-re-cleanliness.audit');
    Route::get('report-re-cleanliness/copy-to-audit/{uuid}', [ReportReCleanlinessController::class, 'copyToAudit'])
        ->name('report-re-cleanliness.copy-to-audit');
    Route::post('report-re-cleanliness/auto-audit/{uuid}', [ReportReCleanlinessController::class, 'autoNormalizeAudit'])
    ->name('report-re-cleanliness.auto-audit');
    Route::prefix('report-re-cleanliness')
        ->name('report-re-cleanliness.')
        ->controller(ReportReCleanlinessController::class)
        ->group(function () {
            Route::get('/', 'index')->name('index');
            Route::get('/create', 'create')->name('create');
            Route::post('/', 'store')->name('store');
            Route::post('/export-excel', 'exportExcel')->name('export');
            Route::post('/bulk-auto-audit', 'bulkAutoNormalizeAudit')->name('bulk-auto-audit');
            Route::delete('/{uuid}', 'destroy')->name('destroy');
            Route::post('/{id}/approve', 'approve')->name('approve');
            Route::get('/{uuid}/export-pdf', 'exportPdf')->name('exportPdf');
            Route::post('/{id}/known', 'known')->name('known');
            Route::get('/{uuid}/edit', 'edit')->name('edit');
            Route::put('/{uuid}', 'update')->name('update');
        });
    Route::post('report-re-cleanliness/bulk-known', [ReportReCleanlinessController::class, 'bulkKnown'])->name('report-re-cleanliness.bulk-known');
    Route::post('report-re-cleanliness/bulk-approve', [ReportReCleanlinessController::class, 'bulkApprove'])->name('report-re-cleanliness.bulk-approve');
    Route::get('report-re-cleanliness/bulk-known-count', [ReportReCleanlinessController::class, 'bulkKnownCount'])->name('report-re-cleanliness.bulk-known-count');
    Route::get('report-re-cleanliness/bulk-approve-count', [ReportReCleanlinessController::class, 'bulkApproveCount'])->name('report-re-cleanliness.bulk-approve-count');
    Route::get('report-re-cleanliness/export-pdf-bulk', [ReportReCleanlinessController::class, 'exportPdfBulk'])
        ->name('report-re-cleanliness.export_pdf_bulk');

    // REPORT REPAIR CLEANLINESS ROUTES
    Route::prefix('repair-cleanliness')
        ->name('repair-cleanliness.')
        ->controller(ReportRepairCleanlinessController::class)
        ->group(function () {
            Route::get('/', 'index')->name('index');
            Route::get('/create', 'create')->name('create');
            Route::post('/', 'store')->name('store');
            Route::get('/{uuid}/edit', 'edit')->name('edit');
            Route::put('/{uuid}', 'update')->name('update');
            Route::delete('/{uuid}', 'destroy')->name('destroy');
            Route::get('/{uuid}/add-detail', 'createDetail')->name('add-detail');
            Route::post('/store-detail', 'storeDetail')->name('store-detail');
            Route::get('/{uuid}/export', 'exportPdf')->name('export');
            Route::post('/{id}/approve', 'approve')->name('approve');
        });

    // MD PRODUCT
    Route::prefix('products')
        ->name('products.')
        ->controller(ProductController::class)
        ->group(function () {
            Route::get('/', 'index')->name('index');
            Route::get('/create', 'create')->name('create');
            Route::post('/', 'store')->name('store');
            Route::get('/{uuid}/edit', 'edit')->name('edit');
            Route::put('/{uuid}', 'update')->name('update');
            Route::delete('/{uuid}', 'destroy')->name('destroy');
            Route::get('/template', 'downloadTemplate')->name('template');
            Route::post('/import', 'import')->name('import');
        });

    // REPORT CONVEYOR
    Route::prefix('report-conveyor-cleanliness')
        ->name('report-conveyor-cleanliness.')
        ->controller(ReportConveyorCleanlinessController::class)
        ->group(function () {
            Route::get('/', 'index')->name('index');
            Route::get('/create', 'create')->name('create');
            Route::post('/', 'store')->name('store');
            Route::delete('/{uuid}', 'destroy')->name('destroy');
            Route::get('/{uuid}/add-detail', 'addDetail')->name('add-detail');
            Route::post('/{uuid}/add-detail', 'storeDetail')->name('store-detail');
            Route::get('/{uuid}/edit', 'edit')->name('edit');
            Route::put('/{uuid}', 'update')->name('update');
            Route::post('/{id}/approve', 'approve')->name('approve');
            Route::get('/{uuid}/export-pdf', 'exportPdf')->name('export-pdf');
            Route::post('/{id}/known', 'known')->name('known');
        });

    Route::get('report_steamer_cookings/prod-code-options', [ReportSteamerCookingController::class, 'getProdCodeOptions'])
    ->name('report_steamer_cookings.prod_code_options');
    Route::post('report_steamer_cookings/bulk-known', [ReportSteamerCookingController::class, 'bulkKnown'])->name('report_steamer_cookings.bulk-known');
    Route::post('report_steamer_cookings/bulk-approve', [ReportSteamerCookingController::class, 'bulkApprove'])->name('report_steamer_cookings.bulk-approve');
    Route::get('report_steamer_cookings/bulk-known-count', [ReportSteamerCookingController::class, 'bulkKnownCount'])->name('report_steamer_cookings.bulk-known-count');
    Route::get('report_steamer_cookings/bulk-approve-count', [ReportSteamerCookingController::class, 'bulkApproveCount'])->name('report_steamer_cookings.bulk-approve-count');
    Route::get('report_steamer_cookings/export-pdf-bulk', [ReportSteamerCookingController::class, 'exportPdfBulk'])
    ->name('report_steamer_cookings.export-pdf-bulk');

    Route::get('report_steamer_cookings/audit-data', [ReportSteamerCookingController::class, 'auditIndex'])
        ->name('report_steamer_cookings.audit');
    Route::get('report_steamer_cookings/copy-to-audit/{uuid}', [ReportSteamerCookingController::class, 'copyToAudit'])
        ->name('report_steamer_cookings.copy-to-audit');
    Route::post('report_steamer_cookings/auto-audit/{uuid}', [ReportSteamerCookingController::class, 'autoNormalizeAudit'])
    ->name('report_steamer_cookings.auto-audit');
    Route::post('report_steamer_cookings/bulk-auto-audit', [ReportSteamerCookingController::class, 'bulkAutoNormalizeAudit'])
    ->name('report_steamer_cookings.bulk-auto-audit');
        
    Route::resource('report_steamer_cookings', ReportSteamerCookingController::class)
        ->parameters(['report_steamer_cookings' => 'report_steamer_cooking:uuid'])
        ->except(['show']);

    // AJAX ambil standar steamer berdasarkan produk yang dipilih
    Route::get('/report-steamer-cookings/standard/{product_uuid}', [ReportSteamerCookingController::class, 'getStandard'])
        ->name('report_steamer_cookings.standard');
    Route::get('report_steamer_cookings/{uuid}/export-pdf', [ReportSteamerCookingController::class, 'exportPdf'])
    ->name('report_steamer_cookings.export_pdf');

    Route::post('report_steamer_cookings/{uuid}/known', [ReportSteamerCookingController::class, 'known'])
    ->name('report_steamer_cookings.known');
    Route::post('report_steamer_cookings/{uuid}/approve', [ReportSteamerCookingController::class, 'approve'])
    ->name('report_steamer_cookings.approve');
    Route::post('report_steamer_cookings/export/excel', [ReportSteamerCookingController::class, 'exportExcel'])
    ->name('report_steamer_cookings.export_excel');

    

    // REPORT SOLVENT
    Route::prefix('report-solvents')
        ->name('report-solvents.')
        ->controller(ReportSolventController::class)
        ->group(function () {
            Route::get('/', 'index')->name('index');
            Route::get('/create', 'create')->name('create');
            Route::post('/', 'store')->name('store');
            Route::get('/{uuid}/edit', 'edit')->name('edit');
            Route::put('/{uuid}', 'update')->name('update');
            Route::delete('/{uuid}', 'destroy')->name('destroy');
            Route::post('/{id}/approve', 'approve')->name('approve');
            Route::get('/{uuid}/export-pdf', 'exportPdf')->name('export-pdf');
        });

    // REPORT RM ARRIVAL
    Route::get('report_rm_arrivals/template', [ReportRmArrivalController::class, 'downloadTemplate'])
    ->name('report_rm_arrivals.template');
    Route::post('report_rm_arrivals/import', [ReportRmArrivalController::class, 'importExcel'])
    ->name('report_rm_arrivals.import');
    Route::prefix('report-rm-arrivals')
        ->name('report_rm_arrivals.')
        ->controller(ReportRmArrivalController::class)
        ->group(function () {
            Route::get('/audit-data', 'auditIndex')->name('audit');
            Route::get('/audit-search', 'auditSearchAjax')->name('audit-search');
            Route::get('/copy-to-audit/{uuid}', 'copyToAudit')->name('copy-to-audit');
            Route::post('/auto-audit/{uuid}', 'autoNormalizeAudit')->name('auto-audit');
            Route::post('/bulk-auto-audit', 'bulkAutoNormalizeAudit')->name('bulk-auto-audit');
            Route::get('/', 'index')->name('index');
            Route::get('/create', 'create')->name('create');
            Route::post('/', 'store')->name('store');
            Route::post('/export-excel', 'exportExcel')->name('export');
            Route::delete('/{uuid}', 'destroy')->name('destroy');
            Route::get('/{uuid}/add-detail', 'addDetail')->name('add_detail');
            Route::post('/{uuid}/store-detail', 'storeDetail')->name('store_detail');
            Route::post('/{id}/known', 'known')->name('known');
            Route::post('/{id}/approve', 'approve')->name('approve');
            Route::get('/{uuid}/export-pdf', 'exportPdf')->name('export-pdf');
            Route::get('/{uuid}/edit', 'edit')->name('edit');
            Route::put('/{uuid}', 'update')->name('update');
            Route::get('/template', 'downloadTemplate')->name('template');
            Route::post('/import', 'import')->name('import');
        });
    Route::post('report-rm-arrival/bulk-known', [ReportRmArrivalController::class, 'bulkKnown'])->name('report-rm-arrival.bulk-known');
    Route::post('report-rm-arrival/bulk-approve', [ReportRmArrivalController::class, 'bulkApprove'])->name('report-rm-arrival.bulk-approve');
    Route::get('report-rm-arrival/bulk-known-count', [ReportRmArrivalController::class, 'bulkKnownCount'])->name('report-rm-arrival.bulk-known-count');
    Route::get('report-rm-arrival/bulk-approve-count', [ReportRmArrivalController::class, 'bulkApproveCount'])->name('report-rm-arrival.bulk-approve-count');
    Route::get('report-rm-arrivals/export-pdf-bulk', [ReportRmArrivalController::class, 'exportPdfBulk'])
    ->name('report_rm_arrivals.export_pdf_bulk');

    // MD PREMIX
    Route::prefix('premixes')->name('premixes.')->controller(PremixController::class)->group(function () {
        Route::get('/', 'index')->name('index');
        Route::get('/create', 'create')->name('create');
        Route::post('/', 'store')->name('store');
        Route::get('/{uuid}/edit', 'edit')->name('edit');
        Route::put('/{uuid}', 'update')->name('update');
        Route::delete('/{uuid}', 'destroy')->name('destroy');
        Route::post('/import', 'import')->name('import');
        Route::get('/template', 'downloadTemplate')->name('template');
        Route::post('/import', 'import')->name('import');
    });

    // REPORT PREMIX
    Route::prefix('report-premixes')->name('report-premixes.')->controller(ReportPremixController::class)->group(function () {
        Route::get('/', 'index')->name('index');
        Route::get('/create', 'create')->name('create');
        Route::post('/', 'store')->name('store');
        Route::post('/export-excel', 'exportExcel')->name('export');
        Route::delete('/{uuid}', 'destroy')->name('destroy');
        Route::post('/{id}/known', 'known')->name('known');
        Route::post('/{id}/approve', 'approve')->name('approve');
        Route::get('/{uuid}/export-pdf', 'exportPdf')->name('exportPdf');
        Route::get('/{uuid}/edit', 'edit')->name('edit');
        Route::put('/{uuid}', 'update')->name('update');
    });
    Route::post('report-premixes/bulk-known', [ReportPremixController::class, 'bulkKnown'])->name('report-premixes.bulk-known');
    Route::post('report-premixes/bulk-approve', [ReportPremixController::class, 'bulkApprove'])->name('report-premixes.bulk-approve');
    Route::get('report-premixes/bulk-known-count', [ReportPremixController::class, 'bulkKnownCount'])->name('report-premixes.bulk-known-count');
    Route::get('report-premixes/bulk-approve-count', [ReportPremixController::class, 'bulkApproveCount'])->name('report-premixes.bulk-approve-count');
    Route::get('report-premixes/export-pdf-bulk', [ReportPremixController::class, 'exportPdfBulk'])
    ->name('report_premixes.export_pdf_bulk');

    Route::get('report-alat-verifications/template', [ReportAlatVerificationController::class, 'downloadTemplate'])
    ->name('report-alat-verifications.template');
    Route::post('report-alat-verifications/import', [ReportAlatVerificationController::class, 'importExcel'])
        ->name('report-alat-verifications.import');
    Route::get('report-alat-verifications/export-pdf-bulk', [ReportAlatVerificationController::class, 'exportPdfBulk'])
    ->name('report-alat-verifications.export_pdf_bulk');
    Route::post('report-alat-verifications/bulk-known', [ReportAlatVerificationController::class, 'bulkKnown'])->name('report-alat-verifications.bulk-known');
    Route::post('report-alat-verifications/bulk-approve', [ReportAlatVerificationController::class, 'bulkApprove'])->name('report-alat-verifications.bulk-approve');
    Route::get('report-alat-verifications/bulk-known-count', [ReportAlatVerificationController::class, 'bulkKnownCount'])->name('report-alat-verifications.bulk-known-count');
    Route::get('report-alat-verifications/bulk-approve-count', [ReportAlatVerificationController::class, 'bulkApproveCount'])->name('report-alat-verifications.bulk-approve-count');
    Route::get('report-alat-verifications/audit-data', [ReportAlatVerificationController::class, 'auditIndex'])
        ->name('report-alat-verifications.audit');
    Route::get('report-alat-verifications/copy-to-audit/{uuid}', [ReportAlatVerificationController::class, 'copyToAudit'])
        ->name('report-alat-verifications.copy-to-audit');

    Route::prefix('report-alat-verifications')
    ->name('report-alat-verifications.')
    ->controller(ReportAlatVerificationController::class)
    ->group(function () {
        Route::get('/', 'index')->name('index');
        Route::get('/create', 'create')->name('create');   // statis, sebelum /{uuid}
        Route::post('/', 'store')->name('store');
        Route::get('/{uuid}/edit', 'edit')->name('edit');
        Route::put('/{uuid}', 'update')->name('update');
        Route::delete('/{uuid}', 'destroy')->name('destroy');
        Route::get('/{uuid}', 'show')->name('show');
        Route::get('/{uuid}/export-pdf', 'exportPdf')->name('export-pdf');
        Route::post('/{uuid}/add-detail', 'addDetail')->name('add-detail');
        Route::post('/{uuid}/known', 'known')->name('known');
        Route::post('/{uuid}/approve', 'approve')->name('approve');
        Route::post('/export-excel', 'exportExcel')->name('export');
    });
    
    

    // REPORT FOREIGN OBJECT
    Route::get('report-foreign-objects/audit-data', [ReportForeignObjectController::class, 'auditIndex'])
        ->name('report-foreign-objects.audit');
    Route::get('report-foreign-objects/copy-to-audit/{uuid}', [ReportForeignObjectController::class, 'copyToAudit'])
        ->name('report-foreign-objects.copy-to-audit');
    Route::prefix('report-foreign-objects')
        ->name('report-foreign-objects.')
        ->controller(ReportForeignObjectController::class)
        ->group(function () {
            Route::get('/', 'index')->name('index');
            Route::get('/create', 'create')->name('create');
            Route::post('/', 'store')->name('store');
            Route::post('/export-excel', 'exportExcel')->name('export');
            Route::get('/{uuid}/add-detail', 'createDetail')->name('add-detail');
            Route::post('/{uuid}/add-detail', 'storeDetail')->name('store-detail');
            Route::delete('/{uuid}', 'destroy')->name('destroy');
            Route::post('/{id}/known', 'known')->name('known');
            Route::post('/{id}/approve', 'approve')->name('approve');
            Route::get('/{uuid}/export-pdf', 'exportPdf')->name('export-pdf');
            Route::get('/{uuid}/edit', 'edit')->name('edit');
            Route::put('/{uuid}', 'update')->name('update');

        });
    Route::post('report-foreign-objects/bulk-known', [ReportForeignObjectController::class, 'bulkKnown'])->name('report-foreign-objects.bulk-known');
    Route::post('report-foreign-objects/bulk-approve', [ReportForeignObjectController::class, 'bulkApprove'])->name('report-foreign-objects.bulk-approve');
    Route::get('report-foreign-objects/bulk-known-count', [ReportForeignObjectController::class, 'bulkKnownCount'])->name('report-foreign-objects.bulk-known-count');
    Route::get('report-foreign-objects/bulk-approve-count', [ReportForeignObjectController::class, 'bulkApproveCount'])->name('report-foreign-objects.bulk-approve-count');
    Route::get('report-foreign-objects/export-pdf-bulk', [ReportForeignObjectController::class, 'exportPdfBulk'])
        ->name('report-foreign-objects.export_pdf_bulk');

    // REPORT MAGNET TRAP
    Route::prefix('report-magnet-traps')
        ->name('report_magnet_traps.')
        ->controller(ReportMagnetTrapController::class)
        ->group(function () {
            Route::get('/', 'index')->name('index');
            Route::get('/create', 'create')->name('create');
            Route::post('/store', 'store')->name('store');
            Route::delete('/{uuid}/destroy', 'destroy')->name('destroy');
            Route::get('/{uuid}/details/add', 'addDetail')->name('details.add');
            Route::post('/{uuid}/details/store', 'storeDetail')->name('details.store');
            Route::post('/{id}/approve', 'approve')->name('approve');
            Route::get('/{uuid}/export-pdf', 'exportPdf')->name('exportPdf');
        });

    // SHARP TOOL MD
    Route::prefix('sharp-tools')->name('sharp_tools.')->controller(SharpToolController::class)->group(function () {
        Route::get('/', 'index')->name('index');
        Route::get('/create', 'create')->name('create');
        Route::post('/', 'store')->name('store');
        Route::get('/{uuid}/edit', 'edit')->name('edit');
        Route::put('/{uuid}', 'update')->name('update');
        Route::delete('/{uuid}', 'destroy')->name('destroy');
    });

    // REPORT BENDA TAJAM
    Route::prefix('report-sharp-tools')->name('report_sharp_tools.')->controller(ReportSharpToolController::class)->group(function () {
        Route::get('/', 'index')->name('index');
        Route::get('/create', 'create')->name('create');
        Route::post('/', 'store')->name('store');
        Route::get('/{uuid}/edit', 'edit')->name('edit');
        Route::put('/{uuid}', 'update')->name('update');
        Route::delete('/{uuid}', 'destroy')->name('destroy');
        Route::get('/{uuid}/add-detail', 'addDetail')->name('details.add');
        Route::post('/{uuid}/add-detail', 'storeDetail')->name('details.store');
        Route::post('/{id}/approve', 'approve')->name('approve');
        Route::get('/{uuid}/pdf', 'exportPdf')->name('exportPdf');
        Route::post('/{id}/known', 'known')->name('known');
    });

    // REPORT
    Route::prefix('report-product-changes')->name('report_product_changes.')->controller(ReportProductChangeController::class)->group(function () {
        Route::get('/', 'index')->name('index');
        Route::get('/create', 'create')->name('create');
        Route::post('/store', 'store')->name('store');
        Route::delete('/{uuid}', 'destroy')->name('destroy');
        Route::post('/{id}/approve', 'approve')->name('approve');
        Route::get('/export-pdf/{uuid}', 'exportPdf')->name('export-pdf');
    });

    Route::prefix('report-pre-operations')
        ->name('report_pre_operations.')
        ->controller(ReportPreOperationController::class)
        ->group(function () {
            Route::get('/', 'index')->name('index');
            Route::get('/create', 'create')->name('create');
            Route::post('/', 'store')->name('store');
            Route::delete('/{report_pre_operation}', 'destroy')->name('destroy');
            Route::post('/{id}/approve', 'approve')->name('approve');
            Route::get('export-pdf/{uuid}', 'exportPdf')->name('export-pdf');
        });

    Route::get('report_production_nonconformities/audit-data', [ReportProductionNonconformityController::class, 'auditIndex'])
        ->name('report_production_nonconformities.audit');
    Route::get('report_production_nonconformities/copy-to-audit/{uuid}', [ReportProductionNonconformityController::class, 'copyToAudit'])
        ->name('report_production_nonconformities.copy-to-audit');
    Route::prefix('report-production-nonconformities')
        ->name('report_production_nonconformities.')
        ->controller(ReportProductionNonconformityController::class)
        ->group(function () {
            Route::get('/', 'index')->name('index');
            Route::get('/create', 'create')->name('create');
            Route::post('/store', 'store')->name('store');
            Route::post('/export-excel', 'exportExcel')->name('export');
            Route::delete('/{uuid}', 'destroy')->name('destroy');
            Route::post('/{id}/approve', 'approve')->name('approve');
            Route::get('/export-pdf/{uuid}', 'exportPdf')->name('export-pdf');
            Route::get('/{uuid}/add-detail', 'addDetail')
                ->name('add-detail');
            Route::post('/{uuid}/store-detail', 'storeDetail')->name('store-detail');
            Route::get('/export-pdf/{uuid}', 'exportPdf')->name('export-pdf');
            Route::post('/{id}/known', 'known')->name('known');
            Route::get('/{uuid}/edit', 'edit')->name('edit');
            Route::put('/{uuid}', 'update')->name('update');

        });
    Route::post('report-production-nonconformities/bulk-known', [ReportProductionNonconformityController::class, 'bulkKnown'])->name('report-production-nonconformities.bulk-known');
    Route::post('report-production-nonconformities/bulk-approve', [ReportProductionNonconformityController::class, 'bulkApprove'])->name('report-production-nonconformities.bulk-approve');
    Route::get('report-production-nonconformities/bulk-known-count', [ReportProductionNonconformityController::class, 'bulkKnownCount'])->name('report-production-nonconformities.bulk-known-count');
    Route::get('report-production-nonconformities/bulk-approve-count', [ReportProductionNonconformityController::class, 'bulkApproveCount'])->name('report-production-nonconformities.bulk-approve-count');
    Route::get('report-production-nonconformities/export-pdf-bulk', [ReportProductionNonconformityController::class, 'exportPdfBulk'])
        ->name('report-production-nonconformities.export_pdf_bulk');

    Route::prefix('report-chlorine-residues')
        ->name('report_chlorine_residues.')
        ->controller(ReportChlorineResidueController::class)
        ->group(function () {
            Route::get('/', 'index')->name('index');
            Route::get('/create', 'create')->name('create');
            Route::post('/', 'store')->name('store');
            Route::delete('/{uuid}', 'destroy')->name('destroy');
            Route::post('/{id}/approve', 'approve')->name('approve');
            Route::get('/{uuid}/export-pdf', 'exportPdf')->name('export-pdf');
            Route::get('/{uuid}/edit', 'edit')->name('edit');
            Route::put('/{uuid}', 'update')->name('update');
        });

    Route::prefix('report-repack-verifs')
        ->name('report_repack_verifs.')
        ->controller(ReportRepackVerifController::class)
        ->group(function () {
            Route::get('/', 'index')->name('index');
            Route::get('/create', 'create')->name('create');
            Route::post('/', 'store')->name('store');
            Route::delete('/{id}', 'destroy')->name('destroy');
            Route::post('/{id}/approve', 'approve')->name('approve');
            Route::get('/export-pdf/{uuid}', 'exportPdf')->name('export-pdf');
            Route::get('/{report_uuid}/add-detail', 'createDetail')->name('details.create');
            Route::post('/{report_uuid}/add-detail', 'storeDetail')->name('details.store');
        });

    Route::get('report_boiling_tanks/export-pdf-bulk', [ReportBoilingTankController::class, 'exportPdfBulk'])
        ->name('report_boiling_tanks.export_pdf_bulk');
    Route::post('report_boiling_tanks/bulk-known', [ReportBoilingTankController::class, 'bulkKnown'])->name('report_boiling_tanks.bulk-known');
    Route::post('report_boiling_tanks/bulk-approve', [ReportBoilingTankController::class, 'bulkApprove'])->name('report_boiling_tanks.bulk-approve');
    Route::get('report_boiling_tanks/bulk-known-count', [ReportBoilingTankController::class, 'bulkKnownCount'])->name('report_boiling_tanks.bulk-known-count');
    Route::get('report_boiling_tanks/bulk-approve-count', [ReportBoilingTankController::class, 'bulkApproveCount'])->name('report_boiling_tanks.bulk-approve-count');
    Route::get('report_boiling_tanks/audit-data', [ReportBoilingTankController::class, 'auditIndex'])
        ->name('report_boiling_tanks.audit');
    Route::get('report_boiling_tanks/copy-to-audit/{uuid}', [ReportBoilingTankController::class, 'copyToAudit'])
        ->name('report_boiling_tanks.copy-to-audit');
    Route::get('report_boiling_tanks/prod-code-options', [ReportBoilingTankController::class, 'getProdCodeOptions'])
    ->name('report_boiling_tanks.prod_code_options');
    Route::prefix('report-boiling-tank')
    ->name('report_boiling_tanks.')
    ->controller(ReportBoilingTankController::class)
    ->group(function () {
        Route::get('/', 'index')->name('index');
        Route::get('/create', 'create')->name('create');
        Route::post('/', 'store')->name('store');
        Route::post('/auto-audit/{uuid}', 'autoNormalizeAudit')->name('auto-audit');
        Route::post('/bulk-auto-audit', 'bulkAutoNormalizeAudit')->name('bulk-auto-audit');
        Route::get('/{report_boiling_tank}/edit', 'edit')->name('edit');
        Route::put('/{report_boiling_tank}', 'update')->name('update');
        Route::delete('/{report_boiling_tank}', 'destroy')->name('destroy');
        Route::get('/{report_boiling_tank}/export-pdf', 'exportPdf')->name('export_pdf');
        Route::post('/{id}/known', 'known')->name('known');
        Route::post('/{id}/approve', 'approve')->name('approve');
        Route::post('/export-excel', 'exportExcel')->name('export');
    });

    Route::get('report_lab_samples/template', [ReportLabSampleController::class, 'downloadTemplate'])
        ->name('report_lab_samples.template');
    Route::post('report_lab_samples/import', [ReportLabSampleController::class, 'importExcel'])
        ->name('report_lab_samples.import');
    Route::prefix('report-lab-samples')
        ->name('report_lab_samples.')
        ->controller(ReportLabSampleController::class)
        ->group(function () {
            Route::get('/', 'index')->name('index');
            Route::get('/create', 'create')->name('create');
            Route::post('/', 'store')->name('store');
            Route::post('/export-excel', 'exportExcel')->name('export');
            Route::get('/audit-data', 'auditIndex')->name('audit');
            Route::get('/copy-to-audit/{uuid}', 'copyToAudit')->name('copy-to-audit');
            Route::delete('/{id}', 'destroy')->name('destroy');
            Route::post('/{id}/approve', 'approve')->name('approve');
            Route::get('/export-pdf/{uuid}', 'exportPdf')->name('export-pdf');
            Route::get('/{report_uuid}/add-detail', 'createDetail')->name('details.create');
            Route::post('/{report_uuid}/add-detail', 'storeDetail')->name('details.store');
            Route::post('/{id}/known', 'known')->name('known');
            Route::get('/{uuid}/edit', 'edit')->name('edit');
            Route::put('/{uuid}', 'update')->name('update');
        });
    Route::post('report-lab-samples/bulk-known', [ReportLabSampleController::class, 'bulkKnown'])->name('report-lab-samples.bulk-known');
    Route::post('report-lab-samples/bulk-approve', [ReportLabSampleController::class, 'bulkApprove'])->name('report-lab-samples.bulk-approve');
    Route::get('report-lab-samples/bulk-known-count', [ReportLabSampleController::class, 'bulkKnownCount'])->name('report-lab-samples.bulk-known-count');
    Route::get('report-lab-samples/bulk-approve-count', [ReportLabSampleController::class, 'bulkApproveCount'])->name('report-lab-samples.bulk-approve-count');
    Route::get('report-lab-samples/export-pdf-bulk', [ReportLabSampleController::class, 'exportPdfBulk'])
    ->name('report_lab_samples.export_pdf_bulk');

    Route::prefix('report-returns')
        ->name('report_returns.')
        ->controller(ReportReturnController::class)
        ->group(function () {
            Route::get('/', 'index')->name('index');
            Route::get('/create', 'create')->name('create');
            Route::post('/', 'store')->name('store');
            Route::delete('/{uuid}', 'destroy')->name('destroy');
            Route::post('/{id}/approve', 'approve')->name('approve');
            Route::get('/{uuid}/export-pdf', 'exportPdf')->name('export_pdf');
            Route::get('/{report_uuid}/add-detail', 'createDetail')->name('details.create');
            Route::post('/{report_uuid}/add-detail', 'storeDetail')->name('details.store');
            Route::delete('/details/{id}', 'destroyDetail')->name('details.destroy');
        });

    Route::get('report_metal_detectors/template', [ReportMetalDetectorController::class, 'downloadTemplate'])
    ->name('report_metal_detectors.template');
    Route::post('report_metal_detectors/import', [ReportMetalDetectorController::class, 'importExcel'])
    ->name('report_metal_detectors.import');
    Route::prefix('report-metal-detectors')
        ->name('report_metal_detectors.')
        ->controller(ReportMetalDetectorController::class)
        ->group(function () {
            Route::get('/', 'index')->name('index');
            Route::get('/create', 'create')->name('create');
            Route::post('/', 'store')->name('store');
            Route::post('/export-excel', 'exportExcel')->name('export');
            Route::get('/audit-data', 'auditIndex')->name('audit');
            Route::get('/copy-to-audit/{uuid}', 'copyToAudit')->name('copy-to-audit');
            Route::post('/auto-audit/{uuid}', 'autoNormalizeAudit')->name('auto-audit');
            Route::post('/bulk-auto-audit', 'bulkAutoNormalizeAudit')->name('bulk-auto-audit');
            Route::delete('/{id}', 'destroy')->name('destroy');
            Route::get('/{report_uuid}/add-detail', 'addDetail')->name('add_detail');
            Route::post('/{report_uuid}/store-detail', 'storeDetail')->name('store_detail');
            Route::post('/{id}/known', 'known')->name('known');
            Route::post('/{id}/approve', 'approve')->name('approve');
            Route::get('/{report_uuid}/export-pdf', 'exportPdf')->name('export_pdf');
            Route::get('/{uuid}/edit', 'edit')->name('edit');
            Route::put('/{uuid}', 'update')->name('update');
            Route::get('/template', 'downloadTemplate')->name('template');
            Route::post('/import', 'import')->name('import');
        });
    Route::post('report-metal-detectors/bulk-known', [ReportMetalDetectorController::class, 'bulkKnown'])->name('report-metal-detectors.bulk-known');
    Route::post('report-metal-detectors/bulk-approve', [ReportMetalDetectorController::class, 'bulkApprove'])->name('report-metal-detectors.bulk-approve');
    Route::get('report-metal-detectors/bulk-known-count', [ReportMetalDetectorController::class, 'bulkKnownCount'])->name('report-metal-detectors.bulk-known-count');
    Route::get('report-metal-detectors/bulk-approve-count', [ReportMetalDetectorController::class, 'bulkApproveCount'])->name('report-metal-detectors.bulk-approve-count');
    Route::get('report-metal-detectors/export-pdf-bulk', [ReportMetalDetectorController::class, 'exportPdfBulk'])
    ->name('report_metal_detectors.export_pdf_bulk');

    Route::prefix('report-retains')
        ->name('report_retains.')
        ->controller(ReportRetainController::class)
        ->group(function () {
            Route::get('/', 'index')->name('index');
            Route::get('/create', 'create')->name('create');
            Route::post('/', 'store')->name('store');
            Route::delete('/{id}', 'destroy')->name('destroy');

            Route::post('/{id}/approve', 'approve')->name('approve');
            Route::get('/export-pdf/{uuid}', 'exportPdf')->name('export-pdf');
            Route::get('/{report_uuid}/add-detail', 'createDetail')->name('details.create');
            Route::post('/{report_uuid}/add-detail', 'storeDetail')->name('details.store');
        });

    Route::prefix('report-iqf-freezings')
        ->name('report_iqf_freezings.')
        ->controller(ReportIqfFreezingController::class)
        ->group(function () {
            Route::get('/', 'index')->name('index');
            Route::get('/create', 'create')->name('create');
            Route::post('/', 'store')->name('store');
            Route::delete('/{id}', 'destroy')->name('destroy');

            Route::post('/{id}/approve', 'approve')->name('approve');
            Route::get('/export-pdf/{uuid}', 'exportPdf')->name('export-pdf');
            Route::get('/{report_uuid}/add-detail', 'createDetail')->name('details.create');
            Route::post('/{report_uuid}/add-detail', 'storeDetail')->name('details.store');
        });

    Route::prefix('report-vacuum-conditions')
        ->name('report_vacuum_conditions.')
        ->controller(ReportVacuumConditionController::class)
        ->group(function () {
            Route::get('/', 'index')->name('index');
            Route::get('/create', 'create')->name('create');
            Route::post('/', 'store')->name('store');
            Route::delete('/{uuid}', 'destroy')->name('destroy');
            Route::get('/{report_uuid}/add-detail', 'createDetail')->name('details.create');
            Route::post('/{report_uuid}/add-detail', 'storeDetail')->name('details.store');
            Route::delete('/details/{id}', 'destroyDetail')->name('details.destroy');
            Route::post('/{id}/approve', 'approve')->name('approve');
            Route::get('/export-pdf/{uuid}', 'exportPdf')->name('export-pdf');
        });

    Route::get('report_md_products/template', [ReportMdProductController::class, 'downloadTemplate'])
    ->name('report_md_products.template');
    Route::post('report_md_products/import', [ReportMdProductController::class, 'importExcel'])
    ->name('report_md_products.import');
    Route::get('report_md_products/packaging-options', [ReportMdProductController::class, 'getPackagingOptions'])
    ->name('report_md_products.packaging_options');
    Route::prefix('report-md-products')
        ->name('report_md_products.')
        ->controller(ReportMdProductController::class)
        ->group(function () {
            Route::get('/', 'index')->name('index');
            Route::get('/create', 'create')->name('create');
            Route::post('/', 'store')->name('store');
            Route::post('/export-excel', 'exportExcel')->name('export');
            Route::get('/audit-data', 'auditIndex')->name('audit');
            Route::get('/copy-to-audit/{uuid}', 'copyToAudit')->name('copy-to-audit');
            Route::post('/auto-audit/{uuid}', 'autoNormalizeAudit')->name('auto-audit');
            Route::post('/bulk-auto-audit', 'bulkAutoNormalizeAudit')->name('bulk-auto-audit');
            Route::delete('/{uuid}', 'destroy')->name('destroy');
            Route::get('/{uuid}/add-detail', 'addDetailForm')->name('add-detail');
            Route::post('/{uuid}/add-detail', 'storeDetail')->name('store-detail');
            Route::post('/{id}/approve', 'approve')->name('approve');
            Route::get('/{uuid}/export-pdf', 'exportPdf')->name('export-pdf');
            Route::post('/{id}/known', 'known')->name('known');
            Route::get('/{uuid}/edit', 'edit')->name('edit');
            Route::put('/{uuid}', 'update')->name('update');
            Route::get('/template', 'downloadTemplate')->name('template');
            Route::post('/import', 'import')->name('import');
        });
    Route::post('report-md-products/bulk-known', [ReportMdProductController::class, 'bulkKnown'])->name('report-md-products.bulk-known');
    Route::post('report-md-products/bulk-approve', [ReportMdProductController::class, 'bulkApprove'])->name('report-md-products.bulk-approve');
    Route::get('report-md-products/bulk-known-count', [ReportMdProductController::class, 'bulkKnownCount'])->name('report-md-products.bulk-known-count');
    Route::get('report-md-products/bulk-approve-count', [ReportMdProductController::class, 'bulkApproveCount'])->name('report-md-products.bulk-approve-count');
    Route::get('report-md-products/export-pdf-bulk', [ReportMdProductController::class, 'exportPdfBulk'])
    ->name('report_md_products.export_pdf_bulk');

    Route::prefix('report-retain-exterminations')
        ->name('report_retain_exterminations.')
        ->controller(ReportRetainExterminationController::class)
        ->group(function () {
            Route::get('/', 'index')->name('index');
            Route::get('/create', 'create')->name('create');
            Route::post('/', 'store')->name('store');
            Route::delete('/{uuid}', 'destroy')->name('destroy');
            Route::post('/{id}/approve', 'approve')->name('approve');
            Route::get('/{uuid}/add-detail', 'addDetailForm')->name('add-detail');
            Route::post('/{uuid}/add-detail', 'storeDetail')->name('store-detail');
            Route::get('/{uuid}/export-pdf', 'exportPdf')->name('export-pdf');
        });

    Route::prefix('report-maurer-cookings')
        ->name('report_maurer_cookings.')
        ->controller(ReportMaurerCookingController::class)
        ->group(function () {
            Route::get('/', 'index')->name('index');
            Route::get('/create', 'create')->name('create');
            Route::post('/', 'store')->name('store');
            Route::post('/export-excel', 'exportExcel')->name('export');
            Route::delete('/{uuid}', 'destroy')->name('destroy');
            Route::get('/{uuid}/edit', 'edit')->name('edit');
            Route::put('/{uuid}', 'update')->name('update');
            Route::post('/{id}/approve', 'approve')->name('approve');
            Route::get('/{uuid}/export-pdf', 'exportPdf')->name('export_pdf');
            Route::post('/{id}/known', 'known')->name('known');
        });
    Route::post('report-maurer-cookings/bulk-known', [ReportMaurerCookingController::class, 'bulkKnown'])->name('report-maurer-cookings.bulk-known');
    Route::post('report-maurer-cookings/bulk-approve', [ReportMaurerCookingController::class, 'bulkApprove'])->name('report-maurer-cookings.bulk-approve');
    Route::get('report-maurer-cookings/bulk-known-count', [ReportMaurerCookingController::class, 'bulkKnownCount'])->name('report-maurer-cookings.bulk-known-count');
    Route::get('report-maurer-cookings/bulk-approve-count', [ReportMaurerCookingController::class, 'bulkApproveCount'])->name('report-maurer-cookings.bulk-approve-count');
    Route::get('report-maurer-cookings/export-pdf-bulk', [ReportMaurerCookingController::class, 'exportPdfBulk'])
    ->name('report_maurer_cookings.export_pdf_bulk');

    Route::prefix('report-stuffers')
        ->name('report_stuffers.')
        ->controller(ReportStufferController::class)
        ->group(function () {
            Route::get('/', 'index')->name('index');
            Route::get('/create', 'create')->name('create');
            Route::post('/', 'store')->name('store');
            Route::delete('/{uuid}', 'destroy')->name('destroy');
            Route::get('/{uuid}/add-detail', 'addDetailForm')->name('add-detail');
            Route::post('/{uuid}/add-detail', 'storeDetail')->name('store-detail');
            Route::post('/{id}/approve', 'approve')->name('approve');
            Route::get('/{uuid}/export-pdf', 'exportPdf')->name('export-pdf');
        });

    Route::prefix('report-fessman-cookings')
        ->name('report_fessman_cookings.')
        ->controller(ReportFessmanCookingController::class)
        ->group(function () {
            Route::get('/', 'index')->name('index');
            Route::get('/create', 'create')->name('create');
            Route::post('/', 'store')->name('store');
            Route::post('/export-excel', 'exportExcel')->name('export');
            Route::delete('/{uuid}', 'destroy')->name('destroy');
            Route::get('/{uuid}/edit', 'edit')->name('edit');
            Route::put('/{uuid}', 'update')->name('update');
            Route::post('/{id}/approve', 'approve')->name('approve');
            Route::get('/{uuid}/export-pdf', 'exportPdf')->name('export-pdf');
            Route::post('/{id}/known', 'known')->name('known');
        });
    Route::post('report-fessman-cookings/bulk-known', [ReportFessmanCookingController::class, 'bulkKnown'])->name('report-fessman-cookings.bulk-known');
    Route::post('report-fessman-cookings/bulk-approve', [ReportFessmanCookingController::class, 'bulkApprove'])->name('report-fessman-cookings.bulk-approve');
    Route::get('report-fessman-cookings/bulk-known-count', [ReportFessmanCookingController::class, 'bulkKnownCount'])->name('report-fessman-cookings.bulk-known-count');
    Route::get('report-fessman-cookings/bulk-approve-count', [ReportFessmanCookingController::class, 'bulkApproveCount'])->name('report-fessman-cookings.bulk-approve-count');
    Route::get('report-fessman-cookings/export-pdf-bulk', [ReportFessmanCookingController::class, 'exportPdfBulk'])
    ->name('report_fessman_cookings.export_pdf_bulk');

    Route::get('report_freez_packagings/prod-code-options', [ReportFreezPackagingController::class, 'getProdCodeOptions'])
    ->name('report_freez_packagings.prod_code_options');
    Route::prefix('report-freez-packagings')
        ->name('report_freez_packagings.')
        ->controller(ReportFreezPackagingController::class)
        ->group(function () {
            Route::get('/', 'index')->name('index');
            Route::get('/create', 'create')->name('create');
            Route::post('/', 'store')->name('store');
            Route::post('/export-excel', 'exportExcel')->name('export');
            Route::get('/audit-data', 'auditIndex')->name('audit');
            Route::get('/copy-to-audit/{uuid}', 'copyToAudit')->name('copy-to-audit');
            Route::post('/auto-audit/{uuid}', 'autoNormalizeAudit')->name('auto-audit');
            Route::post('/bulk-auto-audit', 'bulkAutoNormalizeAudit')->name('bulk-auto-audit');
            Route::delete('/{uuid}', 'destroy')->name('destroy');
            Route::get('/{uuid}/add-detail', 'addDetailForm')->name('add-detail');
            Route::post('/{uuid}/add-detail', 'storeDetail')->name('store-detail');
            Route::post('/{id}/approve', 'approve')->name('approve');
            Route::get('/{uuid}/export-pdf', 'exportPdf')->name('export_pdf');
            Route::post('/{id}/known', 'known')->name('known');
            Route::get('/{uuid}/edit', 'edit')->name('edit');
            Route::put('/{uuid}', 'update')->name('update');

        });
    Route::post('report-freez-packagings/bulk-known', [ReportFreezPackagingController::class, 'bulkKnown'])->name('report-freez-packagings.bulk-known');
    Route::post('report-freez-packagings/bulk-approve', [ReportFreezPackagingController::class, 'bulkApprove'])->name('report-freez-packagings.bulk-approve');
    Route::get('report-freez-packagings/bulk-known-count', [ReportFreezPackagingController::class, 'bulkKnownCount'])->name('report-freez-packagings.bulk-known-count');
    Route::get('report-freez-packagings/bulk-approve-count', [ReportFreezPackagingController::class, 'bulkApproveCount'])->name('report-freez-packagings.bulk-approve-count');
    Route::get('report-freez-packagings/export-pdf-bulk', [ReportFreezPackagingController::class, 'exportPdfBulk'])
        ->name('report_freez_packagings.export_pdf_bulk');

    Route::prefix('report-checkweigher-boxes')
        ->name('report_checkweigher_boxes.')
        ->controller(ReportCheckweigherBoxController::class)
        ->group(function () {
            Route::get('/', 'index')->name('index');
            Route::get('/create', 'create')->name('create');
            Route::post('/', 'store')->name('store');
            Route::delete('/{uuid}', 'destroy')->name('destroy');
            Route::get('/{uuid}/add-detail', 'addDetailForm')->name('add-detail');
            Route::post('/{uuid}/add-detail', 'storeDetail')->name('store-detail');
            Route::post('/{id}/approve', 'approve')->name('approve');
            Route::get('/{uuid}/export', 'exportPdf')->name('export');
        });

    Route::prefix('report-smoke-houses')
    ->name('report-smoke-houses.')
    ->controller(ReportSmokeHouseController::class)
    ->group(function () {

        Route::get('/', 'index')->name('index');
        Route::get('/create', 'create')->name('create');
        Route::post('/', 'store')->name('store');
        Route::get('/audit-data', 'auditIndex')->name('audit');
        Route::get('/copy-to-audit/{uuid}', 'copyToAudit')->name('copy-to-audit');
        Route::post('/auto-audit/{uuid}', 'autoNormalizeAudit')->name('auto-audit');
        Route::post('/bulk-auto-audit', 'bulkAutoNormalizeAudit')->name('bulk-auto-audit');
        Route::get('/prod-code-options', 'getProdCodeOptions')->name('prod-code-options');
        Route::get('/{uuid}/edit', 'edit')->name('edit');
        Route::put('/{uuid}', 'update')->name('update');
        Route::delete('/{uuid}', 'destroy')->name('destroy');
        Route::get('/{uuid}/export-pdf', 'exportPdf')->name('export-pdf');
        Route::post('/{id}/approve', 'approve')->name('approve');
        Route::post('/{id}/known', 'known')->name('known');
        Route::post('/export', 'exportExcel')->name('export');

        Route::get('/master/machines/{product_uuid}', 'getMachines')->name('machines');
        Route::get('/master/{master_uuid}/steps', 'getMasterSteps')->name('master-steps');
        Route::get('/master/{master_uuid}/step/{process_name}', 'getMasterStep')->name('master-step');
    });
    Route::post('report-smoke-houses/bulk-known', [ReportSmokeHouseController::class, 'bulkKnown'])->name('report-smoke-houses.bulk-known');
    Route::post('report-smoke-houses/bulk-approve', [ReportSmokeHouseController::class, 'bulkApprove'])->name('report-smoke-houses.bulk-approve');
    Route::get('report-smoke-houses/bulk-known-count', [ReportSmokeHouseController::class, 'bulkKnownCount'])->name('report-smoke-houses.bulk-known-count');
    Route::get('report-smoke-houses/bulk-approve-count', [ReportSmokeHouseController::class, 'bulkApproveCount'])->name('report-smoke-houses.bulk-approve-count');
    Route::get('report-smoke-houses/export-pdf-bulk', [ReportSmokeHouseController::class, 'exportPdfBulk'])
        ->name('report-smoke-houses.export-pdf-bulk');

    Route::prefix('report-retain-samples')
        ->name('report_retain_samples.')
        ->controller(ReportRetainSampleController::class)
        ->group(function () {
            Route::get('/', 'index')->name('index');
            Route::get('/create', 'create')->name('create');
            Route::post('/', 'store')->name('store');
            Route::delete('/{uuid}', 'destroy')->name('destroy');
            Route::get('/{uuid}/add-detail', 'addDetailForm')->name('add-detail');
            Route::post('/{uuid}/add-detail', 'storeDetail')->name('store-detail');
            Route::post('/{id}/approve', 'approve')->name('approve');
            Route::get('/{uuid}/export-pdf', 'exportPdf')->name('export-pdf');
            Route::post('/{id}/known', 'known')->name('known');
        });

    Route::prefix('report-product-verifs')
        ->name('report_product_verifs.')
        ->controller(ReportProductVerifController::class)
        ->group(function () {
            Route::get('/', 'index')->name('index');
            Route::get('/create', 'create')->name('create');
            Route::post('/', 'store')->name('store');
            Route::delete('/{uuid}', 'destroy')->name('destroy');
            Route::get('/{uuid}/add-detail', 'addDetailForm')->name('add-detail');
            Route::post('/{uuid}/add-detail', 'storeDetail')->name('store-detail');
            Route::post('/{id}/approve', 'approve')->name('approve');
            Route::get('/{uuid}/export-pdf', 'exportPdf')->name('export-pdf');
            Route::post('/{id}/known', 'known')->name('known');
        });

    Route::get('report_tofu_verifs/template', [ReportTofuVerifController::class, 'downloadTemplate'])
    ->name('report_tofu_verifs.template');
    Route::post('report_tofu_verifs/import', [ReportTofuVerifController::class, 'importExcel'])
        ->name('report_tofu_verifs.import');
    Route::get('report_tofu_verifs/prod-code-options', [ReportTofuVerifController::class, 'getProdCodeOptions'])
    ->name('report_tofu_verifs.prod_code_options');
    Route::prefix('report-tofu-verifs')
        ->name('report_tofu_verifs.')
        ->controller(ReportTofuVerifController::class)
        ->group(function () {
            Route::get('/', 'index')->name('index');
            Route::get('/create', 'create')->name('create');
            Route::post('/', 'store')->name('store');
            Route::post('/export-excel', 'exportExcel')->name('export_excel');
            Route::get('/audit-data', 'auditIndex')->name('audit');
            Route::get('/copy-to-audit/{uuid}', 'copyToAudit')->name('copy-to-audit');
            Route::delete('/{uuid}', 'destroy')->name('destroy');
            Route::get('/{uuid}/edit', 'edit')->name('edit');
            Route::put('/{uuid}', 'update')->name('update');
            Route::post('/{id}/approve', 'approve')->name('approve');
            Route::get('/{uuid}/export', 'exportPdf')->name('export');
            Route::post('/{id}/known', 'known')->name('known');
        });
    Route::post('report-tofu-verifs/bulk-known', [ReportTofuVerifController::class, 'bulkKnown'])->name('report-tofu-verifs.bulk-known');
    Route::post('report-tofu-verifs/bulk-approve', [ReportTofuVerifController::class, 'bulkApprove'])->name('report-tofu-verifs.bulk-approve');
    Route::get('report-tofu-verifs/bulk-known-count', [ReportTofuVerifController::class, 'bulkKnownCount'])->name('report-tofu-verifs.bulk-known-count');
    Route::get('report-tofu-verifs/bulk-approve-count', [ReportTofuVerifController::class, 'bulkApproveCount'])->name('report-tofu-verifs.bulk-approve-count');
    Route::get('report-tofu-verifs/export-pdf-bulk', [ReportTofuVerifController::class, 'exportPdfBulk'])
    ->name('report_tofu_verifs.export_pdf_bulk');

    Route::prefix('report-prod-loss-vacums')
        ->name('report_prod_loss_vacums.')
        ->controller(ReportProdLossVacumController::class)
        ->group(function () {
            Route::get('/', 'index')->name('index');
            Route::get('/create', 'create')->name('create');
            Route::post('/', 'store')->name('store');
            Route::delete('/{uuid}', 'destroy')->name('destroy');
            Route::get('/{uuid}/add-detail', 'addDetailForm')->name('add-detail');
            Route::post('/{uuid}/add-detail', 'storeDetail')->name('store-detail');
            Route::post('/{id}/approve', 'approve')->name('approve');
            Route::get('/{uuid}/export-pdf', 'exportPdf')->name('export-pdf');
            Route::post('/{id}/known', 'known')->name('known');
        });

    Route::prefix('report-weight-stuffers')
        ->name('report_weight_stuffers.')
        ->controller(ReportWeightStufferController::class)
        ->group(function () {
            Route::get('/', 'index')->name('index');
            Route::get('/create', 'create')->name('create');
            Route::post('/', 'store')->name('store');
            Route::post('/export-excel', 'exportExcel')->name('export');
            Route::get('/audit-data', 'auditIndex')->name('audit');
            Route::get('/copy-to-audit/{uuid}', 'copyToAudit')->name('copy-to-audit');
            Route::post('/auto-audit/{uuid}', 'autoNormalizeAudit')->name('auto-audit');
            Route::post('/bulk-auto-audit', 'bulkAutoNormalizeAudit')->name('bulk-auto-audit');
            Route::get('/prod-code-options', 'getProdCodeOptions')->name('getProdCodeOptions');
            Route::delete('/{uuid}', 'destroy')->name('destroy');
            Route::get('/{uuid}/add-detail', 'addDetailForm')->name('add-detail');
            Route::post('/{uuid}/add-detail', 'storeDetail')->name('store-detail');
            Route::post('/{id}/approve', 'approve')->name('approve');
            Route::post('/{id}/known', 'known')->name('known');
            Route::get('/{uuid}/export-pdf/{detail_uuid}', 'exportPdf')
            ->name('export-pdf')
            ->where('detail_uuid', '.*');
            Route::get('/{uuid}/edit', 'edit')->name('edit');
            Route::put('/{uuid}', 'update')->name('update');
        });
    Route::post('report-weight-stuffers/bulk-known', [ReportWeightStufferController::class, 'bulkKnown'])->name('report-weight-stuffers.bulk-known');
    Route::post('report-weight-stuffers/bulk-approve', [ReportWeightStufferController::class, 'bulkApprove'])->name('report-weight-stuffers.bulk-approve');
    Route::get('report-weight-stuffers/bulk-known-count', [ReportWeightStufferController::class, 'bulkKnownCount'])->name('report-weight-stuffers.bulk-known-count');
    Route::get('report-weight-stuffers/bulk-approve-count', [ReportWeightStufferController::class, 'bulkApproveCount'])->name('report-weight-stuffers.bulk-approve-count');
    Route::get('report-weight-stuffers/export-pdf-bulk', [ReportWeightStufferController::class, 'exportPdfBulk'])
        ->name('report-weight-stuffers.export_pdf_bulk');

    Route::get('report_packaging_verifs/boiling-code-options', [ReportPackagingVerifController::class, 'getBoilingCodeOptions'])
    ->name('report_packaging_verifs.boiling_code_options');
    Route::prefix('report-packaging-verifs')
        ->name('report_packaging_verifs.')
        ->controller(ReportPackagingVerifController::class)
        ->group(function () {
            Route::get('/', 'index')->name('index');
            Route::get('/create', 'create')->name('create');
            Route::post('/', 'store')->name('store');
            Route::post('/export-excel', 'exportExcel')->name('export');
            Route::get('/audit-data', 'auditIndex')->name('audit');
            Route::get('/copy-to-audit/{uuid}', 'copyToAudit')->name('copy-to-audit');
            Route::post('/auto-audit/{uuid}', 'autoNormalizeAudit')->name('auto-audit');
            Route::post('/bulk-auto-audit', 'bulkAutoNormalizeAudit')->name('bulk-auto-audit');
            Route::get('/gramase-options', 'getGramaseOptions')->name('getGramaseOptions');
            Route::delete('/{uuid}', 'destroy')->name('destroy');
            Route::get('/{uuid}/add-detail', 'addDetailForm')->name('add-detail');
            Route::post('/{uuid}/add-detail', 'storeDetail')->name('store-detail');
            Route::post('/{id}/approve', 'approve')->name('approve');
            Route::get('/{uuid}/export-pdf', 'exportPdf')->name('export-pdf');
            Route::post('/{id}/known', 'known')->name('known');
            Route::get('/{uuid}/edit', 'edit')->name('edit');
            Route::put('/{uuid}', 'update')->name('update');
        });
    Route::post('report-packaging-verifs/bulk-known', [ReportPackagingVerifController::class, 'bulkKnown'])->name('report-packaging-verifs.bulk-known');
    Route::post('report-packaging-verifs/bulk-approve', [ReportPackagingVerifController::class, 'bulkApprove'])->name('report-packaging-verifs.bulk-approve');
    Route::get('report-packaging-verifs/bulk-known-count', [ReportPackagingVerifController::class, 'bulkKnownCount'])->name('report-packaging-verifs.bulk-known-count');
    Route::get('report-packaging-verifs/bulk-approve-count', [ReportPackagingVerifController::class, 'bulkApproveCount'])->name('report-packaging-verifs.bulk-approve-count');
    Route::get('report-packaging-verifs/export-pdf-bulk', [ReportPackagingVerifController::class, 'exportPdfBulk'])
    ->name('report_packaging_verifs.export_pdf_bulk');

    Route::prefix('formulas')
        ->name('formulas.')
        ->controller(FormulaController::class)
        ->group(function () {
            Route::get('/', 'index')->name('index');
            Route::get('/create', 'create')->name('create');
            Route::post('/', 'store')->name('store');
            Route::get('/{uuid}/edit-name', 'edit')->name('editName');
            Route::put('/{uuid}', 'update')->name('updateName');
            Route::delete('/{uuid}', 'destroy')->name('destroy');
            Route::get('/{uuid}/detail', 'detail')->name('detail');
            Route::post('/{uuid}/add-detail', 'addDetail')->name('addDetail');
            Route::delete('/{uuid}/delete-detail/{detail_uuid}', 'deleteDetail')->name('deleteDetail');
            Route::delete('/{uuid}/delete-detail-by-name/{formulation_name}', 'deleteDetailByName')->name('deleteDetailByName');
            Route::get('/template', 'downloadTemplate')->name('template');
            Route::post('/import', 'import')->name('import');
        });

    Route::get('report_emulsion_makings/template', [ReportEmulsionMakingController::class, 'downloadTemplate'])
    ->name('report_emulsion_makings.template');
    Route::post('report_emulsion_makings/import', [ReportEmulsionMakingController::class, 'importExcel'])
    ->name('report_emulsion_makings.import');
    Route::prefix('report-emulsion-makings')
        ->name('report_emulsion_makings.')
        ->controller(ReportEmulsionMakingController::class)
        ->group(function () {
            Route::get('/', 'index')->name('index');
            Route::get('/create', 'create')->name('create');
            Route::post('/', 'store')->name('store');
            Route::post('/export-excel', 'exportExcel')->name('export');
            Route::get('/audit-data', 'auditIndex')->name('audit');
            Route::get('/copy-to-audit/{uuid}', 'copyToAudit')->name('copy-to-audit');
            Route::post('/auto-audit/{uuid}', 'autoNormalizeAudit')->name('auto-audit');
            Route::post('/bulk-auto-audit', 'bulkAutoNormalizeAudit')->name('bulk-auto-audit');
            Route::delete('/{uuid}', 'destroy')->name('destroy');
            Route::get('/{uuid}/add-detail', 'addDetailForm')->name('add-detail');
            Route::post('/{uuid}/add-detail', 'storeDetail')->name('store-detail');
            Route::post('/{id}/approve', 'approve')->name('approve');
            Route::get('/{uuid}/export-pdf', 'exportPdf')->name('export-pdf');
            Route::post('/{id}/known', 'known')->name('known');
            Route::get('/{uuid}/edit', 'edit')->name('edit');
            Route::put('/{uuid}', 'update')->name('update');
            Route::get('/template', 'downloadTemplate')->name('template');
            Route::post('/import', 'import')->name('import');
        });
    Route::post('report-emulsion-makings/bulk-known', [ReportEmulsionMakingController::class, 'bulkKnown'])->name('report-emulsion-makings.bulk-known');
    Route::post('report-emulsion-makings/bulk-approve', [ReportEmulsionMakingController::class, 'bulkApprove'])->name('report-emulsion-makings.bulk-approve');
    Route::get('report-emulsion-makings/bulk-known-count', [ReportEmulsionMakingController::class, 'bulkKnownCount'])->name('report-emulsion-makings.bulk-known-count');
    Route::get('report-emulsion-makings/bulk-approve-count', [ReportEmulsionMakingController::class, 'bulkApproveCount'])->name('report-emulsion-makings.bulk-approve-count');
    Route::get('report-emulsion-makings/export-pdf-bulk', [ReportEmulsionMakingController::class, 'exportPdfBulk'])
    ->name('report_emulsion_makings.export_pdf_bulk');

    Route::prefix('report-process-productions')
        ->name('report_process_productions.')
        ->controller(ReportProcessProdController::class)
        ->group(function () {
            Route::get('/', 'index')->name('index');
            Route::get('/create', 'create')->name('create');
            Route::post('/', 'store')->name('store');
            Route::post('/export-excel', 'exportExcel')->name('export_excel');
            Route::get('/audit-data', 'auditIndex')->name('audit');
            Route::get('/copy-to-audit/{uuid}', 'copyToAudit')->name('copy-to-audit');
            Route::post('/auto-audit/{uuid}', 'autoNormalizeAudit')->name('auto-audit');
            Route::post('/bulk-auto-audit', 'bulkAutoNormalizeAudit')->name('bulk-auto-audit');
            Route::get('/prod-code-options', 'getProdCodeOptions')->name('getProdCodeOptions');
            Route::delete('/{uuid}', 'destroy')->name('destroy');
            Route::get('/add-detail/{reportUuid}', 'addDetail')->name('add_detail');
            Route::post('/add-detail/{reportUuid}', 'storeDetail')->name('store_detail');
            Route::post('/{id}/approve', 'approve')->name('approve');
            Route::get('/{uuid}/export', 'exportPdf')->name('export');
            Route::post('/{id}/known', 'known')->name('known');
            Route::get('/{uuid}/edit', 'edit')->name('edit');
            Route::put('/{uuid}', 'update')->name('update');

            // AJAX Endpoints
            Route::get('/get-formulas/{productUuid}', 'getFormulas')->name('getFormulas');
            Route::get('/get-formulations/{formulaUuid}', 'getFormulations')->name('getFormulations');
            Route::get('/get-formulas-by-name', 'getFormulasByName')->name('getFormulasByName');

        });
    Route::post('report-process-productions/bulk-known', [ReportProcessProdController::class, 'bulkKnown'])->name('report-process-productions.bulk-known');
    Route::post('report-process-productions/bulk-approve', [ReportProcessProdController::class, 'bulkApprove'])->name   ('report-process-productions.bulk-approve');
    Route::get('report-process-productions/bulk-known-count', [ReportProcessProdController::class, 'bulkKnownCount'])->name('report-process-productions.bulk-known-count');
    Route::get('report-process-productions/bulk-approve-count', [ReportProcessProdController::class, 'bulkApproveCount'])->name('report-process-productions.bulk-approve-count');
    Route::get('report-process-productions/export-pdf-bulk', [ReportProcessProdController::class, 'exportPdfBulk'])->name('report-process-productions.bulk-export-pdf');
    Route::get('report_process_productions/prod-code-suggestions', [ReportProcessProdController::class, 'getProdCodeSuggestions'])
    ->name('report_process_productions.getProdCodeSuggestions');

    Route::prefix('standard-stuffers')->name('standard-stuffers.')->controller(StandardStufferController::class)->group(function () {
        Route::get('/', 'index')->name('index');
        Route::get('/create', 'create')->name('create');
        Route::post('/', 'store')->name('store');
        Route::get('/{uuid}/edit', 'edit')->name('edit');
        Route::put('/{uuid}', 'update')->name('update');
        Route::delete('/{uuid}', 'destroy')->name('destroy');
        Route::post('/import', 'import')->name('import');
    });

    Route::prefix('maurer-standards')
        ->name('maurer-standards.')
        ->controller(MaurerStandardController::class)
        ->group(function () {
            Route::get('/', 'index')->name('index');
            Route::get('/create', 'create')->name('create');
            Route::post('/', 'store')->name('store');
            Route::get('/{uuid}/edit', 'edit')->name('edit');
            Route::put('/{uuid}', 'update')->name('update');
            Route::delete('/{uuid}', 'destroy')->name('destroy');
            Route::get('/{product_uuid}/add-detail', 'addDetail')->name('add-detail');
        });

    Route::prefix('fessman-standards')
        ->name('fessman-standards.')
        ->controller(FessmanStandardController::class)
        ->group(function () {
            Route::get('/', 'index')->name('index');
            Route::get('/create', 'create')->name('create');
            Route::post('/', 'store')->name('store');
            Route::get('/{uuid}/edit', 'edit')->name('edit');
            Route::put('/{uuid}', 'update')->name('update');
            Route::delete('/{uuid}', 'destroy')->name('destroy');
            Route::get('/{product_uuid}/add-detail', 'addDetail')->name('add-detail');
        });

    Route::prefix('report-baso-cookings')
        ->name('report_baso_cookings.')
        ->controller(ReportBasoCookingController::class)
        ->group(function () {
            Route::get('/', 'index')->name('index');
            Route::get('/create', 'create')->name('create');
            Route::post('/', 'store')->name('store');
            Route::post('/export-excel', 'exportExcel')->name('export');
            Route::delete('/{uuid}', 'destroy')->name('destroy');
            Route::get('/add-detail/{reportUuid}', [ReportBasoCookingController::class, 'addDetail'])->name('add_detail');
            Route::post('/add-detail/{reportUuid}', [ReportBasoCookingController::class, 'storeDetail'])->name('store_detail');
            Route::get('/{uuid}/export-pdf', 'exportPdf')->name('export_pdf');
            Route::post('/{id}/approve', 'approve')->name('approve');
            Route::post('/{id}/known', 'known')->name('known');
            Route::get('/{uuid}/edit', 'edit')->name('edit');
            Route::put('/{uuid}', 'update')->name('update');
            Route::get('/{uuid}/edit-next', 'editNext')->name('edit_next');
            Route::put('/{uuid}/update-next', 'updateNext')->name('update_next');
        });
    Route::post('report-baso-cookings/bulk-known', [ReportBasoCookingController::class, 'bulkKnown'])->name('report-baso-cookings.bulk-known');
    Route::post('report-baso-cookings/bulk-approve', [ReportBasoCookingController::class, 'bulkApprove'])->name('report-baso-cookings.bulk-approve');
    Route::get('report-baso-cookings/bulk-known-count', [ReportBasoCookingController::class, 'bulkKnownCount'])->name('report-baso-cookings.bulk-known-count');
    Route::get('report-baso-cookings/bulk-approve-count', [ReportBasoCookingController::class, 'bulkApproveCount'])->name('report-baso-cookings.bulk-approve-count');
    Route::get('report-baso-cookings/export-pdf-bulk', [ReportBasoCookingController::class, 'exportPdfBulk'])
    ->name('report_baso_cookings.export_pdf_bulk');

    Route::prefix('report-rtg-steamers')
        ->name('report_rtg_steamers.')
        ->controller(ReportRtgSteamerController::class)
        ->group(function () {
            Route::get('/', 'index')->name('index');
            Route::get('/create', 'create')->name('create');
            Route::post('/', 'store')->name('store');
            Route::post('/export-excel', 'exportExcel')->name('export');
            Route::get('/{uuid}/edit', 'edit')->name('edit');
            Route::put('/{uuid}', 'update')->name('update');
            Route::delete('/{uuid}', 'destroy')->name('destroy');
            Route::get('/add-detail/{reportUuid}', 'addDetail')->name('add_detail');
            Route::post('/add-detail/{reportUuid}', 'storeDetail')->name('store_detail');
            Route::post('/{id}/approve', 'approve')->name('approve');
            Route::post('/{id}/known', 'known')->name('known');
            Route::get('/{uuid}/export-pdf', 'exportPdf')->name('export_pdf');
        });
    Route::post('report-rtg-steamers/bulk-known', [ReportRtgSteamerController::class, 'bulkKnown'])->name('report-rtg-steamers.bulk-known');
    Route::post('report-rtg-steamers/bulk-approve', [ReportRtgSteamerController::class, 'bulkApprove'])->name('report-rtg-steamers.bulk-approve');
    Route::get('report-rtg-steamers/bulk-known-count', [ReportRtgSteamerController::class, 'bulkKnownCount'])->name('report-rtg-steamers.bulk-known-count');
    Route::get('report-rtg-steamers/bulk-approve-count', [ReportRtgSteamerController::class, 'bulkApproveCount'])->name('report-rtg-steamers.bulk-approve-count');
    Route::get('report-rtg-steamers/export-pdf-bulk', [ReportRtgSteamerController::class, 'exportPdfBulk'])
    ->name('report_rtg_steamers.export_pdf_bulk');

    Route::get('report-pasteurs/master/{product_uuid}', [ReportPasteurController::class, 'masterByProduct'])
    ->name('report_pasteurs.master');
    Route::prefix('report-pasteurs')
        ->name('report_pasteurs.')
        ->controller(ReportPasteurController::class)
        ->group(function () {
            Route::get('/', 'index')->name('index');          // list report
            Route::get('/create', 'create')->name('create');  // form create
            Route::post('/', 'store')->name('store');         // simpan data
            Route::post('/export-excel', 'exportExcel')->name('export');
            Route::get('/audit-data', 'auditIndex')->name('audit');
            Route::get('/copy-to-audit/{uuid}', 'copyToAudit')->name('copy-to-audit');
            Route::get('/{uuid}/edit', 'edit')->name('edit'); // form edit
            Route::put('/{uuid}', 'update')->name('update');  // update data
            Route::delete('/{uuid}', 'destroy')->name('destroy'); // hapus report
            Route::get('/add-detail/{reportUuid}', 'addDetail')->name('add_detail');
            Route::post('/add-detail/{reportUuid}', 'storeDetail')->name('store_detail');
            Route::post('/{id}/approve', 'approve')->name('approve');
            Route::post('/{id}/known', 'known')->name('known');
            Route::get('/{uuid}/export-pdf', 'exportPdf')->name('export_pdf');
        });
    Route::post('report-pasteurs/bulk-known', [ReportPasteurController::class, 'bulkKnown'])->name('report-pasteurs.bulk-known');
    Route::post('report-pasteurs/bulk-approve', [ReportPasteurController::class, 'bulkApprove'])->name('report-pasteurs.bulk-approve');
    Route::get('report-pasteurs/bulk-known-count', [ReportPasteurController::class, 'bulkKnownCount'])->name('report-pasteurs.bulk-known-count');
    Route::get('report-pasteurs/bulk-approve-count', [ReportPasteurController::class, 'bulkApproveCount'])->name('report-pasteurs.bulk-approve-count');
    Route::get('report-pasteurs/export-pdf-bulk', [ReportPasteurController::class, 'exportPdfBulk'])
        ->name('report_pasteurs.export_pdf_bulk');

    Route::prefix('report-sauces')
        ->name('report_sauces.')
        ->controller(ReportSauceController::class)
        ->group(function () {
            Route::get('/', 'index')->name('index');
            Route::get('/create', 'create')->name('create');
            Route::post('/', 'store')->name('store');
            Route::post('/export-excel', 'exportExcel')->name('export');
            Route::get('/audit-data', 'auditIndex')->name('audit');
            Route::get('/copy-to-audit/{uuid}', 'copyToAudit')->name('copy-to-audit');
            Route::post('/auto-audit/{uuid}', 'autoNormalizeAudit')->name('auto-audit');
            Route::post('/bulk-auto-audit', 'bulkAutoNormalizeAudit')->name('bulk-auto-audit');
            Route::delete('/{uuid}', 'destroy')->name('destroy');
            Route::post('/{id}/approve', 'approve')->name('approve');
            Route::post('/{id}/known', 'known')->name('known');
            Route::get('/{uuid}/export-pdf', 'exportPdf')->name('export_pdf');
            Route::get('/add-detail/{reportUuid}', 'addDetail')->name('add_detail');
            Route::post('/add-detail/{reportUuid}', 'storeDetail')->name('store_detail');
            Route::get('/{uuid}/edit', 'edit')->name('edit');
            Route::put('/{uuid}', 'update')->name('update');

            Route::get('/get-formulas/{productUuid}', 'getFormulas')->name('getFormulas');
            Route::get('/get-formulations/{formulaUuid}', 'getFormulations')->name('getFormulations');
        });
    Route::post('report-sauces/bulk-known', [ReportSauceController::class, 'bulkKnown'])->name('report-sauces.bulk-known');
    Route::post('report-sauces/bulk-approve', [ReportSauceController::class, 'bulkApprove'])->name('report-sauces.bulk-approve');
    Route::get('report-sauces/bulk-known-count', [ReportSauceController::class, 'bulkKnownCount'])->name('report-sauces.bulk-known-count');
    Route::get('report-sauces/bulk-approve-count', [ReportSauceController::class, 'bulkApproveCount'])->name('report-sauces.bulk-approve-count');
    Route::get('report-sauces/export-pdf-bulk', [ReportSauceController::class, 'exportPdfBulk'])
    ->name('report_sauces.export_pdf_bulk');

    Route::get('report_siomays/template', [ReportSiomayController::class, 'downloadTemplate'])
        ->name('report_siomays.template');
    Route::post('report_siomays/import', [ReportSiomayController::class, 'importExcel'])
        ->name('report_siomays.import');
    Route::prefix('report-siomays')
        ->name('report_siomays.')
        ->controller(ReportSiomayController::class)
        ->group(function () {
            Route::get('/', 'index')->name('index');
            Route::get('/create', 'create')->name('create');
            Route::post('/', 'store')->name('store');
            Route::post('/export-excel', 'exportExcel')->name('export');
            Route::get('/audit-data', 'auditIndex')->name('audit');
            Route::get('/copy-to-audit/{uuid}', 'copyToAudit')->name('copy-to-audit');
            Route::post('/auto-audit/{uuid}', 'autoNormalizeAudit')->name('auto-audit');
            Route::post('/bulk-auto-audit', 'bulkAutoNormalizeAudit')->name('bulk-auto-audit');
            Route::delete('/{uuid}', 'destroy')->name('destroy');
            Route::post('/{id}/approve', 'approve')->name('approve');
            Route::post('/{id}/known', 'known')->name('known');
            Route::get('/{uuid}/export-pdf', 'exportPdf')->name('export_pdf');
            Route::get('/add-detail/{reportUuid}', 'addDetail')->name('add_detail');
            Route::post('/add-detail/{reportUuid}', 'storeDetail')->name('store_detail');
            Route::get('/{uuid}/edit', 'edit')->name('edit');
            Route::put('/{uuid}', 'update')->name('update');
        });
    Route::post('report-siomays/bulk-known', [ReportSiomayController::class, 'bulkKnown'])->name('report-siomays.bulk-known');
    Route::post('report-siomays/bulk-approve', [ReportSiomayController::class, 'bulkApprove'])->name('report-siomays.bulk-approve');
    Route::get('report-siomays/bulk-known-count', [ReportSiomayController::class, 'bulkKnownCount'])->name('report-siomays.bulk-known-count');
    Route::get('report-siomays/bulk-approve-count', [ReportSiomayController::class, 'bulkApproveCount'])->name('report-siomays.bulk-approve-count');



    Route::post(
    'report-startup-labels/export-excel',
        [ReportStartupLabelController::class, 'exportExcel']
    )->name('report_startup_labels.exportExcel');
    Route::get('report-emulsion-makings/export-pdf-bulk', [ReportEmulsionMakingController::class, 'exportPdfBulk'])
    ->name('report_emulsion_makings.export_pdf_bulk');
    Route::get('report-siomays/export-pdf-bulk', [ReportSiomayController::class, 'exportPdfBulk'])
    ->name('report_siomays.export_pdf_bulk');
    Route::get('report-startup-labels/export-pdf-bulk', [ReportStartupLabelController::class, 'exportPdfBulk'])
        ->name('report_startup_labels.export_pdf_bulk');

    Route::prefix('report-startup-labels')
        ->name('report_startup_labels.')
        ->controller(ReportStartupLabelController::class)
        ->group(function () {
            Route::get('/', 'index')->name('index');
            Route::get('/create', 'create')->name('create');
            Route::post('/', 'store')->name('store');
            Route::get('/{uuid}', 'show')->name('show');
            Route::get('/{uuid}/edit', 'edit')->name('edit');
            Route::put('/{uuid}', 'update')->name('update');
            Route::delete('/{uuid}', 'destroy')->name('destroy');
            Route::get('/{uuid}/export-pdf', 'exportPdf')->name('exportPdf');
            Route::post('/{id}/approve', 'approve')->name('approve');
            Route::post('/{id}/known', 'known')->name('known');
        });
    Route::post('report-startup-labels/bulk-known', [ReportStartupLabelController::class, 'bulkKnown'])->name('report-startup-labels.bulk-known');
    Route::post('report-startup-labels/bulk-approve', [ReportStartupLabelController::class, 'bulkApprove'])->name('report-startup-labels.bulk-approve');
    Route::get('report-startup-labels/bulk-known-count', [ReportStartupLabelController::class, 'bulkKnownCount'])->name('report-startup-labels.bulk-known-count');
    Route::get('report-startup-labels/bulk-approve-count', [ReportStartupLabelController::class, 'bulkApproveCount'])->name('report-startup-labels.bulk-approve-count');
    

    Route::get('report_mt_cleans/audit-data', [ReportMtCleanController::class, 'auditIndex'])
        ->name('report_mt_cleans.audit');
    Route::get('report_mt_cleans/copy-to-audit/{uuid}', [ReportMtCleanController::class, 'copyToAudit'])
        ->name('report_mt_cleans.copy-to-audit');
    Route::get('report-mt-cleans/export-pdf-bulk', [ReportMtCleanController::class, 'exportPdfBulk'])
        ->name('report_mt_cleans.export_pdf_bulk');
    Route::post('report_mt_cleans/auto-audit/{uuid}', [ReportMtCleanController::class, 'autoNormalizeAudit'])
    ->name('report_mt_cleans.auto-audit');
    Route::prefix('report-mt-cleans')
        ->name('report_mt_cleans.')
        ->controller(ReportMtCleanController::class)
        ->group(function () {
            Route::get('/', 'index')->name('index');
            Route::get('/create', 'create')->name('create');
            Route::post('/', 'store')->name('store');
            Route::post('/bulk-auto-audit', 'bulkAutoNormalizeAudit')->name('bulk-auto-audit');
            Route::get('/{uuid}', 'show')->name('show');
            Route::get('/{uuid}/edit', 'edit')->name('edit');
            Route::put('/{uuid}', 'update')->name('update');
            Route::delete('/{uuid}', 'destroy')->name('destroy');
            Route::get('/{uuid}/export-pdf', 'exportPdf')
                ->name('exportPdf');
            Route::post('/{id}/approve', 'approve')
                ->name('approve');
            Route::post('/{id}/known', 'known')
                ->name('known');
            Route::post('/export-excel', 'exportExcel')
                ->name('exportExcel');
        });
    Route::post('report-mt-cleans/bulk-known', [ReportMtCleanController::class, 'bulkKnown'])->name('report-mt-cleans.bulk-known');
    Route::post('report-mt-cleans/bulk-approve', [ReportMtCleanController::class, 'bulkApprove'])->name('report-mt-cleans.bulk-approve');
    Route::get('report-mt-cleans/bulk-known-count', [ReportMtCleanController::class, 'bulkKnownCount'])->name('report-mt-cleans.bulk-known-count');
    Route::get('report-mt-cleans/bulk-approve-count', [ReportMtCleanController::class, 'bulkApproveCount'])->name('report-mt-cleans.bulk-approve-count');


    Route::get('report-audit-packing-primers/export-pdf-bulk', [ReportAuditPackingPrimerController::class, 'exportPdfBulk'])->name('report_audit_packing_primers.exportPdfBulk');

    Route::prefix('report-audit-packing-primers')
    ->name('report_audit_packing_primers.')
    ->controller(ReportAuditPackingPrimerController::class)
    ->group(function () {
        Route::get('/', 'index')->name('index');
        Route::get('/create', 'create')->name('create');
        Route::post('/', 'store')->name('store');
        Route::get('/{uuid}/edit', 'edit')->name('edit');
        Route::put('/{uuid}', 'update')->name('update');
        Route::delete('/{uuid}', 'destroy')->name('destroy');
        Route::get('/{uuid}/export-pdf', 'exportPdf')->name('export-pdf');
    });
    

    Route::get('report_waterbaths/master/{productUuid}', [ReportWaterbathController::class, 'masterStandard'])
    ->name('report_waterbaths.master_standard');
    Route::prefix('report-waterbaths')
        ->name('report_waterbaths.')
        ->controller(ReportWaterbathController::class)
        ->group(function () {
            Route::get('/', 'index')->name('index');
            Route::get('/create', 'create')->name('create');
            Route::post('/', 'store')->name('store');
            Route::post('/export-excel', 'exportExcel')->name('export');
            Route::get('/audit-data', 'auditIndex')->name('audit');
            Route::get('/copy-to-audit/{uuid}', 'copyToAudit')->name('copy-to-audit');
            Route::post('/auto-audit/{uuid}', 'autoNormalizeAudit')->name('auto-audit');
            Route::post('/bulk-auto-audit', 'bulkAutoNormalizeAudit')->name('bulk-auto-audit');
            Route::delete('/{uuid}', 'destroy')->name('destroy');
            Route::post('/{id}/approve', 'approve')->name('approve');
            Route::post('/{id}/known', 'known')->name('known');
             Route::get('/{uuid}/export-pdf', 'exportPdf')->name('export_pdf');
             Route::get('/add-detail/{reportUuid}', 'addDetail')->name('add_detail');
            Route::post('/add-detail/{reportUuid}', 'storeDetail')->name('store_detail');
            Route::get('/{uuid}/edit', 'edit')->name('edit');
            Route::put('/{uuid}', 'update')->name('update');
        });
    Route::post('report-waterbaths/bulk-known', [ReportWaterbathController::class, 'bulkKnown'])->name('report-waterbaths.bulk-known');
    Route::post('report-waterbaths/bulk-approve', [ReportWaterbathController::class, 'bulkApprove'])->name('report-waterbaths.bulk-approve');
    Route::get('report-waterbaths/bulk-known-count', [ReportWaterbathController::class, 'bulkKnownCount'])->name('report-waterbaths.bulk-known-count');
    Route::get('report-waterbaths/bulk-approve-count', [ReportWaterbathController::class, 'bulkApproveCount'])->name('report-waterbaths.bulk-approve-count');
    Route::get('report-waterbaths/export-pdf-bulk', [ReportWaterbathController::class, 'exportPdfBulk'])
        ->name('report_waterbaths.export_pdf_bulk');

    Route::get('report_changeover_cleanings/audit-data', [ReportChangeoverCleaningController::class, 'auditIndex'])
        ->name('report_changeover_cleanings.audit');
    Route::get('report_changeover_cleanings/copy-to-audit/{uuid}', [ReportChangeoverCleaningController::class, 'copyToAudit'])
        ->name('report_changeover_cleanings.copy-to-audit');
    Route::get('report-changeover-cleanings/export-pdf-bulk', [ReportChangeoverCleaningController::class, 'exportPdfBulk'])
        ->name('report-changeover-cleanings.export_pdf_bulk');
    Route::post('report_changeover_cleanings/auto-audit/{uuid}', [ReportChangeoverCleaningController::class, 'autoNormalizeAudit'])
    ->name('report_changeover_cleanings.auto-audit');
    Route::prefix('report-changeover-cleanings')
    ->name('report_changeover_cleanings.')
    ->controller(ReportChangeoverCleaningController::class)
    ->group(function () {
        Route::get('/', 'index')->name('index');
        Route::get('/create', 'create')->name('create');
        Route::post('/', 'store')->name('store');
        Route::post('/bulk-auto-audit', 'bulkAutoNormalizeAudit')->name('bulk-auto-audit');
        Route::get('/{uuid}', 'show')->name('show');
        Route::get('/{uuid}/edit', 'edit')->name('edit');
        Route::put('/{uuid}', 'update')->name('update');
        Route::delete('/{uuid}', 'destroy')->name('destroy');
        Route::post('/{id}/approve', 'approve')->name('approve');
        Route::post('/{id}/known', 'known')->name('known');
        Route::get('/{uuid}/export-pdf', 'exportPdf')->name('exportPdf');
        Route::post('/export-excel', 'exportExcel')
                ->name('exportExcel');
    });
    Route::post('report-changeover-cleanings/bulk-known', [ReportChangeoverCleaningController::class, 'bulkKnown'])->name('report-changeover-cleanings.bulk-known');
    Route::post('report-changeover-cleanings/bulk-approve', [ReportChangeoverCleaningController::class, 'bulkApprove'])->name('report-changeover-cleanings.bulk-approve');
    Route::get('report-changeover-cleanings/bulk-known-count', [ReportChangeoverCleaningController::class, 'bulkKnownCount'])->name('report-changeover-cleanings.bulk-known-count');
    Route::get('report-changeover-cleanings/bulk-approve-count', [ReportChangeoverCleaningController::class, 'bulkApproveCount'])->name('report-changeover-cleanings.bulk-approve-count');
    

    Route::get('report_thawings/template', [ReportThawingController::class, 'downloadTemplate'])
    ->name('report_thawings.template');
    Route::post('report_thawings/import', [ReportThawingController::class, 'importExcel'])
    ->name('report_thawings.import');
    Route::prefix('report-thawings')
        ->name('report_thawings.')
        ->controller(ReportThawingController::class)
        ->group(function () {

            Route::get('/', 'index')->name('index');

            Route::get('/create', 'create')->name('create');
            Route::post('/', 'store')->name('store');

            Route::post('/export-excel', 'exportExcel')->name('export');
            Route::get('/audit-data', 'auditIndex')->name('audit');
            Route::get('/copy-to-audit/{uuid}', 'copyToAudit')->name('copy-to-audit');
            Route::post('/auto-audit/{uuid}', 'autoNormalizeAudit')->name('auto-audit');
            Route::post('/bulk-auto-audit', 'bulkAutoNormalizeAudit')->name('bulk-auto-audit');

            Route::get('/{uuid}/edit', 'edit')->name('edit');
            Route::put('/{uuid}', 'update')->name('update');

            Route::delete('/{uuid}', 'destroy')->name('destroy');

            Route::post('/{id}/known', 'known')->name('known');
            Route::post('/{id}/approve', 'approve')->name('approve');

            Route::get('/{uuid}/export-pdf', 'exportPdf')->name('export_pdf');

            Route::get('/{uuid}/details/create', 'addDetail')
                ->name('details.create');

            Route::post('/{uuid}/details', 'storeDetail')
                ->name('details.store');
        });
    Route::post('report-thawings/bulk-known', [ReportThawingController::class, 'bulkKnown'])->name('report-thawings.bulk-known');
    Route::post('report-thawings/bulk-approve', [ReportThawingController::class, 'bulkApprove'])->name('report-thawings.bulk-approve');
    Route::get('report-thawings/bulk-known-count', [ReportThawingController::class, 'bulkKnownCount'])->name('report-thawings.bulk-known-count');
    Route::get('report-thawings/bulk-approve-count', [ReportThawingController::class, 'bulkApproveCount'])->name('report-thawings.bulk-approve-count');
    Route::get('report-thawings/export-pdf-bulk', [ReportThawingController::class, 'exportPdfBulk'])
    ->name('report_thawings.export_pdf_bulk');

    Route::prefix('traceability')->name('traceability.')->group(function () {
        Route::get('/', [TraceabilityController::class, 'index'])->name('index');
        Route::get('/search', [TraceabilityController::class, 'search'])->name('search');
        Route::get('/form-details', [TraceabilityController::class, 'formDetails'])->name('formDetails');
    });

    Route::post('user-sync', [ApiController::class, 'syncUser']);
    Route::post('user-desync', [ApiController::class, 'desyncUser']);

    Route::get('/production-codes', [ReportRmArrivalController::class, 'productionCodes'])
    ->name('production-codes');

    Route::get('/master-checklist-items/by-section/{sectionUuid}', [MasterChecklistItemController::class, 'bySection'])
    ->name('master_checklist_items.by_section');

    Route::patch('/master-checklist-items/{uuid}/toggle-active', [MasterChecklistItemController::class, 'toggleActive'])
    ->name('master_checklist_items.toggle_active');


    Route::get('/formulas/{uuid}/edit', [FormulaController::class, 'editDetail'])
    ->name('formulas.editDetail');

    Route::put('/formulas/{uuid}/update', [FormulaController::class, 'updateDetail'])
        ->name('formulas.updateDetail');

    Route::get('/check-vars', function () {
        dd(php_ini_loaded_file(), ini_get('max_input_vars'));
    });

    Route::get('master-pasteurs/by-product/{product_uuid}', [MasterPasteurController::class, 'byProduct'])
        ->name('master_pasteurs.by_product');

    Route::resource('master-pasteurs', MasterPasteurController::class)
        ->parameters(['master-pasteurs' => 'master_pasteur'])
        ->names('master_pasteurs')
        ->except(['show']);

    });

    Route::post('report_md_rejects/bulk-known', [ReportMdRejectController::class, 'bulkKnown'])->name('report_md_rejects.bulk-known');
    Route::post('report_md_rejects/bulk-approve', [ReportMdRejectController::class, 'bulkApprove'])->name('report_md_rejects.bulk-approve');
    Route::get('report_md_rejects/bulk-known-count', [ReportMdRejectController::class, 'bulkKnownCount'])->name('report_md_rejects.bulk-known-count');
    Route::get('report_md_rejects/bulk-approve-count', [ReportMdRejectController::class, 'bulkApproveCount'])->name('report_md_rejects.bulk-approve-count');
    Route::get('report_md_rejectss/export-pdf-bulk', [ReportMdRejectController::class, 'exportPdfBulk'])
    ->name('report_md_rejects.export_pdf_bulk');
    Route::get('report_md_rejects/template', [ReportMdRejectController::class, 'downloadTemplate'])
    ->name('report_md_rejects.template');
    Route::post('report_md_rejects/import', [ReportMdRejectController::class, 'importExcel'])
        ->name('report_md_rejects.import');
    Route::prefix('report-md-rejects')
    ->name('report_md_rejects.')
    ->controller(ReportMdRejectController::class)
    ->group(function () {
        Route::get('/', 'index')->name('index');
        Route::get('/create', 'create')->name('create');
        Route::post('/', 'store')->name('store');
        Route::post('/export-excel', 'exportExcel')->name('export');
        Route::get('/audit-data', 'auditIndex')->name('audit');
        Route::get('/copy-to-audit/{uuid}', 'copyToAudit')->name('copy-to-audit');
        Route::post('/auto-audit/{uuid}', 'autoNormalizeAudit')->name('auto-audit');
        Route::post('/bulk-auto-audit', 'bulkAutoNormalizeAudit')->name('bulk-auto-audit');
        Route::delete('/{uuid}', 'destroy')->name('destroy');
        Route::get('/{uuid}/edit', 'edit')->name('edit');
        Route::put('/{uuid}', 'update')->name('update');
        Route::post('/{id}/approve', 'approve')->name('approve');
        Route::get('/{uuid}/export-pdf', 'exportPdf')->name('export-pdf');
        Route::post('/{id}/known', 'known')->name('known');
    });
});