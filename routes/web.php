<?php

use App\Http\Controllers\LoginController;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;

Route::middleware('guest')->group(function () {
    Route::get('login', [LoginController::class, 'create'])->name('login');
    Route::post('login', [LoginController::class, 'store']);
});

Route::middleware(['auth', 'active'])->group(function () {
    Route::post('logout', [LoginController::class, 'destroy'])->name('logout');

    // Sends each role to its own start page.
    Route::get('/', function (Request $request) {
        $route = $request->user()->role->homeRoute();

        return Route::has($route) ? redirect()->route($route) : view('home');
    })->name('home');
});
