<?php

use App\Http\Controllers\Auth\SessionController;
use App\Http\Controllers\Api\ProfileAvatarController;
use App\Http\Controllers\Api\Admin\ContentController;
use App\Http\Controllers\Api\Admin\MediaController;
use App\Http\Middleware\EnsureSiteAdministrator;
use App\Http\Controllers\WorkspaceController;
use App\Http\Middleware\EnsureTenantContext;
use Illuminate\Foundation\Auth\EmailVerificationRequest;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;

// An image request can carry a session cookie without sending an Origin or Referer.
Route::get('/api/profile/avatars/{publicId}', [ProfileAvatarController::class, 'show'])->whereUuid('publicId')
    ->middleware(['auth', 'verified', 'throttle:avatar-read', EnsureTenantContext::class])->name('profile.avatar.show');

Route::middleware(['auth', 'verified', 'throttle:avatar-read', EnsureTenantContext::class])->group(function () {
    Route::get('/api/campus/covers/{version}', \App\Http\Controllers\Api\CoverImageController::class)
        ->whereUuid('version')->name('campus.cover.image');
    Route::get('/api/admin/covers/{version}', \App\Http\Controllers\Api\CoverImageController::class)
        ->whereUuid('version')->middleware(EnsureSiteAdministrator::class)->name('admin.cover.image');
    Route::get('/api/campus/content/{publicId}/image', [ContentController::class, 'campus'])->whereUuid('publicId');
    Route::get('/api/admin/content/{publicId}/image', [ContentController::class, 'image'])->whereUuid('publicId')
        ->middleware(EnsureSiteAdministrator::class)->name('admin.api.content.image');
    Route::get('/api/admin/media/{publicId}/image', [MediaController::class, 'image'])->whereUuid('publicId')
        ->middleware(EnsureSiteAdministrator::class)->name('admin.api.media.image');
});

Route::middleware('guest')->group(function () {
    Route::post('/register', [SessionController::class, 'register'])->middleware('throttle:auth');
    Route::post('/login', [SessionController::class, 'login'])->middleware('throttle:auth');
    Route::post('/forgot-password', [SessionController::class, 'forgotPassword'])->middleware('throttle:auth');
    Route::post('/reset-password', [SessionController::class, 'resetPassword'])->middleware('throttle:auth');
    Route::post('/auth/google/start', [SessionController::class, 'googleStart'])->middleware('throttle:oauth')->name('google.start');
    Route::get('/auth/google/callback', [SessionController::class, 'googleCallback'])->middleware('throttle:oauth')->name('google.callback');
    Route::get('/auth/google/mailbox/{challenge}', [SessionController::class, 'confirmGoogleMailbox'])
        ->where('challenge', '[A-Za-z0-9]{48}')->middleware(['throttle:oauth', 'signed'])->name('google.mailbox');
});

Route::middleware('auth')->group(function () {
    Route::post('/logout', [SessionController::class, 'logout']);
    Route::get('/email/verify/{id}/{hash}', function (EmailVerificationRequest $request) {
        $request->fulfill();
        return redirect('/app?verified=1');
    })->middleware(['signed', 'throttle:6,1'])->name('verification.verify');
    Route::post('/email/verification-notification', [SessionController::class, 'resendVerification'])
        ->middleware('throttle:6,1')->name('verification.send');
});

Route::view('/', 'app')->name('home');
Route::view('/karya/{publicId}', 'portfolio-share')->whereUuid('publicId')->name('portfolio.share');
foreach (['privacy', 'terms', 'guidelines', 'help'] as $page) {
    Route::view('/'.$page, 'app')->name($page);
}
Route::middleware('guest')->group(function () {
    Route::view('/login', 'app')->name('login');
    Route::view('/register', 'app')->name('register');
    Route::view('/forgot-password', 'app')->name('password.request');
    Route::view('/reset-password', 'app')->name('password.reset');
});
Route::view('/email/verify', 'app')->middleware('auth')->name('verification.notice');
Route::get('/app/{section?}', WorkspaceController::class)
    ->whereIn('section', ['explore', 'people', 'projects', 'workspace', 'portfolio', 'ai', 'notifications', 'settings', 'features'])
    ->middleware(['auth', 'verified'])
    ->name('dashboard');

Route::get('/app/features/{slug}', [WorkspaceController::class, 'feature'])
    ->where('slug', '[a-z0-9]+(?:-[a-z0-9]+)*')->middleware(['auth', 'verified']);
Route::view('/admin/{section?}', 'app')->whereIn('section', ['konten', 'gambar', 'pengguna', 'data', 'fitur'])
    ->middleware(['auth', 'verified', EnsureTenantContext::class, \App\Http\Middleware\EnsureSiteAdministrator::class])
    ->name('admin.dashboard');

Route::middleware(['auth', 'verified'])->prefix('account/closure')->group(function () {
    Route::view('/', 'app')->name('account.closure');
    Route::post('/challenge', [\App\Http\Controllers\Auth\AccountClosureController::class, 'challenge'])
        ->middleware('throttle:3,10,account-closure-send')->name('account.closure.challenge');
    Route::post('/confirm', [\App\Http\Controllers\Auth\AccountClosureController::class, 'confirm'])
        ->middleware('throttle:5,10,account-closure-confirm')->name('account.closure.confirm');
});
Route::get('/account/closure/received', function (Request $request) {
    return $request->session()->has('closure_receipt') ? view('app') : redirect('/');
})->name('account.closure.received');
