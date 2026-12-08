<?php

use App\Http\Controllers\AuditLogController;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\DepartmentController;
use App\Http\Controllers\EquipmentController;
use App\Http\Controllers\LoginController;
use App\Http\Controllers\MaintenanceRequestController;
use App\Http\Controllers\NotificationController;
use App\Http\Controllers\PasswordController;
use App\Http\Controllers\ReportController;
use App\Http\Controllers\ReviewController;
use App\Http\Controllers\ScheduleController;
use App\Http\Controllers\SparePartController;
use App\Http\Controllers\TaskController;
use App\Http\Controllers\UserController;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;

Route::middleware('guest')->group(function () {
    Route::get('login', [LoginController::class, 'create'])->name('login');
    Route::post('login', [LoginController::class, 'store']);
});

Route::middleware(['auth', 'active', 'daily'])->group(function () {
    Route::post('logout', [LoginController::class, 'destroy'])->name('logout');

    // Sends each role to its own start page.
    Route::get('/', fn (Request $request) => redirect()->route($request->user()->role->homeRoute()))->name('home');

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

    // Fault reports. The "create" route must come before "{request}".
    Route::middleware('role:DepartmentStaff')->group(function () {
        Route::get('requests/create', [MaintenanceRequestController::class, 'create'])->name('requests.create');
        Route::post('requests', [MaintenanceRequestController::class, 'store'])->name('requests.store');
    });
    Route::get('requests', [MaintenanceRequestController::class, 'index'])->name('requests.index')
        ->middleware('role:DepartmentStaff,MaintenanceOfficer');
    Route::get('requests/{request}', [MaintenanceRequestController::class, 'show'])->name('requests.show')
        ->middleware('role:DepartmentStaff,MaintenanceOfficer,HospitalManagement');
    Route::post('requests/{request}/answer', [MaintenanceRequestController::class, 'respond'])->name('requests.respond')
        ->middleware('role:DepartmentStaff');
    Route::patch('requests/{request}/close', [MaintenanceRequestController::class, 'close'])->name('requests.close')
        ->middleware('role:DepartmentStaff,MaintenanceOfficer');
    // Record-level check in MaintenanceRequestPolicy::view.
    Route::get('photos/{attachment}', [MaintenanceRequestController::class, 'photo'])->name('requests.photo');

    // Review and assignment
    Route::middleware('role:MaintenanceOfficer')->prefix('requests/{request}/review')->name('review.')->group(function () {
        Route::get('/', [ReviewController::class, 'edit'])->name('edit');
        Route::post('/', [ReviewController::class, 'start'])->name('start');
        Route::post('assign', [ReviewController::class, 'assign'])->name('assign');
        Route::post('request-info', [ReviewController::class, 'requestInfo'])->name('info');
        Route::post('reject', [ReviewController::class, 'reject'])->name('reject');
    });

    // Repair tasks. MaintenanceTaskPolicy limits each technician to their own.
    Route::middleware('role:Technician')->group(function () {
        Route::get('tasks', [TaskController::class, 'index'])->name('tasks.index');
        Route::get('tasks/{task}', [TaskController::class, 'show'])->name('tasks.show');
        Route::post('tasks/{task}/start', [TaskController::class, 'start'])->name('tasks.start');
        Route::put('tasks/{task}', [TaskController::class, 'update'])->name('tasks.update');
        Route::put('tasks/{task}/complete', [TaskController::class, 'complete'])->name('tasks.complete');
        Route::put('tasks/{task}/parts', [TaskController::class, 'addPart'])->name('tasks.parts.add');
        Route::put('tasks/{task}/parts/{part}/remove', [TaskController::class, 'removePart'])->name('tasks.parts.remove');
        Route::post('schedules/{schedule}/complete', [ScheduleController::class, 'complete'])->name('schedules.complete');
    });

    // Spare parts and preventive schedules
    Route::middleware('role:MaintenanceOfficer')->group(function () {
        Route::resource('parts', SparePartController::class)->except(['show', 'destroy']);
        Route::patch('parts/{part}/stock', [SparePartController::class, 'adjust'])->name('parts.adjust');
        Route::resource('schedules', ScheduleController::class)->only(['create', 'store', 'edit', 'update']);
        Route::patch('schedules/{schedule}/end', [ScheduleController::class, 'end'])->name('schedules.end');
    });
    Route::resource('schedules', ScheduleController::class)->only(['index', 'show'])
        ->middleware('role:MaintenanceOfficer,Technician');

    // Dashboard and reports
    Route::middleware('role:MaintenanceOfficer,HospitalManagement')->group(function () {
        Route::get('dashboard', DashboardController::class)->name('dashboard');
        Route::get('reports', [ReportController::class, 'index'])->name('reports.index');
        Route::get('reports/print', [ReportController::class, 'print'])->name('reports.print');
        Route::get('reports/csv', [ReportController::class, 'csv'])->name('reports.csv');
    });

    // Every role has notifications. Users only ever reach their own.
    Route::get('notifications', [NotificationController::class, 'index'])->name('notifications.index');
    Route::post('notifications/read', [NotificationController::class, 'readAll'])->name('notifications.read-all');
    Route::post('notifications/{notification}/open', [NotificationController::class, 'open'])->name('notifications.open');
});
