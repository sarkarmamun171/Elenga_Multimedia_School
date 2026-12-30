<?php

use Illuminate\Support\Facades\Route;
use App\Http\Controllers\Api\AuthController;
use App\Http\Controllers\Api\SuperAdmin\UserController;
use App\Http\Controllers\Api\SuperAdmin\DashboardController;
use App\Http\Controllers\Api\SuperAdmin\SettingController;
use App\Http\Controllers\Api\SchoolInfoController;
use App\Http\Controllers\Api\Admin\SchoolClassController;
use App\Http\Controllers\Api\Admin\SectionController;
use App\Http\Controllers\Api\Admin\SubjectController;
use App\Http\Controllers\Api\Admin\StudentController;
use App\Http\Controllers\Api\Admin\StaffController;
use App\Http\Controllers\Api\AttendanceController;
use App\Http\Controllers\Api\Student\AttendanceController as StudentAttendanceController;
use App\Http\Controllers\Api\Admin\ExamController;
use App\Http\Controllers\Api\Admin\ResultController as AdminResultController;
use App\Http\Controllers\Api\MarkController;
use App\Http\Controllers\Api\Student\ResultController as StudentResultController;
use App\Http\Controllers\Api\Admin\FeeStructureController;
use App\Http\Controllers\Api\Admin\InvoiceGeneratorController;
use App\Http\Controllers\Api\FeeController;
use App\Http\Controllers\Api\Student\FeeController as StudentFeeController;
use App\Http\Controllers\Api\Student\DashboardController as StudentDashboardController;
use App\Http\Controllers\Api\Staff\DashboardController as StaffDashboardController;
use App\Http\Controllers\Api\Admin\NoticeController;
use App\Http\Controllers\Api\NoticeFeedController;
use App\Http\Controllers\Api\PublicController;
use App\Http\Controllers\Api\AdmissionPublicController;
use App\Http\Controllers\Api\Admin\AdmissionController;
use App\Http\Controllers\Api\Admin\SmsLogController;
use App\Http\Controllers\Api\Admin\RoutineController as AdminRoutineController;
use App\Http\Controllers\Api\Admin\RoutinePeriodController;
use App\Http\Controllers\Api\Staff\RoutineController as StaffRoutineController;
use App\Http\Controllers\Api\Student\RoutineController as StudentRoutineController;
use App\Http\Controllers\Api\ResultPublicController;

// Public Routes
Route::post('/login', [AuthController::class, 'login'])->middleware('throttle:10,1');

// Public: লগইন ছাড়া, মিনিটে সর্বোচ্চ ৬০ বার
Route::prefix('public')->middleware('throttle:60,1')->group(function () {
    Route::get('/school', [PublicController::class, 'school']);
    Route::get('/teachers', [PublicController::class, 'teachers']);
    Route::get('/notices', [PublicController::class, 'notices']);

    Route::get('/admission/classes', [AdmissionPublicController::class, 'classes']);
    Route::post('/admission/apply', [AdmissionPublicController::class, 'apply'])->middleware('throttle:5,60');
    Route::post('/admission/status', [AdmissionPublicController::class, 'status'])->middleware('throttle:20,1');

    Route::get('/results/options', [ResultPublicController::class, 'options']);
    Route::post('/results/check', [ResultPublicController::class, 'check'])->middleware('throttle:10,1');
});

// Authenticated Routes
Route::middleware('auth:sanctum')->group(function () {

    Route::get('/user', [AuthController::class, 'profile']);
    Route::post('/logout', [AuthController::class, 'logout']);
    Route::post('/change-password', [AuthController::class, 'changePassword']);
    Route::get('/school-info', [SchoolInfoController::class, 'show']);

    // ===== Super Admin =====
    Route::middleware('role:super_admin')->prefix('super-admin')->group(function () {

        // Dashboard + Activity Log
        Route::get('/dashboard', [DashboardController::class, 'index']);
        Route::get('/activity-logs', [DashboardController::class, 'logs']);

        // User Management
        Route::get('/users', [UserController::class, 'index']);
        Route::post('/users', [UserController::class, 'store']);
        Route::put('/users/{user}', [UserController::class, 'update']);
        Route::patch('/users/{user}/toggle-status', [UserController::class, 'toggleStatus']);

        // Settings ও Session
        Route::get('/settings', [SettingController::class, 'show']);
        Route::put('/settings', [SettingController::class, 'update']);
        Route::get('/sessions', [SettingController::class, 'sessions']);
        Route::post('/sessions', [SettingController::class, 'storeSession']);
        Route::patch('/sessions/{session}/set-current', [SettingController::class, 'setCurrent']);
    });

    // ===== Admin (Super Admin-ও পারবে) =====
    Route::middleware('role:admin,super_admin')->prefix('admin')->group(function () {

        Route::get('/dashboard', function () {
            return response()->json(['message' => 'Admin Dashboard']);
        });

        Route::get('/classes', [SchoolClassController::class, 'index']);
        Route::post('/classes', [SchoolClassController::class, 'store']);
        Route::put('/classes/{class}', [SchoolClassController::class, 'update']);
        Route::delete('/classes/{class}', [SchoolClassController::class, 'destroy']);

        Route::post('/sections', [SectionController::class, 'store']);
        Route::put('/sections/{section}', [SectionController::class, 'update']);
        Route::delete('/sections/{section}', [SectionController::class, 'destroy']);

        Route::get('/subjects', [SubjectController::class, 'index']);
        Route::post('/subjects', [SubjectController::class, 'store']);
        Route::put('/subjects/{subject}', [SubjectController::class, 'update']);
        Route::delete('/subjects/{subject}', [SubjectController::class, 'destroy']);

        Route::get('/students', [StudentController::class, 'index']);
        Route::post('/students', [StudentController::class, 'store']);
        Route::put('/students/{student}', [StudentController::class, 'update']);
        Route::patch('/students/{student}/toggle-status', [StudentController::class, 'toggleStatus']);

        Route::get('/staff', [StaffController::class, 'index']);
        Route::post('/staff', [StaffController::class, 'store']);
        Route::put('/staff/{staff}', [StaffController::class, 'update']);
        Route::patch('/staff/{staff}/toggle-status', [StaffController::class, 'toggleStatus']);

        Route::get('/attendance', [AttendanceController::class, 'index']);
        Route::post('/attendance', [AttendanceController::class, 'store']);

        Route::get('/exams', [ExamController::class, 'index']);
        Route::post('/exams', [ExamController::class, 'store']);
        Route::put('/exams/{exam}', [ExamController::class, 'update']);
        Route::delete('/exams/{exam}', [ExamController::class, 'destroy']);
        Route::patch('/exams/{exam}/toggle-publish', [ExamController::class, 'togglePublish']);

        Route::get('/marks', [MarkController::class, 'index']);
        Route::post('/marks', [MarkController::class, 'store']);

        Route::get('/results', [AdminResultController::class, 'index']);

        Route::get('/fee-structures', [FeeStructureController::class, 'index']);
        Route::post('/fee-structures', [FeeStructureController::class, 'store']);
        Route::put('/fee-structures/{feeStructure}', [FeeStructureController::class, 'update']);
        Route::delete('/fee-structures/{feeStructure}', [FeeStructureController::class, 'destroy']);

        Route::post('/invoices/generate', [InvoiceGeneratorController::class, 'generate']);

        Route::get('/invoices', [FeeController::class, 'invoices']);
        Route::post('/payments', [FeeController::class, 'pay']);
        Route::get('/payments/{payment}/receipt', [FeeController::class, 'showReceipt']);

        Route::get('/notices', [NoticeController::class, 'index']);
        Route::post('/notices', [NoticeController::class, 'store']);
        Route::put('/notices/{notice}', [NoticeController::class, 'update']);
        Route::patch('/notices/{notice}/pin', [NoticeController::class, 'togglePin']);
        Route::delete('/notices/{notice}', [NoticeController::class, 'destroy']);

        Route::get('/admissions', [AdmissionController::class, 'index']);
        Route::post('/admissions/{application}/approve', [AdmissionController::class, 'approve']);
        Route::post('/admissions/{application}/reject', [AdmissionController::class, 'reject']);
        Route::get('/sms-logs', [SmsLogController::class, 'index']);

        Route::get('/routine-periods', [RoutinePeriodController::class, 'index']);
        Route::post('/routine-periods', [RoutinePeriodController::class, 'store']);
        Route::put('/routine-periods/{period}', [RoutinePeriodController::class, 'update']);
        Route::delete('/routine-periods/{period}', [RoutinePeriodController::class, 'destroy']);

        Route::get('/routine/teachers', [AdminRoutineController::class, 'teachers']);
        Route::get('/routine', [AdminRoutineController::class, 'index']);
        Route::post('/routine', [AdminRoutineController::class, 'store']);
        Route::delete('/routine/{entry}', [AdminRoutineController::class, 'destroy']);
     });

    // ===== Staff =====
    Route::middleware('role:staff')->prefix('staff')->group(function () {
        Route::get('/dashboard', [StaffDashboardController::class, 'index']);

        Route::get('/attendance', [AttendanceController::class, 'index']);
        Route::post('/attendance', [AttendanceController::class, 'store']);
        Route::get('/classes', [SchoolClassController::class, 'index']);

        Route::get('/exams', [ExamController::class, 'index']);
        Route::get('/subjects', [SubjectController::class, 'index']);
        Route::get('/marks', [MarkController::class, 'index']);
        Route::post('/marks', [MarkController::class, 'store']);

        Route::get('/invoices', [FeeController::class, 'invoices']);
        Route::post('/payments', [FeeController::class, 'pay']);
        Route::get('/payments/{payment}/receipt', [FeeController::class, 'showReceipt']);

        Route::get('/notices', [NoticeFeedController::class, 'index']);

        Route::get('/routine', [StaffRoutineController::class, 'index']);
    });

    // ===== Student =====
    Route::middleware('role:student')->prefix('student')->group(function () {
        Route::get('/dashboard', [StudentDashboardController::class, 'index']);

        Route::get('/attendance', [StudentAttendanceController::class, 'index']);
        Route::get('/results', [StudentResultController::class, 'index']);
        Route::get('/fees', [StudentFeeController::class, 'index']);
        Route::get('/notices', [NoticeFeedController::class, 'index']);

        Route::get('/routine', [StudentRoutineController::class, 'index']);
    });
});