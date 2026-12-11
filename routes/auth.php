<?php

declare(strict_types=1);

use Illuminate\Support\Facades\Route;
use Panelume\Http\Controllers\Auth\ConfirmPasswordController;
use Panelume\Http\Controllers\Auth\ForgotPasswordController;
use Panelume\Http\Controllers\Auth\LoginController;
use Panelume\Http\Controllers\Auth\RegisterController;
use Panelume\Http\Controllers\Auth\ResetPasswordController;
use Panelume\Http\Controllers\Auth\VerifyEmailController;

Route::middleware('web')->prefix(config('fastpanel.prefix', 'admin'))->group(function () {

    // Login
    Route::get('login', [LoginController::class, 'showLoginForm'])->name('fastpanel.login');
    Route::post('login', [LoginController::class, 'login']);
    Route::post('logout', [LoginController::class, 'logout'])->name('fastpanel.logout');

    // Registration
    Route::get('register', [RegisterController::class, 'showRegistrationForm'])->name('fastpanel.register');
    Route::post('register', [RegisterController::class, 'register']);

    // Password Reset
    Route::get('password/reset', [ForgotPasswordController::class, 'showLinkRequestForm'])->name('fastpanel.password.request');
    Route::post('password/email', [ForgotPasswordController::class, 'sendResetLinkEmail'])->name('fastpanel.password.email');
    Route::get('password/reset/{token}', [ResetPasswordController::class, 'showResetForm'])->name('fastpanel.password.reset');
    Route::post('password/reset', [ResetPasswordController::class, 'reset'])->name('fastpanel.password.update');

    // Email Verification
    Route::get('email/verify', [VerifyEmailController::class, 'showNotice'])->name('fastpanel.verification.notice');
    Route::get('email/verify/{id}/{hash}', [VerifyEmailController::class, 'verify'])->name('verification.verify');
    Route::post('email/resend', [VerifyEmailController::class, 'resend'])->name('fastpanel.verification.resend');

    // Password Confirmation
    Route::get('password/confirm', [ConfirmPasswordController::class, 'showConfirmForm'])->name('fastpanel.password.confirm');
    Route::post('password/confirm', [ConfirmPasswordController::class, 'confirm']);
});
