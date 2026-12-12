<?php

namespace App\Http\Controllers;
use Illuminate\Support\Facades\Route;

Route::prefix('/company_staff')->as('company_staff.')->middleware(['auth', 'role:1,3'])->group(function() { // superadmin; branch managers only when their branch allows it (controller)
    Route::get('/index', 'CompanyStaffController@index')->name('index');
    Route::get('/create', 'CompanyStaffController@create')->name('create');
    Route::post('/store', 'CompanyStaffController@store')->name('store');
    Route::get('/show/{company_staff}', 'CompanyStaffController@show')->name('show');
    Route::get('/edit/{company_staff}', 'CompanyStaffController@edit')->name('edit');
    Route::post('/update/{company_staff}', 'CompanyStaffController@update')->name('update');
    Route::get('/destroy/{company_staff}', 'CompanyStaffController@destroy')->name('destroy');
    Route::post('/fill-pay/{company_staff}', 'CompanyStaffController@fillPay')->name('fillPay');
});
