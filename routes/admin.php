<?php

use Illuminate\Support\Facades\Route;
use Livewire\Volt\Volt;

Route::get('/admin/login', [App\Http\Controllers\Administrator\LoginController::class, 'index'])->name('admin.login.index');
Route::post('/admin/login', [App\Http\Controllers\Administrator\LoginController::class, 'store'])->name('admin.login.store');
Route::delete('/admin/logout', [App\Http\Controllers\Administrator\LoginController::class, 'destroy'])->name('admin.logout');

Route::middleware('admin')->prefix('admin')->name('admin.')->group(function () {
    Volt::route('dashboard', 'pages.admin.dashboard.index')->name('dashboard.index');
    Volt::route('orders', 'pages.admin.orders.index')->name('orders.index');
    Volt::route('customers', 'pages.admin.customers.index')->name('customers.index');
    Volt::route('products', 'pages.admin.products.index')->name('products.index');
    Volt::route('products/create', 'pages.admin.products.create')->name('products.create');
    Volt::route('products/{product}/edit', 'pages.admin.products.edit')->name('products.edit');

    Volt::route('products-categories', 'pages.admin.products-categories.index')->name('products-categories.index');
    Volt::route('products-categories/create', 'pages.admin.products-categories.create')->name('products-categories.create');
    Volt::route('products-categories/{category}/edit', 'pages.admin.products-categories.edit')->name('products-categories.edit');
});
