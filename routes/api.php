<?php

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;
use App\Http\Controllers\Api\AuthController;
use App\Http\Controllers\Api\UserController;
use App\Http\Controllers\Api\OrderController;
use App\Http\Controllers\Api\LedgerRequestController;
use App\Http\Controllers\Api\DailyTaskController;
use App\Http\Controllers\Api\AttendanceController;
use App\Http\Controllers\Api\SalesReportController;
use App\Http\Controllers\Api\ModuleAccessController;

/*
|--------------------------------------------------------------------------
| API Routes
|--------------------------------------------------------------------------
|
| Here is where you can register API routes for your application. These
| routes are loaded by the RouteServiceProvider and all of them will
| be assigned to the "api" middleware group. Make something great!
|
*/

// Public routes
Route::post('/auth/login', [AuthController::class, 'login']);

// Protected routes
Route::middleware('auth:sanctum')->group(function () {
    
    // Authentication routes
    Route::prefix('auth')->group(function () {
        Route::post('/logout', [AuthController::class, 'logout']);
        Route::post('/refresh', [AuthController::class, 'refresh']);
        Route::get('/me', [AuthController::class, 'me']);
        Route::post('/changePassword', [AuthController::class, 'changePassword']);
    });

    // User Management routes
    Route::prefix('users')->group(function () {
        Route::get('/', [UserController::class, 'index']);
        Route::post('/', [UserController::class, 'store']);
        Route::get('/roles', [UserController::class, 'roles']);
        Route::get('/{user}', [UserController::class, 'show']);
        Route::put('/{user}', [UserController::class, 'update']);
        Route::delete('/{user}', [UserController::class, 'destroy']);
        Route::put('/{user}/role', [UserController::class, 'updateRole']);
        Route::put('/{user}/modules', [UserController::class, 'updateModuleAccess']);
        Route::get('/{user}/modules', [UserController::class, 'moduleAccess']);
    });

    // Order Management routes
    Route::prefix('orders')->group(function () {
        Route::get('/', [OrderController::class, 'index']);
        Route::post('/', [OrderController::class, 'store']);
        Route::get('/statuses', [OrderController::class, 'getStatuses']);
        Route::get('/status/{status}', [OrderController::class, 'getByStatus']);
        Route::get('/client/{clientId}', [OrderController::class, 'getByClient']);
        Route::get('/search', [OrderController::class, 'search']);
        Route::get('/{order}', [OrderController::class, 'show']);
        Route::put('/{order}', [OrderController::class, 'update']);
        Route::delete('/{order}', [OrderController::class, 'destroy']);
        Route::put('/{order}/status', [OrderController::class, 'updateStatus']);
    });

    // Ledger Request Management routes
    Route::prefix('ledger-requests')->group(function () {
        Route::get('/', [LedgerRequestController::class, 'index']);
        Route::post('/', [LedgerRequestController::class, 'store']);
        Route::get('/status/{status}', [LedgerRequestController::class, 'getByStatus']);
        Route::get('/{ledgerRequest}', [LedgerRequestController::class, 'show']);
        Route::put('/{ledgerRequest}', [LedgerRequestController::class, 'update']);
        Route::delete('/{ledgerRequest}', [LedgerRequestController::class, 'destroy']);
        Route::put('/{ledgerRequest}/status', [LedgerRequestController::class, 'updateStatus']);
    });

    // Admin Ledger Management routes
    Route::prefix('admin/ledger-requests')->middleware('role:admin')->group(function () {
        Route::get('/', [LedgerRequestController::class, 'adminIndex']);
        Route::post('/{ledgerRequest}/upload', [LedgerRequestController::class, 'uploadLedger']);
        Route::put('/{ledgerRequest}/confirm', [LedgerRequestController::class, 'confirmRequest']);
        Route::put('/{ledgerRequest}/reject', [LedgerRequestController::class, 'rejectRequest']);
        Route::get('/{ledgerRequest}/download', [LedgerRequestController::class, 'downloadLedger']);
    });

    // Daily Task Management routes
    Route::prefix('tasks')->group(function () {
        Route::get('/', [DailyTaskController::class, 'index']);
        Route::post('/', [DailyTaskController::class, 'store']);
        Route::get('/status/{status}', [DailyTaskController::class, 'getByStatus']);
        Route::get('/priority/{priority}', [DailyTaskController::class, 'getByPriority']);
        Route::get('/overdue', [DailyTaskController::class, 'getOverdue']);
        Route::get('/date/{date}', [DailyTaskController::class, 'getByDate']);
        Route::get('/user/{userId}', [DailyTaskController::class, 'getByUser']);
        Route::get('/{task}', [DailyTaskController::class, 'show']);
        Route::put('/{task}', [DailyTaskController::class, 'update']);
        Route::delete('/{task}', [DailyTaskController::class, 'destroy']);
        Route::put('/{task}/status', [DailyTaskController::class, 'updateStatus']);
        Route::put('/{task}/complete', [DailyTaskController::class, 'markComplete']);
        Route::post('/assign', [DailyTaskController::class, 'assignTask']);
    });

    // Attendance Management routes
    Route::prefix('attendance')->group(function () {
        Route::get('/', [AttendanceController::class, 'index']);
        Route::post('/', [AttendanceController::class, 'store']);
        Route::post('/check-in', [AttendanceController::class, 'checkIn']);
        Route::post('/check-out', [AttendanceController::class, 'checkOut']);
        Route::get('/today', [AttendanceController::class, 'getToday']);
        Route::get('/date/{date}', [AttendanceController::class, 'getByDate']);
        Route::get('/range', [AttendanceController::class, 'getByDateRange']);
        Route::get('/status/{status}', [AttendanceController::class, 'getByStatus']);
        Route::get('/user/{userId}', [AttendanceController::class, 'getByUser']);
        Route::get('/report', [AttendanceController::class, 'generateReport']);
        Route::get('/summary', [AttendanceController::class, 'getSummary']);
        Route::get('/{attendance}', [AttendanceController::class, 'show']);
        Route::put('/{attendance}', [AttendanceController::class, 'update']);
        Route::delete('/{attendance}', [AttendanceController::class, 'destroy']);
    });

    // Sales Reporting routes
    Route::prefix('sales-reports')->group(function () {
        Route::get('/', [SalesReportController::class, 'index']);
        Route::post('/', [SalesReportController::class, 'store']);
        Route::get('/date/{date}', [SalesReportController::class, 'getByDate']);
        Route::get('/client/{clientId}', [SalesReportController::class, 'getByClient']);
        Route::get('/salesperson/{userId}', [SalesReportController::class, 'getBySalesperson']);
        Route::get('/analytics', [SalesReportController::class, 'getAnalytics']);
        Route::get('/summary', [SalesReportController::class, 'getSummary']);
        Route::get('/top-clients', [SalesReportController::class, 'getTopClients']);
        Route::get('/performance', [SalesReportController::class, 'getPerformance']);
        Route::post('/{salesReport}/photo', [SalesReportController::class, 'uploadPhoto']);
        Route::get('/{salesReport}/photo', [SalesReportController::class, 'getPhoto']);
        Route::get('/{salesReport}', [SalesReportController::class, 'show']);
        Route::put('/{salesReport}', [SalesReportController::class, 'update']);
        Route::delete('/{salesReport}', [SalesReportController::class, 'destroy']);
    });

    // Module Access Management routes
    Route::prefix('modules')->group(function () {
        Route::get('/', [ModuleAccessController::class, 'index']);
        Route::get('/permissions', [ModuleAccessController::class, 'getPermissions']);
        Route::get('/{userId}/access', [ModuleAccessController::class, 'getUserAccess']);
        Route::put('/{userId}/access', [ModuleAccessController::class, 'updateUserAccess']);
        Route::post('/assign', [ModuleAccessController::class, 'assignAccess']);
        Route::delete('/revoke', [ModuleAccessController::class, 'revokeAccess']);
    });

    // Dashboard routes
    Route::prefix('dashboard')->group(function () {
        Route::get('/stats', [DashboardController::class, 'getStats']);
        Route::get('/overview', [DashboardController::class, 'getOverview']);
        Route::get('/recent-activity', [DashboardController::class, 'getRecentActivity']);
    });

    // File Upload routes
    Route::prefix('upload')->group(function () {
        Route::post('/ledger', [FileController::class, 'uploadLedger']);
        Route::post('/visit-photo', [FileController::class, 'uploadVisitPhoto']);
        Route::get('/files/{file}', [FileController::class, 'download']);
        Route::delete('/files/{file}', [FileController::class, 'delete']);
    });

    // Search routes
    Route::prefix('search')->group(function () {
        Route::get('/orders', [SearchController::class, 'searchOrders']);
        Route::get('/users', [SearchController::class, 'searchUsers']);
        Route::get('/clients', [SearchController::class, 'searchClients']);
        Route::get('/tasks', [SearchController::class, 'searchTasks']);
    });
});
