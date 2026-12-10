<?php

use App\Http\Controllers\AdminController;
use App\Http\Controllers\AuthController;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\EvidenceController;
use App\Http\Controllers\ProductController;
use App\Http\Controllers\ProfileController;
use App\Http\Controllers\ReportController;
use App\Http\Controllers\RespondentController;
use Illuminate\Support\Facades\Route;

// Public Landing & Respondent Token Portal (UC13)
Route::get('/', fn () => auth()->check() ? redirect()->route('dashboard') : redirect()->route('login'));

Route::get('/login', [AuthController::class, 'showLogin'])->name('login');
Route::post('/login', [AuthController::class, 'login'])->middleware('throttle:10,1')->name('login.attempt');
Route::post('/logout', [AuthController::class, 'logout'])->middleware('auth')->name('logout');

Route::get('/respond', [RespondentController::class, 'entry'])->name('respondent.entry');
Route::post('/respond/go', [RespondentController::class, 'redirectToken'])->name('respondent.go');
Route::get('/respond/{token}', [RespondentController::class, 'show'])->name('respondent.show');
Route::post('/respond/{token}', [RespondentController::class, 'submit'])->middleware('throttle:20,1')->name('respondent.submit');

// Authenticated Internal Users (Admin, Developer, Evaluator)
Route::middleware(['auth'])->group(function () {
    Route::get('/dashboard', [DashboardController::class, 'index'])->name('dashboard');

    // Profile & Password Management
    Route::get('/profile', [ProfileController::class, 'show'])->name('profile.show');
    Route::post('/profile', [ProfileController::class, 'update'])->name('profile.update');
    Route::post('/profile/password', [ProfileController::class, 'updatePassword'])->name('profile.password');

    // Private Evidence & Prototype Authorized Download
    Route::get('/evidence/{type}/{id}', [EvidenceController::class, 'download'])->name('evidence.download');

    // Products & Lifecycle (UC03–UC11)
    Route::get('/products', [ProductController::class, 'index'])->name('products.index');
    Route::post('/products', [ProductController::class, 'store'])->name('products.store');
    Route::get('/products/{product}', [ProductController::class, 'show'])->name('products.show');
    Route::post('/products/{product}/update', [ProductController::class, 'updateProduct'])->name('products.update');
    Route::post('/products/{product}/archive', [ProductController::class, 'toggleArchive'])->name('products.archive');

    // Market Analysis & Experience Design
    Route::post('/versions/{version}/market-analysis', [ProductController::class, 'storeMarketAnalysis'])->name('versions.market-analysis.store');
    Route::delete('/market-analysis/{analysis}', [ProductController::class, 'destroyMarketAnalysis'])->name('market-analysis.destroy');
    Route::post('/versions/{version}/design', [ProductController::class, 'updateDesign'])->name('versions.design.update');
    Route::post('/versions/{version}/journey', [ProductController::class, 'storeJourneyStep'])->name('versions.journey.store');
    Route::delete('/versions/{version}/journey/{index}', [ProductController::class, 'destroyJourneyStep'])->name('versions.journey.destroy');

    // Package & Itinerary
    Route::post('/packages/{package}/update', [ProductController::class, 'updatePackage'])->name('packages.update');
    Route::post('/packages/{package}/itinerary', [ProductController::class, 'storeItinerary'])->name('packages.itinerary.store');
    Route::delete('/itinerary/{item}', [ProductController::class, 'destroyItinerary'])->name('itinerary.destroy');

    // Finance & Campaigns
    Route::post('/packages/{package}/costs', [ProductController::class, 'storeCostItem'])->name('packages.costs.store');
    Route::delete('/costs/{cost}', [ProductController::class, 'destroyCostItem'])->name('costs.destroy');
    Route::post('/packages/{package}/pricing', [ProductController::class, 'storePricingScenario'])->name('packages.pricing.store');
    Route::delete('/pricing/{scenario}', [ProductController::class, 'destroyPricingScenario'])->name('pricing.destroy');
    Route::post('/packages/{package}/campaigns', [ProductController::class, 'storeCampaign'])->name('packages.campaigns.store');
    Route::delete('/campaigns/{campaign}', [ProductController::class, 'destroyCampaign'])->name('campaigns.destroy');

    // Operations, Blueprint, SOP & Risk
    Route::post('/packages/{package}/blueprint', [ProductController::class, 'storeServiceStep'])->name('packages.blueprint.store');
    Route::delete('/blueprint/{step}', [ProductController::class, 'destroyServiceStep'])->name('blueprint.destroy');
    Route::post('/packages/{package}/sops', [ProductController::class, 'storeSopItem'])->name('packages.sops.store');
    Route::post('/sops/{sop}/complete', [ProductController::class, 'completeSop'])->name('sops.complete');
    Route::post('/sops/{sop}/verify', [ProductController::class, 'verifySop'])->name('sops.verify');
    Route::delete('/sops/{sop}', [ProductController::class, 'destroySopItem'])->name('sops.destroy');
    Route::post('/packages/{package}/risks', [ProductController::class, 'storeRisk'])->name('packages.risks.store');
    Route::delete('/risks/{risk}', [ProductController::class, 'destroyRisk'])->name('risks.destroy');

    // Testing, Benchmark & Improvements
    Route::post('/packages/{package}/market-tests', [ProductController::class, 'createMarketTest'])->name('packages.market-tests.store');
    Route::post('/market-tests/{marketTest}/toggle', [ProductController::class, 'closeMarketTest'])->name('market-tests.toggle');
    Route::get('/market-tests/{marketTest}/tokens/csv', [ProductController::class, 'exportTokensCsv'])->name('market-tests.tokens.csv');
    Route::post('/market-tests/{marketTest}/tokens', [ProductController::class, 'generateMoreTokens'])->name('market-tests.tokens.store');
    Route::post('/tokens/{token}/revoke', [ProductController::class, 'revokeToken'])->name('tokens.revoke');
    Route::post('/versions/{version}/benchmarks', [ProductController::class, 'storeBenchmark'])->name('versions.benchmarks.store');
    Route::delete('/benchmarks/{benchmark}', [ProductController::class, 'destroyBenchmark'])->name('benchmarks.destroy');
    Route::post('/versions/{version}/improvements', [ProductController::class, 'storeImprovementAction'])->name('versions.improvements.store');
    Route::post('/improvements/{action}/status', [ProductController::class, 'updateImprovementAction'])->name('improvements.update');
    Route::delete('/improvements/{action}', [ProductController::class, 'destroyImprovementAction'])->name('improvements.destroy');

    // Review & Versioning (UC11)
    Route::post('/versions/{version}/submit', [ProductController::class, 'submitForReview'])->name('versions.submit');
    Route::post('/versions/{version}/review', [ProductController::class, 'submitReview'])->name('versions.review');
    Route::post('/versions/{version}/revision', [ProductController::class, 'createRevision'])->name('versions.revision');

    // Reports & Exports (UC12)
    Route::get('/versions/{version}/report', [ReportController::class, 'show'])->name('reports.show');
    Route::get('/versions/{version}/report/pdf', [ReportController::class, 'pdf'])->name('reports.pdf');
    Route::get('/versions/{version}/report/xlsx', [ReportController::class, 'xlsx'])->name('reports.xlsx');

    // Administrator Only (UC02)
    Route::middleware(['role:admin'])->prefix('admin')->name('admin.')->group(function () {
        Route::get('/users', [AdminController::class, 'users'])->name('users');
        Route::post('/users', [AdminController::class, 'storeUser'])->name('users.store');
        Route::post('/users/{user}/reset-password', [AdminController::class, 'resetPassword'])->name('users.reset-password');
        Route::post('/users/{user}/toggle', [AdminController::class, 'toggleUser'])->name('users.toggle');
        Route::post('/members', [AdminController::class, 'assignMember'])->name('members.assign');
        Route::delete('/members/{member}', [AdminController::class, 'removeMember'])->name('members.remove');

        Route::get('/masters', [AdminController::class, 'masters'])->name('masters');
        Route::post('/destinations', [AdminController::class, 'storeDestination'])->name('destinations.store');
        Route::delete('/destinations/{destination}', [AdminController::class, 'destroyDestination'])->name('destinations.destroy');
        Route::post('/segments', [AdminController::class, 'storeSegment'])->name('segments.store');
        Route::delete('/segments/{segment}', [AdminController::class, 'destroySegment'])->name('segments.destroy');
        Route::post('/stakeholders', [AdminController::class, 'storeStakeholder'])->name('stakeholders.store');
        Route::delete('/stakeholders/{stakeholder}', [AdminController::class, 'destroyStakeholder'])->name('stakeholders.destroy');

        Route::get('/parameters', [AdminController::class, 'parameters'])->name('parameters');
        Route::post('/parameters/{parameter}', [AdminController::class, 'updateParameter'])->name('parameters.update');
    });
});
