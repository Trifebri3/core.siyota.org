<?php

use App\Http\Controllers\Sso\AccountPhotoController;
use App\Http\Controllers\Sso\OidcBrokerController;
use Illuminate\Support\Facades\Route;

Route::get('/', fn () => response()->json([
    'service' => 'yota-core',
    'status' => 'ok',
    'oidc_driver' => config('keycloak.driver'),
]));

// YOTA Central SSO (Hostinger-ready OIDC + PKCE S256 + Google-Only Identity Broker)
Route::get('/oauth/google/redirect', [OidcBrokerController::class, 'googleRedirect'])->name('sso.google.redirect');
Route::get('/oauth/google/callback', [OidcBrokerController::class, 'googleCallback'])->name('sso.google.callback');

// Pusat Akun: Wajib Upload Foto Profil sebelum masuk ke Hub / EDU / OS
Route::middleware('auth')->group(function (): void {
    Route::get('/account/complete-photo', [AccountPhotoController::class, 'show'])->name('account.photo.show');
    Route::post('/account/complete-photo', [AccountPhotoController::class, 'store'])->name('account.photo.store');
});

Route::prefix('realms/yota/protocol/openid-connect')->group(function (): void {
    Route::get('/auth', [OidcBrokerController::class, 'authorize'])->name('sso.oidc.auth');
    Route::post('/token', [OidcBrokerController::class, 'token'])->name('sso.oidc.token');
    Route::get('/userinfo', [OidcBrokerController::class, 'userinfo'])->name('sso.oidc.userinfo');
    Route::get('/logout', [OidcBrokerController::class, 'logout'])->name('sso.oidc.logout');
});
