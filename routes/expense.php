<?php

namespace App\Http\Controllers;
use Illuminate\Support\Facades\Route;

// staff submit; managers / admins view; only the superadmin approves (checked in the controller)
Route::prefix('/expense')->as('expense.')->middleware(['auth', 'role:1,2,3,5'])->group(function() {
    Route::get('/index', 'ExpenseController@index')->name('index');
    Route::post('/store', 'ExpenseController@store')->name('store');
    Route::post('/approve/{expense}', 'ExpenseController@approve')->name('approve');
    Route::post('/reject/{expense}', 'ExpenseController@reject')->name('reject');
});
