<?php

use App\Http\Controllers\Api\AdminDataController;
use App\Http\Controllers\Api\AnalysisAndScenarioController;
use App\Http\Controllers\Api\AuthController;
use App\Http\Controllers\Api\PublicMapApiController;
use App\Http\Controllers\Web\AdminWebController;
use App\Http\Controllers\Web\AuthWebController;
use App\Http\Controllers\Web\DashboardController;
use App\Http\Controllers\Web\DataController;
use App\Http\Controllers\Web\DistribusiController;
use App\Http\Controllers\Web\NeracaController;
use App\Http\Controllers\Web\PetaController;
use App\Http\Controllers\Web\SearchWebController;
use App\Http\Controllers\Web\TrenController;
use Illuminate\Support\Facades\Route;

// Full PHP Laravel MVC Web routes
Route::get('/', [DashboardController::class, 'index'])->name('sipanda.home');
Route::get('/dashboard', [DashboardController::class, 'index'])->name('dashboard');
Route::get('/peta', [PetaController::class, 'index'])->name('peta');
Route::get('/neraca', [NeracaController::class, 'index'])->name('neraca');
Route::get('/neraca/wilayah/{kode}', [NeracaController::class, 'detail'])->name('neraca.detail');
Route::get('/distribusi', [DistribusiController::class, 'index'])->name('distribusi');
Route::get('/tren', [TrenController::class, 'index'])->name('tren');
Route::get('/data', [DataController::class, 'index'])->name('data');

Route::get('/login', [AuthWebController::class, 'showLogin'])->name('login');
Route::post('/login', [AuthWebController::class, 'login'])->name('login.submit');
Route::post('/logout', [AuthWebController::class, 'logout'])->name('logout');
Route::get('/cari', [SearchWebController::class, 'index'])->name('search');

// Admin MVC routes (MySQL CRUD)
Route::prefix('admin')->middleware('sipanda.role:data')->group(function () {
    Route::get('/', [AdminWebController::class, 'index'])->name('admin.index');
    Route::post('/manual-input', [AdminWebController::class, 'saveManualInput'])->name('admin.manual-input');
    Route::post('/periods/{tahun}/publish', [AdminWebController::class, 'publishPeriod'])->name('admin.periods.publish');
    Route::post('/periods/{tahun}/unpublish', [AdminWebController::class, 'unpublishPeriod'])->name('admin.periods.unpublish');
    Route::delete('/periods/{tahun}', [AdminWebController::class, 'deletePeriod'])->name('admin.periods.delete');

    Route::post('/imports', [AdminWebController::class, 'importCsv'])->name('admin.imports.store');

    Route::put('/facilities/{fasilitasId}', [AdminWebController::class, 'updateFacility'])->name('admin.facilities.update');
    Route::post('/facilities/import-geojson', [AdminWebController::class, 'importFacilitiesGeoJson'])->name('admin.facilities.import');
    Route::post('/roads/import-geojson', [AdminWebController::class, 'importRoadsGeoJson'])->name('admin.roads.import');

    Route::put('/parameters/{parameterId}', [AdminWebController::class, 'updateParameter'])->name('admin.parameters.update');
    Route::post('/sources', [AdminWebController::class, 'storeSource'])->name('admin.sources.store');
    Route::put('/sources/{sumberId}', [AdminWebController::class, 'updateSource'])->name('admin.sources.update');

    Route::post('/scoring-models', [AdminWebController::class, 'storeScoringModel'])
        ->middleware('sipanda.role:metode')
        ->name('admin.scoring-models.store');
});

// REST API endpoints (under web middleware for session auth + CSRF mitigation)
Route::prefix('api')->group(function () {
    // Public read & analytical endpoints
    Route::get('/config', [PublicMapApiController::class, 'config']);
    Route::get('/periods', [PublicMapApiController::class, 'periods']);
    Route::get('/dashboard', [PublicMapApiController::class, 'dashboard']);

    Route::get('/maps/boundaries', [PublicMapApiController::class, 'boundaries']);
    Route::get('/maps/roads', [PublicMapApiController::class, 'roads']);
    Route::get('/maps/facilities', [PublicMapApiController::class, 'facilities']);
    Route::get('/maps/ratio', [PublicMapApiController::class, 'ratioMap']);
    Route::get('/maps/production', [PublicMapApiController::class, 'productionMap']);
    Route::get('/maps/productivity', [PublicMapApiController::class, 'productivityMap']);
    Route::get('/maps/scoring', [PublicMapApiController::class, 'scoringMap']);

    Route::get('/regions/{kode}/detail', [AnalysisAndScenarioController::class, 'regionDetail']);
    Route::get('/regions/{kode}/trend', [AnalysisAndScenarioController::class, 'regionTrend']);
    Route::get('/trends/compare', [AnalysisAndScenarioController::class, 'compareTrends']);
    Route::get('/accessibility', [AnalysisAndScenarioController::class, 'accessibility']);
    Route::get('/datasets', [PublicMapApiController::class, 'datasets']);
    Route::get('/search', [PublicMapApiController::class, 'search']);

    // Exports (preserve ESTIMASI / ASUMSI / SIMULASI provenance)
    Route::get('/export/balance.csv', [AnalysisAndScenarioController::class, 'exportBalanceCsv']);

    // Authentication
    Route::post('/auth/login', [AuthController::class, 'login']);
    Route::post('/auth/logout', [AuthController::class, 'logout']);
    Route::get('/auth/me', [AuthController::class, 'me']);

    // Protected Admin Data endpoints
    Route::prefix('admin')->middleware('sipanda.role:data')->group(function () {
        Route::get('/overview', [AdminDataController::class, 'overview']);
        Route::get('/templates/{type}', [AdminDataController::class, 'downloadTemplate']);
        Route::post('/imports/preview', [AdminDataController::class, 'previewImport']);
        Route::post('/imports', [AdminDataController::class, 'commitImport']);
        Route::get('/periods/{tahun}/inputs', [AdminDataController::class, 'getPeriodInputs']);
        Route::post('/periods/manual-input', [AdminDataController::class, 'saveManualInput']);
        Route::post('/periods/{tahun}/publish', [AdminDataController::class, 'publishPeriod']);
        Route::post('/periods/{tahun}/unpublish', [AdminDataController::class, 'unpublishPeriod']);
        Route::delete('/periods/{tahun}', [AdminDataController::class, 'deletePeriod']);
        Route::put('/facilities/{fasilitasId}', [AdminDataController::class, 'updateFacility']);
        Route::post('/facilities/import-geojson', [AdminDataController::class, 'importFacilitiesGeoJson']);
        Route::post('/roads/import-geojson', [AdminDataController::class, 'importRoadsGeoJson']);
        Route::put('/parameters/{parameterId}', [AdminDataController::class, 'updateParameter']);
        Route::post('/sources', [AdminDataController::class, 'storeSource']);
        Route::put('/sources/{sumberId}', [AdminDataController::class, 'updateSource']);
    });

    // Protected Admin Metode endpoint (P4 scoring model versioning)
    Route::prefix('admin')->middleware('sipanda.role:metode')->group(function () {
        Route::post('/scoring-models', [AdminDataController::class, 'storeScoringModel']);
    });
});
