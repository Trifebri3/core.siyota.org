<?php

use App\Http\Controllers\Sso\AccountAuthController;
use App\Http\Controllers\Sso\AccountPhotoController;
use App\Http\Controllers\Sso\OidcBrokerController;
use Illuminate\Support\Facades\Route;

Route::get('/', fn () => response()->json([
    'service' => 'yota-core',
    'status' => 'ok',
    'oidc_driver' => config('keycloak.driver'),
]));

// Pusat Akun YOTA: Login Standar, Registrasi Mandiri, Verifikasi Email, & Lupa Kata Sandi
Route::get('/login', [AccountAuthController::class, 'showLogin'])->name('login');
Route::post('/login', [AccountAuthController::class, 'login'])->name('login.attempt');
Route::get('/register', [AccountAuthController::class, 'showRegister'])->name('register');
Route::post('/register', [AccountAuthController::class, 'register'])->name('register.store');

Route::get('/forgot-password', [AccountAuthController::class, 'showForgotPassword'])->name('password.request');
Route::post('/forgot-password', [AccountAuthController::class, 'sendResetLink'])->name('password.email');
Route::get('/reset-password/{token}', [AccountAuthController::class, 'showResetPassword'])->name('password.reset');
Route::post('/reset-password', [AccountAuthController::class, 'resetPassword'])->name('password.update');

// YOTA Central SSO (Hostinger-ready OIDC + PKCE S256 + Google & Local Identity Broker)
Route::get('/oauth/google/redirect', [OidcBrokerController::class, 'googleRedirect'])->name('sso.google.redirect');
Route::get('/oauth/google/callback', [OidcBrokerController::class, 'googleCallback'])->name('sso.google.callback');

// Verifikasi Email & Wajib Upload Foto Profil sebelum masuk ke Hub / EDU / OS
Route::middleware('auth')->group(function (): void {
    Route::get('/email/verify', [AccountAuthController::class, 'showVerifyNotice'])->name('verification.notice');
    Route::get('/email/verify/{id}/{hash}', [AccountAuthController::class, 'verifyEmail'])
        ->middleware(['signed', 'throttle:6,1'])
        ->name('verification.verify');
    Route::post('/email/verification-notification', [AccountAuthController::class, 'resendVerification'])
        ->middleware('throttle:6,1')
        ->name('verification.send');

    Route::post('/account/logout', [AccountAuthController::class, 'logoutLocal'])->name('account.logout');
    Route::get('/account/complete-photo', [AccountPhotoController::class, 'show'])->name('account.photo.show');
    Route::post('/account/complete-photo', [AccountPhotoController::class, 'store'])->name('account.photo.store');
});

Route::prefix('realms/yota/protocol/openid-connect')->group(function (): void {
    Route::get('/auth', [OidcBrokerController::class, 'authorize'])->name('sso.oidc.auth');
    Route::post('/token', [OidcBrokerController::class, 'token'])->name('sso.oidc.token');
    Route::get('/userinfo', [OidcBrokerController::class, 'userinfo'])->name('sso.oidc.userinfo');
    Route::get('/logout', [OidcBrokerController::class, 'logout'])->name('sso.oidc.logout');
});
