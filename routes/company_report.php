<?php

namespace App\Http\Controllers;
use Illuminate\Support\Facades\Route;

// superadmin, and branch managers of a branch set to "Managers view Company Report: Yes" (own branch only;
// checked in the controller): each company's overall totals, and one company's items
Route::prefix('/company-report')->as('company_report.')->middleware(['auth', 'role:1,3'])->group(function() {
    Route::get('/index', 'CompanyReportController@index')->name('index');
    Route::get('/company/{company}', 'CompanyReportController@show')->name('show');
});
