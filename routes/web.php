<?php

use App\Models\Order;
use Illuminate\Support\Facades\Route;
use Livewire\Volt\Volt;

Volt::route('/', 'pages.start');

Route::get('order-success/{order}', function (Order $order) {
    abort_unless($order->user_id === auth('web')->id(), 404);

    return view('orders.success', compact('order'));
})
    ->middleware('auth:web')
    ->name('order.success');

Route::view('dashboard', 'dashboard')
    ->middleware('auth:web')
    ->name('dashboard');

Route::view('profile', 'profile')
    ->middleware(['auth'])
    ->name('profile');

require __DIR__.'/auth.php';
require __DIR__.'/admin.php';
