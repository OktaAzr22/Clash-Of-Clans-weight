<?php

use App\Http\Controllers\AccountTierController;
use App\Http\Controllers\CocAccountController;
use App\Http\Controllers\CocClanController;
use App\Http\Controllers\CocClassificationController;
use App\Http\Controllers\CocGroupingController;
use App\Http\Controllers\CocSyncController;
use App\Http\Controllers\CocWarRotationController;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\DefenseGapController;
use App\Http\Controllers\ManualBuildingController;
use App\Http\Controllers\MaxProgressController;
use App\Http\Controllers\MineralComparisonController;
use App\Http\Controllers\MineralEstimationController;
use App\Http\Controllers\SystemManageController;
use App\Http\Controllers\ThMaxStandardController;
use App\Http\Controllers\UpgradePriorityController;
use Illuminate\Support\Facades\Route;

Route::redirect('/', '/dashboard');
Route::get('/dashboard', [DashboardController::class, 'index'])->name('dashboard');

// 2. Rotasi War Clan
Route::prefix('clans/war-rotation')->name('clans.rotation.')->group(function () {
    Route::get('/', [CocWarRotationController::class, 'index'])->name('index');
    Route::post('/roles', [CocWarRotationController::class, 'updateRoles'])->name('roles');
    Route::post('/generate', [CocWarRotationController::class, 'generateRounds'])->name('generate');
    Route::post('/sync-api', [CocWarRotationController::class, 'syncActiveWars'])->name('sync');
    Route::post('/{rotation}/verify', [CocWarRotationController::class, 'toggleVerify'])->name('verify');
    Route::delete('/cycles/{cycle}', [CocWarRotationController::class, 'destroyCycle'])->name('destroy-cycle');
});

// 3. Manajemen Clan & Impor Anggota via API
Route::prefix('clans')->name('clans.')->group(function () {
    Route::get('/', [CocClanController::class, 'index'])->name('index');
    Route::post('/', [CocClanController::class, 'store'])->name('store');
    Route::post('/import-member', [CocClanController::class, 'importMember'])->name('import-member');
    Route::post('/import-bulk', [CocClanController::class, 'importBulkMembers'])->name('import-bulk');

    Route::get('/{clan}', [CocClanController::class, 'show'])->name('show');
    Route::put('/{clan}', [CocClanController::class, 'update'])->name('update');
    Route::post('/{clan}/sync', [CocClanController::class, 'sync'])->name('sync');
    Route::delete('/{clan}', [CocClanController::class, 'destroy'])->name('destroy');
});

// 4. Daftar, Status Max, & Profil Detail Akun
Route::prefix('accounts')->name('accounts.')->group(function () {
    Route::get('/defense-gap', [DefenseGapController::class, 'index'])->name('defense-gap');

    Route::get('/', [CocAccountController::class, 'index'])->name('index');
    Route::get('/create', [CocAccountController::class, 'create'])->name('create');
    Route::post('/', [CocAccountController::class, 'store'])->name('store');
    Route::post('/quick-store', [CocAccountController::class, 'quickStore'])->name('quick-store');
    Route::post('/fetch-player-api', [CocAccountController::class, 'fetchPlayerFromApi'])->name('fetch-player-api');
    Route::post('/bulk-war-roster', [CocAccountController::class, 'bulkWarRoster'])->name('bulk-war-roster');
    Route::post('/{account}/toggle-war-roster', [CocAccountController::class, 'toggleWarRoster'])->name('toggle-war-roster');
    Route::post('/{account}/update-mineral', [CocAccountController::class, 'updateWarMineral'])->name('update-mineral');

    Route::get('/{account}', [CocAccountController::class, 'show'])->name('show');
    Route::put('/{account}', [CocAccountController::class, 'update'])->name('update');
    Route::post('/{account}/sync-api', [CocAccountController::class, 'syncProfileWithApi'])->name('sync-api');
    Route::delete('/{account}', [CocAccountController::class, 'destroy'])->name('destroy');
});

// 5. Sinkronisasi JSON Base
Route::get('/sync-json', fn () => redirect()->route('accounts.index'));
Route::post('/sync-json', [CocSyncController::class, 'process'])->name('sync.process');
Route::get('/sync-json/status/{jobId}', [CocSyncController::class, 'status'])->name('sync.status');
Route::post('/sync-json/quick-api', [CocSyncController::class, 'quickRegisterFromApi'])->name('sync.quick-api');

// 6. Klasifikasi Bangunan Khusus (DB MySQL)
Route::prefix('classifications')->name('classifications.')->group(function () {
    Route::get('/', [CocClassificationController::class, 'index'])->name('index');
    Route::post('/sub-categories', [CocClassificationController::class, 'storeSubCategory'])->name('sub-categories.store');
    Route::post('/assign', [CocClassificationController::class, 'assignDefinitions'])->name('assign');
});

// 7. Pengelompokan Akun (TH Sama & TH Sama + Pertahanan Identik)
Route::get('/grouping', [CocGroupingController::class, 'index'])->name('grouping.index');

// 8. Pengaturan Sistem
Route::prefix('system')->name('system.')->group(function () {
    Route::get('/manage', [SystemManageController::class, 'index'])->name('manage');
    Route::post('/reset-data', [SystemManageController::class, 'resetAllData'])->name('reset-data');
});

// 9. Perbandingan & Estimasi Mineral
Route::get('/mineral-comparison', [MineralComparisonController::class, 'index'])
    ->name('mineral-comparison.index');

Route::get('/mineral-comparison/compare-two', [MineralComparisonController::class, 'compareTwo'])
    ->name('mineral-comparison.compare-two');

Route::get('/mineral-comparison/{accountId}/defenses', [MineralComparisonController::class, 'accountDefenses'])
    ->name('mineral-comparison.account-defenses');

Route::get('/mineral-estimation', [MineralEstimationController::class, 'index'])
    ->name('mineral-estimation.index');

Route::get('/mineral-estimation/compare', [MineralEstimationController::class, 'compareWithReference'])
    ->name('mineral-estimation.compare');

Route::prefix('th-standards')->name('th-standards.')->group(function () {
    Route::get('/', [ThMaxStandardController::class, 'index'])->name('index');
    Route::post('/save', [ThMaxStandardController::class, 'save'])->name('save');
    Route::post('/copy-from-account', [ThMaxStandardController::class, 'copyFromAccount'])->name('copy');
    Route::post('/generate-all', [ThMaxStandardController::class, 'generateAll'])->name('generate-all');
});



// 12. Catatan Prioritas Upgrade & Export PDF (Terpisah Khusus)
Route::prefix('upgrade-priorities')->name('upgrade-priorities.')->group(function () {
    Route::get('/', [UpgradePriorityController::class, 'index'])->name('index');
    Route::post('/account/{account}', [UpgradePriorityController::class, 'syncAccount'])->name('sync-account');
    Route::patch('/{priority}', [UpgradePriorityController::class, 'update'])->name('update');
    Route::delete('/{priority}', [UpgradePriorityController::class, 'destroy'])->name('destroy');
    Route::delete('/destroy-all', [UpgradePriorityController::class, 'destroyAll'])->name('destroy-all');
    Route::get('/pdf', [UpgradePriorityController::class, 'exportPdf'])->name('pdf');
});


Route::prefix('manual-buildings')->name('manual-buildings.')->group(function () {
    Route::get('/', [ManualBuildingController::class, 'index'])->name('index');
    Route::post('/{account}/items', [ManualBuildingController::class, 'storeItem'])->name('items.store');
    Route::put('/{account}/items/{item}', [ManualBuildingController::class, 'updateItem'])->name('items.update');
    Route::delete('/{account}/items/{item}', [ManualBuildingController::class, 'destroyItem'])->name('items.destroy');
});

Route::prefix('account-tiers')->name('account-tiers.')->group(function () {
    Route::get('/', [AccountTierController::class, 'index'])->name('index');
    Route::post('/requirements', [AccountTierController::class, 'storeRequirement'])->name('requirements.store');
    Route::put('/requirements/{requirement}', [AccountTierController::class, 'updateRequirement'])->name('requirements.update');
    Route::delete('/requirements/{requirement}', [AccountTierController::class, 'destroyRequirement'])->name('requirements.destroy');
    Route::post('/requirements/copy-max', [AccountTierController::class, 'copyFromMaxStandard'])->name('requirements.copy-max');
    Route::post('/accounts/{account}/toggle-pursuing', [AccountTierController::class, 'togglePursuing'])->name('toggle-pursuing');
    Route::post('/accounts/{account}/push-priorities', [AccountTierController::class, 'pushPriorities'])->name('push-priorities');
    Route::post('/push-all-pursuing', [AccountTierController::class, 'pushAllPursuingPriorities'])->name('push-all-pursuing');
    Route::post('/recalculate', [AccountTierController::class, 'recalculateAll'])->name('recalculate');
});

use App\Http\Controllers\TempClanWarController;

Route::prefix('cek-war-klan')->name('temp-clan-war.')->group(function () {
    Route::get('/', [TempClanWarController::class, 'index'])->name('index');
    Route::get('/search', [TempClanWarController::class, 'searchClans'])->name('search');
    Route::get('/war', [TempClanWarController::class, 'inspectWar'])->name('war');
});