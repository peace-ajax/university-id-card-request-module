<?php
// routes/api.php
// ─────────────────────────────────────────────────────────────────
// Replace the contents of routes/api.php in your Laravel project
// with this file.
// ─────────────────────────────────────────────────────────────────

use Illuminate\Support\Facades\Route;
use App\Http\Controllers\Api\AuthController;
use App\Http\Controllers\Api\ApplicationController;
use App\Http\Controllers\Api\PaymentController;
use App\Http\Controllers\Api\AcknowledgementController;
use App\Http\Controllers\Api\UserController;
use App\Http\Controllers\Api\StudentController;
use App\Http\Controllers\Api\StaffController;
use App\Http\Controllers\Api\CollegeController;
use App\Http\Controllers\Api\DepartmentController;
use App\Http\Controllers\Api\ProgrammeController;
use App\Http\Controllers\Api\OfficeLocationController;
use App\Http\Controllers\Api\PostController;
use App\Http\Controllers\Api\RoleController;
use App\Http\Controllers\Api\UserRoleController;
use App\Http\Controllers\Api\PrinterController;
use App\Http\Controllers\Api\NotificationController;
use App\Http\Controllers\Api\NotificationTemplateController;
use App\Http\Controllers\Api\SystemSettingController;
use App\Http\Controllers\Api\AuditLogController;

// ── Public ────────────────────────────────────────────────────────
Route::post('/auth/login', [AuthController::class, 'login']);


// ── Any authenticated user ────────────────────────────────────────
Route::middleware('auth:sanctum')->group(function () {

    // Auth
    Route::post('/auth/logout', [AuthController::class, 'logout']);
    Route::get('/auth/me',      [AuthController::class, 'me']);

    // Students can view and submit their own applications
    Route::get('/applications',               [ApplicationController::class, 'index']);
    Route::post('/applications',              [ApplicationController::class, 'store']);
    Route::post('/applications/upload-photo', [ApplicationController::class, 'uploadPhoto']);
    Route::get('/applications/{id}',          [ApplicationController::class, 'show']);
    Route::patch('/applications/{id}/cancel', [ApplicationController::class, 'cancel']);

    // Students can make payments and view their own payment
    Route::get('/payments',  [PaymentController::class, 'show']);
    Route::post('/payments', [PaymentController::class, 'store']);

    // Students can acknowledge card collection via portal
    Route::post('/acknowledgements', [AcknowledgementController::class, 'store']);

    // Students can view their own notifications
    Route::get('/notifications',             [NotificationController::class, 'index']);
    Route::patch('/notifications/{id}/read', [NotificationController::class, 'markRead']);

    // Everyone needs these for dropdowns (e.g. application form, registration)
    Route::get('/colleges',        [CollegeController::class,       'index']);
    Route::get('/colleges/{id}',   [CollegeController::class,       'show']);
    Route::get('/departments',     [DepartmentController::class,    'index']);
    Route::get('/departments/{id}',[DepartmentController::class,    'show']);
    Route::get('/programmes',      [ProgrammeController::class,     'index']);
    Route::get('/programmes/{id}', [ProgrammeController::class,     'show']);
    Route::get('/offices',         [OfficeLocationController::class,'index']);
    Route::get('/offices/{id}',    [OfficeLocationController::class,'show']);
    Route::get('/posts',           [PostController::class,          'index']);
    Route::get('/posts/{id}',      [PostController::class,          'show']);
});

// ── Student Affairs Officer ───────────────────────────────────────
Route::middleware(['auth:sanctum', 'role:Student Affairs Officer'])->group(function () {
    Route::patch('/applications/{id}/approve', [ApplicationController::class, 'approve']);
    Route::patch('/applications/{id}/reject',  [ApplicationController::class, 'reject']);
});

// ── CSIS Officer ──────────────────────────────────────────────────
Route::middleware(['auth:sanctum', 'role:CSIS Officer'])->group(function () {
    Route::patch('/applications/{id}/ready-for-pickup', [ApplicationController::class, 'readyForPickup']);
    Route::patch('/applications/{id}/close',            [ApplicationController::class, 'close']);

    // CSIS can add and view printers (Admin approves/deactivates/deletes them)
    Route::get('/printers',      [PrinterController::class, 'index']);
    Route::post('/printers',     [PrinterController::class, 'store']);
    Route::get('/printers/{id}', [PrinterController::class, 'show']);
});

// ── System Administrator ──────────────────────────────────────────
Route::middleware(['auth:sanctum', 'role:System Administrator'])->group(function () {

    // Full user management
    Route::apiResource('/users', UserController::class);

    // Full student and staff management
    Route::get('/students',             [StudentController::class, 'index']);
    Route::post('/students',            [StudentController::class, 'store']);
    Route::get('/students/{matric}',    [StudentController::class, 'show']);
    Route::delete('/students/{matric}', [StudentController::class, 'destroy']);
    Route::apiResource('/staff', StaffController::class);
    Route::post('/register/student',    [AuthController::class, 'registerStudent']);
    Route::post('/register/staff',      [AuthController::class, 'registerStaff']);

    // Write access to organisational resources
    Route::post('/colleges',          [CollegeController::class,       'store']);
    Route::put('/colleges/{id}',      [CollegeController::class,       'update']);
    Route::delete('/colleges/{id}',   [CollegeController::class,       'destroy']);
    Route::post('/departments',       [DepartmentController::class,    'store']);
    Route::put('/departments/{id}',   [DepartmentController::class,    'update']);
    Route::delete('/departments/{id}',[DepartmentController::class,    'destroy']);
    Route::post('/programmes',        [ProgrammeController::class,     'store']);
    Route::put('/programmes/{id}',    [ProgrammeController::class,     'update']);
    Route::delete('/programmes/{id}', [ProgrammeController::class,     'destroy']);
    Route::post('/offices',           [OfficeLocationController::class,'store']);
    Route::put('/offices/{id}',       [OfficeLocationController::class,'update']);
    Route::delete('/offices/{id}',    [OfficeLocationController::class,'destroy']);
    Route::post('/posts',             [PostController::class,          'store']);
    Route::put('/posts/{id}',         [PostController::class,          'update']);
    Route::delete('/posts/{id}',      [PostController::class,          'destroy']);

    // Roles & User Roles
    Route::get('/roles',              [RoleController::class,     'index']);
    Route::post('/roles',             [RoleController::class,     'store']);
    Route::get('/roles/{id}',         [RoleController::class,     'show']);
    Route::delete('/roles/{id}',      [RoleController::class,     'destroy']);
    Route::post('/user-roles',        [UserRoleController::class, 'store']);
    Route::delete('/user-roles/{id}', [UserRoleController::class, 'destroy']);

    // Printer approval and deletion (CSIS only adds and views)
    Route::patch('/printers/{id}',  [PrinterController::class, 'update']);
    Route::delete('/printers/{id}', [PrinterController::class, 'destroy']);

    // Notification templates
    Route::get('/notification-templates',      [NotificationTemplateController::class, 'index']);
    Route::put('/notification-templates/{id}', [NotificationTemplateController::class, 'update']);

    // System settings
    Route::get('/system-settings',         [SystemSettingController::class, 'index']);
    Route::patch('/system-settings/{key}', [SystemSettingController::class, 'update']);

    // Audit logs
    Route::get('/audit-logs', [AuditLogController::class, 'index']);

    // Hard delete an application (admin only)
    Route::delete('/applications/{id}', [ApplicationController::class, 'destroy']);
});