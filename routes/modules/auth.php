<?php
// routes/modules/auth.php — owned by the database+auth agent.

use App\Http\Controllers\Admin\LoginController as AdminLoginController;
use App\Http\Controllers\Auth\ForgotPasswordController;
use App\Http\Controllers\Auth\LoginController;
use App\Http\Controllers\Auth\RegisterController;
use App\Http\Controllers\Auth\ResetPasswordController;
use Illuminate\Support\Facades\Route;

// Dedicated staff/admin portal — registered before the /admin group so it is not shadowed,
// and intentionally NOT behind `guest`: the controller decides what to do with an existing
// session, so a lingering customer login can never hijack the staff sign-in page.
Route::get('/admin/login', [AdminLoginController::class, 'create'])->middleware('admin.guard')->name('admin.login');
Route::post('/admin/login', [AdminLoginController::class, 'store'])->middleware(['admin.guard', 'throttle:20,1,login.attempt']);

Route::middleware('guest')->group(function () {
    Route::get('/login', [LoginController::class, 'create'])->name('login');
    Route::post('/login', [LoginController::class, 'store'])->middleware('throttle:20,1,login.attempt');

    Route::get('/register', [RegisterController::class, 'create'])->name('register');
    Route::post('/register', [RegisterController::class, 'store'])->middleware('throttle:10,1,register.attempt');

    Route::get('/forgot-password', [ForgotPasswordController::class, 'create'])->name('password.request');
    Route::post('/forgot-password', [ForgotPasswordController::class, 'store'])->middleware('throttle:6,1,password.email')->name('password.email');

    Route::get('/reset-password/{token}', [ResetPasswordController::class, 'create'])->name('password.reset');
    Route::post('/reset-password', [ResetPasswordController::class, 'store'])->name('password.update');
});

// Logout must work for whichever session is active — customer (`web`) or staff (`admin`).
Route::post('/logout', [LoginController::class, 'destroy'])->middleware('auth:web,admin')->name('logout');
