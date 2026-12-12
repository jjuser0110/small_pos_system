<?php

use Illuminate\Support\Facades\Route;

/*
|--------------------------------------------------------------------------
| Web Routes
|--------------------------------------------------------------------------
|
| Here is where you can register web routes for your application. These
| routes are loaded by the RouteServiceProvider and all of them will
| be assigned to the "web" middleware group. Make something great!
|
*/

Route::get('/', function () {
    return redirect()->route('login');
});

// login and logout only: accounts are created by managers, and public sign-up /
// password-reset pages are not used (they also trusted the Host header for links)
Auth::routes(['register' => false, 'reset' => false, 'confirm' => false, 'verify' => false]);

Route::get('/home', [App\Http\Controllers\HomeController::class, 'index'])->name('home');
Route::post('/change_password', [App\Http\Controllers\HomeController::class, 'change_password'])->name('change_password');
Route::get('/counter', [App\Http\Controllers\HomeController::class, 'counter'])->name('counter');
Route::get('/checkout', [App\Http\Controllers\HomeController::class, 'checkout'])->name('checkout');
Route::get('/shift_closing', [App\Http\Controllers\HomeController::class, 'shift_closing'])->name('shift_closing');
// after the server closed an ended shift: show its report once (the shift id is kept in the session, never in the URL)
Route::get('/shift-report/last', [App\Http\Controllers\ShiftClosingController::class, 'lastSlip'])->name('shift_closing.last_slip');
Route::get('/receipt/{order_id}', [App\Http\Controllers\HomeController::class, 'receipt'])->name('receipt');

// Cart / counter actions: any logged-in user (the counter is used by every role)
Route::middleware('auth')->group(function () {
    Route::get('/cart/load', [App\Http\Controllers\CartController::class, 'load']);
    Route::get('empty_cart', [App\Http\Controllers\CartController::class, 'empty_cart'])->name('empty_cart');
    Route::post('/cart/add', [App\Http\Controllers\CartController::class, 'add']);
    Route::post('/cart/update', [App\Http\Controllers\CartController::class, 'update']);
    Route::post('/cart/remove', [App\Http\Controllers\CartController::class, 'remove']);
    Route::post('/cart/placeorder', [App\Http\Controllers\CartController::class, 'place']);
    Route::post('/cart/hold', [App\Http\Controllers\CartController::class, 'hold']);
    Route::get('/cart/held', [App\Http\Controllers\CartController::class, 'held']);
    Route::post('/cart/resume', [App\Http\Controllers\CartController::class, 'resume']);
    Route::post('/cart/held/delete', [App\Http\Controllers\CartController::class, 'deleteHeld']);
    Route::get('/notifications', [App\Http\Controllers\NotificationController::class, 'index'])->name('notifications');
});


