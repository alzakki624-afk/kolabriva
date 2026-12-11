<?php

use App\Http\Controllers\Api\Admin\ContentController;
use App\Http\Controllers\Api\Admin\DashboardController;
use App\Http\Controllers\Api\Admin\FeatureController;
use App\Http\Controllers\Api\Admin\ModuleController;
use App\Http\Controllers\Api\Admin\MediaController;
use App\Http\Controllers\Api\Admin\MembershipController;
use App\Http\Controllers\Api\AdminDataController;
use App\Http\Controllers\Api\FeatureRecordController;
use App\Http\Middleware\EnsureSiteAdministrator;
use App\Http\Middleware\EnsureTenantContext;
use Illuminate\Support\Facades\Route;

Route::middleware('throttle:120,1')->prefix('public/content')->group(function () {
    Route::get('/', [ContentController::class,'published']);
    Route::get('/{publicId}/image', [ContentController::class,'published'])->whereUuid('publicId');
});

Route::middleware(['auth:sanctum','verified','throttle:api',EnsureTenantContext::class])->group(function () {
    Route::get('/campus/content', [ContentController::class,'campus']);
    Route::get('/modules', [ModuleController::class,'index']);
    Route::get('/features', [FeatureController::class,'index'])->middleware('campus.module:features');
    Route::prefix('features/{feature}')->middleware('campus.module:features')->where(['feature' => '[a-z][a-z0-9-]{0,71}'])->group(function () {
        Route::get('/', [FeatureController::class,'show']);
        Route::get('/records', [FeatureRecordController::class,'index']);
        Route::post('/records', [FeatureRecordController::class,'save'])->middleware('throttle:project-write');
        Route::patch('/records/{recordId}', [FeatureRecordController::class,'save'])->whereUuid('recordId')->middleware('throttle:project-write');
        Route::delete('/records/{recordId}', [FeatureRecordController::class,'destroy'])->whereUuid('recordId')->middleware('throttle:project-write');
    });

    Route::middleware(EnsureSiteAdministrator::class)->prefix('admin')->name('admin.api.')->group(function () {
        Route::get('/dashboard', DashboardController::class)->name('overview');
        Route::get('/modules', [ModuleController::class,'index'])->name('modules.index');
        Route::get('/modules/{module}', [ModuleController::class,'show'])->whereAlpha('module')->name('modules.show');
        Route::match(['post','patch','delete'], '/modules/{module}', [ModuleController::class,'save'])->whereAlpha('module')->name('modules.save');
        Route::get('/media', [MediaController::class, 'index'])->name('media.index');
        Route::post('/media', [MediaController::class, 'store'])->middleware('throttle:media-upload')->name('media.store');
        Route::get('/media/{publicId}', [MediaController::class, 'show'])->name('media.show');
        Route::patch('/media/{publicId}', [MediaController::class, 'update'])->name('media.update');
        Route::post('/media/{publicId}/image', [MediaController::class, 'replace'])->middleware('throttle:media-upload')->name('media.replace');
        Route::delete('/media/{publicId}', [MediaController::class, 'destroy'])->name('media.destroy');
        Route::get('/memberships/removed', [MembershipController::class, 'removed'])->name('memberships.removed');
        Route::delete('/memberships/{userId}', [MembershipController::class, 'remove'])->name('memberships.remove');
        Route::post('/memberships/{userId}/restore', [MembershipController::class, 'restore'])->name('memberships.restore');
        Route::get('/resources', [AdminDataController::class,'catalog'])->name('resources');
        Route::get('/resources/{resource}', [AdminDataController::class,'index'])->name('data.index');
        Route::post('/resources/{resource}', [AdminDataController::class,'store'])->name('data.store');
        Route::patch('/resources/{resource}/{record}', [AdminDataController::class,'update'])->name('data.update');
        Route::delete('/resources/{resource}/{record}', [AdminDataController::class,'destroy'])->name('data.destroy');
        Route::get('/content', [ContentController::class,'index'])->name('content.index');
        Route::post('/content', [ContentController::class,'save'])->name('content.store');
        Route::get('/content/{publicId}', [ContentController::class,'show'])->name('content.show');
        Route::patch('/content/{publicId}', [ContentController::class,'save'])->name('content.update');
        Route::delete('/content/{publicId}', [ContentController::class,'destroy'])->name('content.destroy');
        Route::post('/content/{publicId}/image', [ContentController::class,'upload'])->middleware('throttle:avatar-write')->name('content.upload');
        Route::put('/content/{publicId}/image', [ContentController::class,'attachMedia'])->name('content.attach-media');
        Route::delete('/content/{publicId}/image', [ContentController::class,'removeImage'])->name('content.remove-image');
        Route::get('/features', [FeatureController::class,'index'])->name('features.index');
        Route::post('/features', [FeatureController::class,'save'])->name('features.store');
        Route::prefix('features/{feature}')->where(['feature' => '[a-fA-F0-9]{8}(?:-[a-fA-F0-9]{4}){3}-[a-fA-F0-9]{12}'])->group(function () {
            Route::get('/', [FeatureController::class,'show'])->name('features.show');
            Route::patch('/', [FeatureController::class,'save'])->name('features.update');
            Route::delete('/', [FeatureController::class,'destroy'])->name('features.delete');
            Route::get('/records', [FeatureRecordController::class,'index'])->name('records.index');
            Route::post('/records', [FeatureRecordController::class,'save'])->name('records.store');
            Route::patch('/records/{recordId}', [FeatureRecordController::class,'save'])->whereUuid('recordId')->name('records.update');
            Route::delete('/records/{recordId}', [FeatureRecordController::class,'destroy'])->whereUuid('recordId')->name('records.delete');
        });
    });
});
