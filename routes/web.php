<?php

use App\Http\Controllers\ProfileController;
use App\Http\Controllers\BuildingController;
use App\Http\Controllers\RoomController;
use App\Http\Controllers\CategoryController;
use App\Http\Controllers\FacultyController;
use App\Http\Controllers\DepartmentController;
use App\Http\Controllers\PersonInChargeController;
use App\Http\Controllers\AssetFunctionController;
use App\Http\Controllers\FundingSourceController;
use App\Http\Controllers\InstitutionController;
use App\Http\Controllers\AssetController;
use App\Http\Controllers\PublicAssetController;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\BookAssetController;
use App\Http\Controllers\EmployeeController;
use App\Http\Controllers\AssetAssignmentController;
use App\Http\Controllers\PublicVerificationController;
use App\Http\Controllers\AssetAssignmentHistoryController;
use App\Http\Controllers\AssignedAssetController;
use App\Http\Controllers\AssetMaintenanceController;
use App\Http\Controllers\MaintenanceHistoryController;
use App\Http\Controllers\AssetInspectionController;
use App\Http\Controllers\InspectionHistoryController;
use App\Http\Controllers\VehicleLogController;
use App\Http\Controllers\AssetDisposalController;
use App\Http\Controllers\DisposedAssetController;
use App\Http\Controllers\WebhookController;
use App\Http\Controllers\EmployeeAccountController;
use App\Http\Controllers\AssetMappingController;
use App\Http\Controllers\Auth\SocialLoginController;
use App\Http\Controllers\Auth\SsoLoginController;
use App\Http\Controllers\MaintenanceScheduleController;
use App\Http\Controllers\VendorController;
use App\Http\Controllers\ProcurementController;
use App\Http\Controllers\SettingController;
use App\Http\Controllers\RkasController;
use App\Http\Controllers\RabController;
use Illuminate\Support\Facades\Route;
use App\Http\Controllers\LabController;
use App\Http\Controllers\AssetReportController;
use App\Http\Controllers\BorrowRequestController;
use App\Http\Controllers\UserBorrowController;
use App\Http\Controllers\UserVehicleController;

// === Rute untuk Google SSO ===
Route::get('/auth/google/redirect', [SocialLoginController::class, 'redirectToGoogle'])
    ->name('auth.google.redirect'); // <-- Ini yang dipanggil tombol di login.blade.php

Route::get('/auth/google/callback', [SocialLoginController::class, 'handleGoogleCallback']);

Route::get('/auth/sso/redirect', [SsoLoginController::class, 'redirect'])->name('auth.sso.redirect');
Route::get('/auth/sso/callback', [SsoLoginController::class, 'callback'])->name('auth.sso.callback');

// Rute untuk halaman publik
Route::get('/aset/{asset_code_ypt}', [PublicAssetController::class, 'show'])->name('public.assets.show');

// Rute Verifikasi Dokumen Publik
Route::get('/verify/document/{docNumber}', [PublicVerificationController::class, 'verify'])
    ->where('docNumber', '.*')
    ->name('public.verify');

// Rute Verifikasi Dokumen Publik Maintenance
Route::get('/verify/maintenance/{docNumber}', [PublicVerificationController::class, 'verifyMaintenance'])
    ->where('docNumber', '.*')->name('public.verifyMaintenance');

// Route untuk menerima webhook deployment
Route::post('/deploy-webhook-p4s5w0rd', [WebhookController::class, 'handleDeploy'])->name('webhook.deploy');

Route::get('/', function () {
    return view('welcome');
});

Route::get('/dashboard', [DashboardController::class, 'index'])
    ->middleware(['auth', 'verified'])->name('dashboard');

Route::middleware('auth')->group(function () {
    Route::get('/profile', [ProfileController::class, 'edit'])->name('profile.edit');
    Route::patch('/profile', [ProfileController::class, 'update'])->name('profile.update');
    Route::delete('/profile', [ProfileController::class, 'destroy'])->name('profile.destroy');

    // Route untuk CRUD Gedung
    Route::resource('buildings', BuildingController::class)->except(['show', 'create', 'edit']);

    // Route untuk CRUD Ruangan
    Route::resource('rooms', RoomController::class)->except(['show', 'create', 'edit']);
    // Rute baru untuk menangani impor Excel
    Route::post('/rooms/import', [RoomController::class, 'import'])->name('rooms.import');
    // Route untuk CRUD Kategori
    Route::resource('categories', CategoryController::class)->except(['show', 'create', 'edit']);
    Route::post('/categories/import', [CategoryController::class, 'import'])->name('categories.import');
    // Route untuk CRUD Fakultas
    Route::resource('faculties', FacultyController::class)->except(['show', 'create', 'edit']);
    Route::post('/faculties/import', [FacultyController::class, 'import'])->name('faculties.import');
    // Route untuk CRUD Prodi/Unit
    Route::resource('departments', DepartmentController::class)->except(['show', 'create', 'edit']);
    Route::post('/departments/import', [DepartmentController::class, 'import'])->name('departments.import');
    // Route untuk CRUD Penanggung Jawab
    Route::resource('persons-in-charge', PersonInChargeController::class)
        ->parameters(['persons-in-charge' => 'personInCharge'])
        ->except(['show', 'create', 'edit']);
    Route::post('/persons-in-charge/import', [PersonInChargeController::class, 'import'])->name('persons-in-charge.import');
    // Route untuk CRUD Fungsi Barang
    Route::resource('asset-functions', AssetFunctionController::class)
        ->parameters(['asset-functions' => 'assetFunction'])
        ->except(['show', 'create', 'edit']);
    Route::post('/asset-functions/import', [AssetFunctionController::class, 'import'])->name('asset-functions.import');
    // Route untuk CRUD Jenis Pendanaan
    Route::resource('funding-sources', FundingSourceController::class)
        ->parameters(['funding-sources' => 'fundingSource'])
        ->except(['show', 'create', 'edit']);
    Route::post('/funding-sources/import', [FundingSourceController::class, 'import'])->name('funding-sources.import');
    // Route untuk CRUD Lembaga
    Route::resource('institutions', InstitutionController::class)->except(['show', 'create', 'edit']);
    Route::post('/institutions/import', [InstitutionController::class, 'import'])->name('institutions.import');
    // Route untuk Sumary Aset
    Route::post('/assets/bulk-update-fields', [\App\Http\Controllers\AssetController::class, 'bulkUpdateFields'])
        ->name('assets.bulkUpdateFields');
    Route::get('assets/summary', [AssetController::class, 'summary'])->name('assets.summary');
    Route::get('assets/summary/{group}', [AssetController::class, 'summaryShow'])->name('assets.summary.show');
    Route::get('assets/summary-export-excel', [\App\Http\Controllers\AssetController::class, 'summaryExportExcel'])
        ->name('assets.summary.export-excel');

    Route::get('assets/summary-export-pdf', [\App\Http\Controllers\AssetController::class, 'summaryExportPdf'])
        ->name('assets.summary.export-pdf');
    Route::post('assets/summary/preset/save', [\App\Http\Controllers\AssetController::class, 'saveSummaryPreset'])
        ->name('assets.summary.preset.save');
    Route::delete('assets/summary/preset/{preset}', [\App\Http\Controllers\AssetController::class, 'deleteSummaryPreset'])
        ->name('assets.summary.preset.delete');
    Route::post('assets/bulk-move',   [AssetController::class, 'bulkMove'])->name('assets.bulk-move');
    Route::post('assets/bulk-status', [AssetController::class, 'bulkStatus'])->name('assets.bulk-status');
    // Route::get('ajax/buildings/{building}/rooms', [\App\Http\Controllers\AssetController::class, 'roomsByBuilding'])
    //     ->name('ajax.rooms.by-building');
    Route::get('assets/audits', [\App\Http\Controllers\AssetController::class, 'auditsIndex'])
        ->name('assets.audits');
    // Route baru untuk Ekspor Excel & PDF Aset Aktif
    Route::get('/assets/export-active-excel', [AssetController::class, 'exportActiveExcel'])->name('assets.exportActiveExcel');
    Route::get('/assets/download-active-pdf', [AssetController::class, 'downloadActivePDF'])->name('assets.downloadActivePDF');
    Route::get('/assets/inventory-report-pdf', [AssetController::class, 'downloadInventoryReport'])->name('assets.inventoryReportPdf');
    // Route untuk BAST Serah Terima ke Unit dari halaman Daftar Aset
    Route::post('/assets/unit-bast', [AssetController::class, 'storeUnitBast'])->name('assets.unitBast.store');
    Route::put('/assets/unit-bast/{handover}', [AssetController::class, 'updateUnitBast'])->name('assets.unitBast.update');
    Route::get('/assets/unit-bast/{handover}/download', [AssetController::class, 'downloadUnitBast'])->name('assets.unitBast.download');
    Route::delete('/assets/unit-bast/{handover}', [AssetController::class, 'destroyUnitBast'])->name('assets.unitBast.destroy');
    // Route untuk Download Template Impor Aset (harus sebelum resource agar tidak tertangkap {asset})
    Route::get('/assets/import-template', [AssetController::class, 'downloadImportTemplate'])->name('assets.importTemplate');
    // Route untuk CRUD Aset
    Route::resource('assets', AssetController::class);
    // Route untuk menangani halaman cetak label
    Route::get('/assets-print-labels', [AssetController::class, 'printLabels'])->name('assets.printLabels');
    // Route untuk mencetak profil detail aset (PDF)
    Route::get('/assets/{asset}/print-detail', [AssetController::class, 'printDetail'])->name('assets.printDetail');
    // Route baru untuk Batch Entry
    Route::get('/assets/batch/create', [AssetController::class, 'batchCreate'])->name('assets.batchCreate');
    Route::post('/assets/batch/store', [AssetController::class, 'batchStore'])->name('assets.batchStore');
    // Route baru untuk Impor Batch Aset
    Route::post('/assets/import-batch', [AssetController::class, 'importBatch'])->name('assets.importBatch');
    // Book Asset Management Routes
    Route::get('/books', [BookAssetController::class, 'index'])->name('books.index');
    Route::get('/books/export-excel', [BookAssetController::class, 'exportExcel'])->name('books.exportExcel');
    Route::get('/books/download-pdf', [BookAssetController::class, 'downloadPDF'])->name('books.downloadPDF');
    Route::get('/books/spending-report-pdf', [BookAssetController::class, 'downloadSpendingReportPDF'])->name('books.spendingReportPdf');
    Route::get('/books/spending-report-excel', [BookAssetController::class, 'exportSpendingReportExcel'])->name('books.spendingReportExcel');
    // Route untuk CRUD Pegawai
    Route::resource('employees', EmployeeController::class)->except(['show']);
    Route::post('/employees/import', [EmployeeController::class, 'import'])->name('employees.import');
    // Route untuk proses serah terima aset
    Route::post('/assets/{asset}/assign', [AssetAssignmentController::class, 'store'])->name('assets.assign');
    Route::post('/assets/assignment/{assignment}/return', [AssetAssignmentController::class, 'returnAsset'])->name('assets.return');
    Route::get('/assets/assignment/{assignment}/download-bast/{type}', [AssetAssignmentController::class, 'downloadBast'])
        ->whereIn('type', ['checkout', 'return']) // Hanya izinkan 'checkout' atau 'return'
        ->name('assignments.downloadBast');
    // Route untuk Riwayat Inventaris
    Route::get('/inventory-history', [AssetAssignmentHistoryController::class, 'index'])->name('inventory.history');
    Route::get('/inventory-history/export-excel', [AssetAssignmentHistoryController::class, 'exportExcel'])->name('inventory.exportExcel');
    Route::get('/inventory-history/download-pdf', [AssetAssignmentHistoryController::class, 'downloadPDF'])->name('inventory.downloadPDF');
    // Route untuk Halaman Aset Terpasang/Inventaris Pegawai
    Route::get('/assigned-assets', [AssignedAssetController::class, 'index'])->name('assignedAssets.index');
    // Route untuk Maintenance Aset
    Route::post('/assets/{asset}/maintenance', [AssetMaintenanceController::class, 'store'])->name('maintenance.store');
    Route::delete('/maintenance/{maintenance}', [AssetMaintenanceController::class, 'destroy'])->name('maintenance.destroy');
    Route::get('/maintenance/{maintenance}/download-report', [AssetMaintenanceController::class, 'downloadReport'])->name('maintenance.downloadReport');
    // Route untuk Riwayat Maintenance
    Route::get('/maintenance-history', [MaintenanceHistoryController::class, 'index'])->name('maintenance.history');
    Route::get('/maintenance-history/export-excel', [MaintenanceHistoryController::class, 'exportExcel'])->name('maintenance.exportExcel');
    Route::get('/maintenance-history/download-pdf', [MaintenanceHistoryController::class, 'downloadPDF'])->name('maintenance.downloadPDF');
    // Route untuk Inspeksi Aset
    Route::post('/assets/{asset}/inspection', [AssetInspectionController::class, 'store'])->name('inspections.store');
    // Route::delete('/inspection/{inspection}', [AssetInspectionController::class, 'destroy'])->name('inspections.destroy'); // Aktifkan jika perlu hapus
    Route::get('/inspection/{inspection}/download-bast', [AssetInspectionController::class, 'downloadBast'])->name('inspections.downloadBast');
    // Route untuk Riwayat Inspeksi
    Route::get('/inspection-history', [InspectionHistoryController::class, 'index'])->name('inspection.history');
    Route::get('/inspection-history/export-excel', [InspectionHistoryController::class, 'exportExcel'])->name('inspection.exportExcel');
    Route::get('/inspection-history/download-pdf', [InspectionHistoryController::class, 'downloadPDF'])->name('inspection.downloadPDF');
    // Route untuk Log Kendaraan
    Route::get('/vehicle-logs', [VehicleLogController::class, 'index'])->name('vehicleLogs.index');
    Route::post('/vehicles/{asset}/checkout', [VehicleLogController::class, 'storeCheckout'])->name('vehicles.checkout');
    Route::post('/vehicle-logs/{log}/checkin', [VehicleLogController::class, 'storeCheckin'])->name('vehicleLogs.checkin');
    Route::get('/vehicle-logs/{log}/download-bast/{type}', [VehicleLogController::class, 'downloadBast'])
        ->whereIn('type', ['checkout', 'checkin'])
        ->name('vehicleLogs.downloadBast');
    Route::post('/vehicle-logs/{log}/approve-waka', [VehicleLogController::class, 'approveWaka'])->name('vehicleLogs.approveWaka');
    Route::post('/vehicle-logs/{log}/approve-kepsek', [VehicleLogController::class, 'approveKepsek'])->name('vehicleLogs.approveKepsek');
    Route::post('/vehicle-logs/settings', [VehicleLogController::class, 'saveSettings'])->name('vehicleLogs.saveSettings');
    Route::get('/vehicle-logs/export-excel', [VehicleLogController::class, 'exportExcel'])->name('vehicleLogs.exportExcel');
    Route::get('/vehicle-logs/download-pdf', [VehicleLogController::class, 'downloadPDF'])->name('vehicleLogs.downloadPDF');
    // Route untuk Disposal Aset
    Route::get('/assets/{asset}/dispose', [AssetDisposalController::class, 'create'])->name('disposals.create');
    Route::post('/assets/{asset}/dispose', [AssetDisposalController::class, 'store'])->name('disposals.store');
    Route::get('/disposal/{asset}/download-baph', [AssetDisposalController::class, 'downloadBaph'])->name('disposals.downloadBaph'); // Nanti pakai ID asset
    // Route untuk Riwayat Aset Dihapus
    Route::get('/disposed-assets', [DisposedAssetController::class, 'index'])->name('disposedAssets.index');
    Route::get('/disposed-assets/export-excel', [DisposedAssetController::class, 'exportExcel'])->name('disposedAssets.exportExcel');
    Route::get('/disposed-assets/download-pdf', [DisposedAssetController::class, 'downloadPDF'])->name('disposedAssets.downloadPDF');

    // Route untuk Akun Pegawai <-- TAMBAHKAN BLOK INI
    Route::get('/employees/{employee}/account/create', [EmployeeAccountController::class, 'create'])->name('employee.accounts.create');
    Route::post('/employees/{employee}/account', [EmployeeAccountController::class, 'store'])->name('employee.accounts.store');
    // Route::delete('/employees/account/{user}', [EmployeeAccountController::class, 'destroy'])->name('employee.accounts.destroy'); // Opsional: Hapus akun
    Route::get('/employees/account/{user}/reset-password', [EmployeeAccountController::class, 'showResetPasswordForm'])->name('employee.accounts.resetPasswordForm'); // Tampilkan form reset
    Route::put('/employees/account/{user}/reset-password', [EmployeeAccountController::class, 'updatePassword'])->name('employee.accounts.updatePassword'); // Proses update password
    Route::delete('/employees/account/{user}', [EmployeeAccountController::class, 'destroy'])->name('employee.accounts.destroy'); // Hapus akun user

    // Route untuk Asset Mapping (AI) <-- TAMBAHKAN BLOK INI
    Route::get('/asset-mapping', [AssetMappingController::class, 'index'])->name('asset-mapping.index');
    Route::post('/asset-mapping', [AssetMappingController::class, 'store'])->name('asset-mapping.store');

    // Rute untuk Update Progress Massal
    Route::get('maintenance-schedules/bulk-edit', [MaintenanceScheduleController::class, 'bulkEdit'])
        ->name('maintenance-schedules.bulkEdit');
    Route::post('maintenance-schedules/bulk-update', [MaintenanceScheduleController::class, 'bulkUpdate'])
        ->name('maintenance-schedules.bulkUpdate');

    Route::post('maintenance-schedules/toggle-bulk', [MaintenanceScheduleController::class, 'toggleBulk'])
        ->name('maintenance-schedules.toggleBulk');
    Route::get('maintenance-schedules/clear-bulk', [MaintenanceScheduleController::class, 'clearBulk'])
        ->name('maintenance-schedules.clearBulk');

    // Rute untuk Penjadwalan Massal
    Route::get('maintenance-schedules/create-bulk', [MaintenanceScheduleController::class, 'createBulk'])
        ->name('maintenance-schedules.createBulk');
    Route::post('maintenance-schedules/store-bulk', [MaintenanceScheduleController::class, 'storeBulk'])
        ->name('maintenance-schedules.storeBulk');

    Route::resource('maintenance-schedules', MaintenanceScheduleController::class);

    // TAMBAHKAN DUA RUTE INI
    Route::get('maintenance-schedules/export/excel', [MaintenanceScheduleController::class, 'exportExcel'])
        ->name('maintenance-schedules.exportExcel');
    Route::get('maintenance-schedules/export/pdf', [MaintenanceScheduleController::class, 'exportPdf'])
        ->name('maintenance-schedules.exportPdf');

    // Route Manajemen Lab
    Route::get('/labs', [LabController::class, 'index'])->name('labs.index');
    Route::post('/labs/schedule', [LabController::class, 'storeSchedule'])->name('labs.schedule.store');
    Route::delete('/labs/schedule/{schedule}', [LabController::class, 'destroySchedule'])->name('labs.schedule.destroy');
    Route::post('/labs/log/checkin', [LabController::class, 'storeLog'])->name('labs.log.store');
    Route::post('/labs/log/{log}/checkout', [LabController::class, 'checkoutLog'])->name('labs.log.checkout');
        // Lab inventory overview
        Route::get('/labs/inventory', [LabController::class, 'labsIndex'])->name('labs.inventory');
        // Lab Inventory CRUD routes
        Route::resource('labs', LabController::class);
        // Asset management within a lab
        Route::get('labs/{lab}/assets/create', [LabController::class, 'addAsset'])->name('labs.assets.create');
        Route::post('labs/{lab}/assets', [LabController::class, 'storeAsset'])->name('labs.assets.store');
        Route::get('labs/{lab}/export-pdf', [LabController::class, 'exportPdf'])->name('labs.exportPdf');

    Route::get('/labs/history', [LabController::class, 'history'])->name('labs.history');
    Route::get('/labs/history/excel', [LabController::class, 'exportExcel'])->name('labs.exportExcel');
    Route::get('/labs/history/pdf', [LabController::class, 'downloadPDF'])->name('labs.downloadPDF');

    Route::get('/labs/log/{log}/bast/{type}', [LabController::class, 'downloadBast'])
        ->whereIn('type', ['in', 'out'])
        ->name('labs.log.downloadBast');

    // Route Rekanan (Vendors)
    Route::resource('vendors', VendorController::class)->except(['show', 'create', 'edit']);

    // Route Pengadaan Aset (Procurements)
    Route::resource('procurements', ProcurementController::class);
    Route::post('/procurements/{procurement}/received', [ProcurementController::class, 'markAsReceived'])->name('procurements.received');
    Route::post('/procurements/{procurement}/handover-unit', [ProcurementController::class, 'handoverToUnit'])->name('procurements.handoverUnit');
    Route::put('/procurements/{procurement}/bast/{type}', [ProcurementController::class, 'updateBast'])
        ->whereIn('type', ['vendor_to_school', 'school_to_unit'])
        ->name('procurements.updateBast');
    Route::get('/procurements/{procurement}/download-bast/{type}', [ProcurementController::class, 'downloadBast'])
        ->whereIn('type', ['vendor_to_school', 'school_to_unit'])
        ->name('procurements.downloadBast');
    Route::post('/procurements/{procurement}/convert-to-assets', [ProcurementController::class, 'convertToAssets'])->name('procurements.convertToAssets');

    // System Settings
    Route::get('/settings', [SettingController::class, 'index'])->name('settings.index');
    Route::post('/settings', [SettingController::class, 'update'])->name('settings.update');
    Route::delete('/settings/kop-surat', [SettingController::class, 'deleteKopSurat'])->name('settings.deleteKopSurat');

    // Pelaporan Kerusakan Aset
    Route::get('/asset-reports', [AssetReportController::class, 'index'])->name('asset-reports.index');
    Route::get('/asset-reports/scan', [AssetReportController::class, 'scan'])->name('asset-reports.scan');
    Route::get('/asset-reports/create', [AssetReportController::class, 'create'])->name('asset-reports.create');
    Route::post('/asset-reports', [AssetReportController::class, 'store'])->name('asset-reports.store');

    // Admin Asset Reports
    Route::get('/admin/asset-reports', [AssetReportController::class, 'adminIndex'])->name('admin.asset-reports.index');
    Route::patch('/admin/asset-reports/{report}/status', [AssetReportController::class, 'updateStatus'])->name('admin.asset-reports.status');

    // RKAS Management
    Route::get('rkas/template', [RkasController::class, 'downloadTemplate'])->name('rkas.template');
    Route::post('rkas/import', [RkasController::class, 'import'])->name('rkas.import');
    Route::resource('rkas', RkasController::class);

    // RAB Management
    Route::get('rab/{rab}/export-pdf', [RabController::class, 'exportPdf'])->name('rab.exportPdf');
    Route::post('rab/{rab}/realization-pdf', [RabController::class, 'realizationPdf'])->name('rab.realizationPdf');
    Route::post('rab/{rab}/convert-to-assets', [RabController::class, 'convertToAssets'])->name('rab.convertToAssets');
    Route::post('rab/{rab}/handover', [RabController::class, 'storeHandover'])->name('rab.storeHandover');
    Route::get('rab/{rab}/handover/{handover}/pdf', [RabController::class, 'downloadHandoverBast'])->name('rab.downloadHandoverBast');
    Route::delete('rab/{rab}/handover/{handover}', [RabController::class, 'destroyHandover'])->name('rab.destroyHandover');
    Route::get('get-mta-details', [RabController::class, 'getMtaDetails'])->name('rab.getMtaDetails');
    Route::resource('rab', RabController::class);
    // ============================================================
    // Peminjaman Barang (User)
    // ============================================================
    Route::prefix('peminjaman')->name('user.peminjaman.')->group(function () {
        Route::get('/', [UserBorrowController::class, 'index'])->name('index');
        Route::post('/', [UserBorrowController::class, 'store'])->name('store');
    });

    // ============================================================
    // Peminjaman Kendaraan Dinas (User)
    // ============================================================
    Route::prefix('peminjaman-kendaraan')->name('user.kendaraan.')->group(function () {
        Route::get('/', [UserVehicleController::class, 'index'])->name('index');
        Route::post('/', [UserVehicleController::class, 'store'])->name('store');
        Route::post('/{log}/checkin', [UserVehicleController::class, 'checkin'])->name('checkin');
        Route::get('/{log}/download/{type}', [UserVehicleController::class, 'downloadBast'])
            ->whereIn('type', ['checkout', 'checkin'])
            ->name('downloadBast');
    });

    // ============================================================
    // Peminjaman Aset via Aplikasi-Izin (Admin Management)
    // ============================================================
    Route::prefix('borrow-requests')->name('borrow-requests.')->group(function () {
        Route::get('/', [BorrowRequestController::class, 'index'])->name('index');
        Route::post('/{borrowRequest}/approve', [BorrowRequestController::class, 'approve'])->name('approve');
        Route::post('/{borrowRequest}/reject', [BorrowRequestController::class, 'reject'])->name('reject');
        Route::post('/{borrowRequest}/returned', [BorrowRequestController::class, 'markReturned'])->name('returned');
    });

    // ============================================================
    // Dapodik Pegawai (Self-service)
    // ============================================================
    Route::prefix('dapodik-saya')->name('user.dapodik.')->group(function () {
        Route::get('/', [\App\Http\Controllers\UserDapodikController::class, 'index'])->name('index');
        Route::post('/ajukan', [\App\Http\Controllers\UserDapodikController::class, 'submitRequest'])->name('submit');
    });

    // ============================================================
    // Dapodik Operator (Review Pengajuan)
    // ============================================================
    Route::prefix('operator/dapodik')->name('operator.dapodik.')->group(function () {
        Route::get('/', [\App\Http\Controllers\OperatorDapodikController::class, 'index'])->name('index');
        Route::get('/{changeRequest}', [\App\Http\Controllers\OperatorDapodikController::class, 'show'])->name('show');
        Route::post('/{changeRequest}/approve', [\App\Http\Controllers\OperatorDapodikController::class, 'approve'])->name('approve');
        Route::post('/{changeRequest}/reject', [\App\Http\Controllers\OperatorDapodikController::class, 'reject'])->name('reject');
    });

    // ============================================================
    // Tanda Tangan Digital
    // ============================================================
    Route::prefix('tanda-tangan')->name('tanda-tangan.')->group(function () {
        Route::get('/', [\App\Http\Controllers\DigitalSignatureController::class, 'index'])->name('index');
        Route::post('/setup', [\App\Http\Controllers\DigitalSignatureController::class, 'setup'])->name('setup');
        Route::post('/import-sisfo', [\App\Http\Controllers\DigitalSignatureController::class, 'importFromSisfo'])->name('import-sisfo');
        Route::post('/revoke', [\App\Http\Controllers\DigitalSignatureController::class, 'revoke'])->name('revoke');
        Route::post('/revoke-selected', [\App\Http\Controllers\DigitalSignatureController::class, 'revokeSelected'])->name('revoke-selected');
        Route::post('/revoke-all', [\App\Http\Controllers\DigitalSignatureController::class, 'revokeAll'])->name('revoke-all');
        Route::get('/antrian', [\App\Http\Controllers\DigitalSignatureController::class, 'queue'])->name('antrian');
        Route::post('/antrian/{doc}/sign', [\App\Http\Controllers\DigitalSignatureController::class, 'signPending'])->name('sign-pending');
    });
});

// Verifikasi token tanda tangan digital (publik)
Route::get('/verify/signature/{token}', [\App\Http\Controllers\DigitalSignatureController::class, 'verifyPublic'])
    ->name('tanda-tangan.verify');

// Halaman verifikasi dokumen PDF publik (upload & scan QR)
Route::get('/verifikasi-dokumen', function () {
    return view('public.verify-document');
})->name('public.verify-document');



require __DIR__ . '/auth.php';
