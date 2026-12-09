<?php

use Illuminate\Support\Facades\Route;
use App\Http\Controllers\AuthController;
use App\Http\Controllers\PasswordController;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\RegistrationController;

Route::get('/', function () {
    return view('welcome');
});

Route::get('/login', [AuthController::class, 'showLogin'])->name('login');
Route::post('/login', [AuthController::class, 'authenticate'])->middleware('throttle:10,1')->name('login.authenticate');
Route::get('/captcha', [AuthController::class, 'captcha'])->name('captcha');

// Authenticated password management
Route::middleware('auth')->group(function () {
    Route::get('/change-password', [PasswordController::class, 'showChangePassword'])->name('password.change');
    Route::post('/change-password', [PasswordController::class, 'update'])->name('password.update');
    Route::post('/logout', [AuthController::class, 'logout'])->name('logout');
});
// Route::middleware(['auth', 'acl:Users,index'])
//     ->get('/acl-test-allow', function () {
//         return response()->json([
//             'success' => true,
//             'message' => 'ACL permission granted.',
//         ]);
//     });
// Route::middleware(['auth', 'acl:Users,basic_info'])
//     ->get('/acl-test-deny', function () {
//         return response()->json([
//             'success' => true,
//             'message' => 'This should not be accessible.',
//         ]);
//     });

// Route::get('/dashboard', [DashboardController::class, 'index'])
//     ->middleware('acl:Dashboard,index')
//     ->name('dashboard');

Route::get('/dashboard', [DashboardController::class, 'index'])
    ->middleware(['auth', 'acl:Dashboard,index'])
    ->name('dashboard');

// Temporary ACL Middleware Testing Routes

// Route::middleware(['auth', 'acl:Dashboard,vacancy_officer_home'])
//     ->get('/acl-test/officer', function () {
//         return response()->json([
//             'success' => true,
//             'message' => 'Officer ACL permission granted.',
//         ]);
//     });

// Route::middleware(['auth', 'acl:Dashboard,vacancy_applier_home'])
//     ->get('/acl-test/applicant', function () {
//         return response()->json([
//             'success' => true,
//             'message' => 'Applicant ACL permission granted.',
//         ]);
//     });

// Route::middleware(['auth', 'acl:Dashboard,creator_home'])
//     ->get('/acl-test/creator', function () {
//         return response()->json([
//             'success' => true,
//             'message' => 'Creator ACL permission granted.',
//         ]);
//     });

// Public Registration Routes
Route::get('/register', [RegistrationController::class, 'create'])
    ->name('register');

Route::get('/registration/captcha', [RegistrationController::class, 'captcha'])
    ->name('registration.captcha');

Route::post('/register', [RegistrationController::class, 'store'])
    ->middleware('throttle:5,1')
    ->name('register.store');

// Password Setup Routes
Route::get('/registration/setup/{token}', [RegistrationController::class, 'showPasswordSetup'])
    ->name('registration.password.setup');

Route::post('/registration/setup/{token}', [RegistrationController::class, 'storePassword'])
    ->middleware('throttle:5,1')
    ->name('registration.password.store');
