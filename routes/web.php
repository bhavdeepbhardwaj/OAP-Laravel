<?php

use Illuminate\Support\Facades\Route;
use App\Http\Controllers\AuthController;
use App\Http\Controllers\PasswordController;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\RegistrationController;
use App\Http\Controllers\PasswordResetController;

Route::get('/', function () {
    return view('welcome');
});

Route::get('/login', [AuthController::class, 'showLogin'])->name('login');
Route::post('/login', [AuthController::class, 'authenticate'])->middleware('throttle:10,1')->name('login.authenticate');
Route::get('/captcha', [AuthController::class, 'captcha'])->name('captcha');

// Forgot Password & Password Reset Routes
Route::get('/forgot-password', [PasswordResetController::class, 'showForgotPassword'])
    ->middleware('throttle:5,1')
    ->name('password.request');

Route::post('/forgot-password', [PasswordResetController::class, 'sendResetLink'])
    ->middleware('throttle:3,1')
    ->name('password.email');

Route::get('/reset-password/{token}', [PasswordResetController::class, 'showResetPassword'])
    ->middleware('throttle:10,1')
    ->name('password.reset');

Route::post('/reset-password', [PasswordResetController::class, 'resetPassword'])
    ->middleware('throttle:5,1')
    ->name('password.reset.store');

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


// Route::get('/rsa-diagnostic', function () {
//     $key = openssl_pkey_new([
//         'private_key_type' => OPENSSL_KEYTYPE_RSA,
//         'private_key_bits' => 2048,
//     ]);

//     $errors = [];

//     while ($error = openssl_error_string()) {
//         $errors[] = $error;
//     }

//     return response()->json([
//         'php_version' => PHP_VERSION,
//         'sapi' => PHP_SAPI,
//         'openssl' => extension_loaded('openssl'),
//         'key_generated' => $key !== false,
//         'openssl_errors' => $errors,
//         'openssl_conf' => getenv('OPENSSL_CONF'),
//     ]);
// });
