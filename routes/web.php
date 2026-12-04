<?php

use App\Http\Controllers\CongregationSupportReportController;
use App\Http\Controllers\CongregationWeeklyReportController;
use App\Http\Controllers\DailyMealPreparationSheetController;
use App\Http\Controllers\MenuCostReportController;
use App\Http\Controllers\PublicDailyMealController;
use App\Http\Controllers\PublicDonationsController;
use App\Http\Controllers\WeeklyAnalysisReportController;
use App\Http\Controllers\WeeklyPlanPdfController;
use App\Http\Controllers\WeeklyReportController;
use Illuminate\Support\Facades\Route;

Route::redirect('/', '/admin');
Route::redirect('/login', '/admin/login')->name('login');

Route::middleware('throttle:60,1')->group(function (): void {
    Route::get('/mese/{dailyMeal:public_token}', PublicDailyMealController::class)
        ->name('public-daily-meals.show');

    Route::get('/donatii', PublicDonationsController::class)
        ->name('public-donations.show');
});

Route::middleware('auth')->get('/rapoarte/saptamani/{week}', WeeklyReportController::class)
    ->name('weekly-reports.show');

Route::middleware('auth')->get('/rapoarte/saptamani/{week}/congregatii/{congregation}', CongregationWeeklyReportController::class)
    ->name('congregation-weekly-reports.show');

Route::middleware('auth')->get('/rapoarte/sprijin-congregatii', [CongregationSupportReportController::class, 'show'])
    ->name('congregation-support-reports.show');

Route::middleware('auth')->get('/rapoarte/sprijin-congregatii/pdf', [CongregationSupportReportController::class, 'pdf'])
    ->name('congregation-support-reports.pdf');

Route::middleware('auth')->get('/rapoarte/saptamani/{week}/plan-pdf', WeeklyPlanPdfController::class)
    ->name('weekly-plan-pdfs.show');

Route::middleware('auth')->get('/rapoarte/zile/{dailyMeal}/pregatire', DailyMealPreparationSheetController::class)
    ->name('daily-meal-preparation-sheets.show');

Route::middleware('auth')->get('/rapoarte/retete-si-costuri', MenuCostReportController::class)
    ->name('menu-cost-reports.show');

Route::middleware('auth')->get('/rapoarte/analiza-saptamanii/{week}/pdf', WeeklyAnalysisReportController::class)
    ->name('weekly-analysis-reports.pdf');
