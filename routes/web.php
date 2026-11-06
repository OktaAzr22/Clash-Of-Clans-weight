<?php

use Illuminate\Support\Facades\Route;

use App\Http\Controllers\BaseGroupController;
use App\Http\Controllers\BuildingController;

use App\Http\Controllers\ClasherController;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\ThBuildingController;
use App\Http\Controllers\TownHallTemplateController;


Route::get('/', [DashboardController::class, 'index'])
    ->name('dashboard');

Route::prefix('clashers')
    ->name('clashers.')
    ->controller(ClasherController::class)
    ->group(function () {

        Route::get('/', 'index')
            ->name('index');

        Route::post('/', 'store')
            ->name('store');

        Route::get('/overview', 'overview')
            ->name('overview');

        Route::get('/{clasher}/war-profile', 'warProfile')
            ->name('war-profile');

        Route::post('/{clasher}/war-profile', 'saveWarProfile')
            ->name('war-profile.save');

        Route::post('/sync-labels', 'syncLabels')
            ->name('sync-labels');

        Route::post('/sync-townhall-all', 'syncAllTownHall')
            ->name('sync-townhall-all');

        Route::get('/search-clan', 'searchClan')
            ->name('search-clan');

        Route::post('/search-clan', 'fetchClan')
            ->name('fetch-clan');

        Route::post('/check-members', 'checkMembers')
            ->name('check-members');
        Route::post('/store-members', 'storeClanMembers')
            ->name('store-members');

        Route::get('/active-accounts', 'activeAccounts')
            ->name('active-accounts');

        Route::get('/{clasher}/detail-modal', 'detailModal')
            ->name('detail-modal');

        Route::get('/th-analysis/export-pdf', 'exportThAnalysisPdf')
            ->name('th-analysis.export-pdf');

    });






Route::prefix('base-groups')
    ->name('base-groups.')
    ->controller(BaseGroupController::class)
    ->group(function () {

        Route::get('/', 'index')
            ->name('index');

        Route::get('/war-ready', 'warReady')
            ->name('war-ready');

        Route::post('/war-ready/{clasher}', 'updateWarReady')
            ->name('war-ready.update');
    });

Route::prefix('buildings')
    ->name('buildings.')
    ->controller(BuildingController::class)
    ->group(function () {

        Route::post('/', 'store')
            ->name('store');
    });

Route::resource('th-buildings', ThBuildingController::class)
    ->only([
        'index',
        'create',
        'store',
        'edit',
        'update',
        'destroy',
    ]);

Route::prefix('town-hall-templates')
    ->name('town-hall-templates.')
    ->controller(TownHallTemplateController::class)
    ->group(function () {

        Route::get('/', 'index')
            ->name('index');

        Route::get('/create', 'create')
            ->name('create');

        Route::post('/', 'store')
            ->name('store');

        Route::get('/{template}/builder', 'builder')
            ->name('builder');

        Route::put('/{template}', 'update')
            ->name('update');

        Route::delete('/{template}', 'destroy')
            ->name('destroy');
    });

Route::get(
    '/upgrades/export/pdf',
    [ClasherController::class, 'exportPdf']
)->name('upgrades.export.pdf');




Route::post('/clashers/sync-labels', [ClasherController::class, 'syncLabels'])
    ->name('clashers.sync-labels');

// 
use App\Http\Controllers\ClasherConfigurationController;

Route::get(
    '/configuration',
    [ClasherConfigurationController::class, 'index']
)->name('configuration');

Route::patch(
    '/configuration/{clasher}/toggle-active',
    [ClasherConfigurationController::class, 'toggleActive']
)->name('configuration.toggle-active');