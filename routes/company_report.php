<?php

namespace App\Http\Controllers;
use Illuminate\Support\Facades\Route;

// superadmin only: each company's overall totals, and one company's items
Route::prefix('/company-report')->as('company_report.')->middleware(['auth', 'role:1'])->group(function() {
    Route::get('/index', 'CompanyReportController@index')->name('index');
    Route::get('/company/{company}', 'CompanyReportController@show')->name('show');
});
