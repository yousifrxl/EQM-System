<?php

use App\Http\Controllers\AuditLogController;
use App\Http\Controllers\DepartmentController;
use App\Http\Controllers\EquipmentController;
use App\Http\Controllers\LoginController;
use App\Http\Controllers\PasswordController;
use App\Http\Controllers\UserController;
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

    Route::get('password', [PasswordController::class, 'edit'])->name('password.edit');
    Route::put('password', [PasswordController::class, 'update'])->name('password.update');

    // System Administrator
    Route::middleware('role:SystemAdministrator')->group(function () {
        Route::resource('users', UserController::class)->except(['show', 'destroy']);
        Route::patch('users/{user}/toggle', [UserController::class, 'toggle'])->name('users.toggle');
        Route::put('users/{user}/password', [UserController::class, 'resetPassword'])->name('users.password');
        Route::resource('departments', DepartmentController::class)->except(['show', 'create']);
        Route::get('audit-log', [AuditLogController::class, 'index'])->name('audit.index');
    });

    // Equipment register. The "create" route must come before "{equipment}".
    Route::middleware('role:MaintenanceOfficer')->group(function () {
        Route::resource('equipment', EquipmentController::class)->only(['create', 'store', 'edit', 'update']);
        Route::patch('equipment/{equipment}/retire', [EquipmentController::class, 'retire'])->name('equipment.retire');
    });
    Route::get('equipment', [EquipmentController::class, 'index'])->name('equipment.index')
        ->middleware('role:MaintenanceOfficer,HospitalManagement');
    Route::middleware('role:MaintenanceOfficer,HospitalManagement,Technician')->group(function () {
        Route::get('equipment/{equipment}', [EquipmentController::class, 'show'])->name('equipment.show');
        Route::get('equipment/{equipment}/photo', [EquipmentController::class, 'photo'])->name('equipment.photo');
    });
});
