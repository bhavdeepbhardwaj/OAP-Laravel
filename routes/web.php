<?php

use Illuminate\Support\Facades\Route;
use App\Http\Controllers\AuthController;
use App\Http\Controllers\PasswordController;
use App\Http\Controllers\DashboardController;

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
Route::get('/dashboard', [DashboardController::class, 'index'])
    ->middleware('acl:Dashboard,index')
    ->name('dashboard');
