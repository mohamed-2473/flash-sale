<?php

use Illuminate\Support\Facades\Route;
use App\Http\Controllers\HomeController;
use App\Http\Controllers\HoldWebController;
use App\Http\Controllers\CheckoutWebController;

Route::get('/', [HomeController::class, 'index'])->name('home');
Route::get('/holds/create', [HoldWebController::class, 'create'])->name('holds.create');
Route::post('/holds', [HoldWebController::class, 'store'])->name('holds.store');
Route::get('/checkout', [CheckoutWebController::class, 'index'])->name('checkout.index');
Route::post('/checkout', [CheckoutWebController::class, 'store'])->name('checkout.store');
