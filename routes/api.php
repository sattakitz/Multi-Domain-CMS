<?php

use App\Http\Controllers\Api\V1\AdminArticleApiController;
use App\Http\Controllers\Api\V1\AdminDevApiController;
use App\Http\Controllers\Api\V1\AdminTaxonomyApiController;
use App\Http\Controllers\Api\V1\AuthApiController;
use App\Http\Controllers\Api\V1\PublicContentApiController;
use Illuminate\Support\Facades\Route;

Route::prefix('v1')->group(function (): void {
    /*
    |--------------------------------------------------------------------------
    | 1. Authentication API (Laravel Sanctum)
    |--------------------------------------------------------------------------
    */
    Route::prefix('auth')->group(function (): void {
        Route::post('/login', [AuthApiController::class, 'login']);
        Route::middleware('auth:sanctum')->group(function (): void {
            Route::get('/me', [AuthApiController::class, 'me']);
            Route::post('/logout', [AuthApiController::class, 'logout']);
        });
    });

    /*
    |--------------------------------------------------------------------------
    | 2. Public / Domain Content API (สำหรับเว็บ React / Vue / Angular)
    |    ระบุโดเมนผ่าน Header X-Domain-Key, X-Domain-Code, X-Domain-Host หรือ ?domain=
    |--------------------------------------------------------------------------
    */
    Route::prefix('public')->middleware(['api.domain', 'throttle:120,1'])->group(function (): void {
        Route::get('/domain', [PublicContentApiController::class, 'domainInfo']);
        Route::get('/articles', [PublicContentApiController::class, 'articles']);
        Route::get('/articles/{slug}', [PublicContentApiController::class, 'showArticle']);
        Route::get('/categories', [PublicContentApiController::class, 'categories']);
        Route::get('/tags', [PublicContentApiController::class, 'tags']);
    });

    /*
    |--------------------------------------------------------------------------
    | 3. Admin Content API (admin_dev & admin_webmaster ภายใต้โดเมนที่มีสิทธิ์)
    |--------------------------------------------------------------------------
    */
    Route::prefix('admin/domains/{domain}')
        ->middleware(['auth:sanctum', 'role:admin_dev,admin_webmaster'])
        ->group(function (): void {
            Route::get('/articles', [AdminArticleApiController::class, 'index']);
            Route::post('/articles', [AdminArticleApiController::class, 'store']);
            Route::get('/articles/{article}', [AdminArticleApiController::class, 'show']);
            Route::match(['put', 'patch'], '/articles/{article}', [AdminArticleApiController::class, 'update']);
            Route::post('/articles/{article}/autosave', [AdminArticleApiController::class, 'autosave']);
            Route::post('/articles/{article}/duplicate', [AdminArticleApiController::class, 'duplicate']);
            Route::delete('/articles/{article}', [AdminArticleApiController::class, 'destroy']);
            Route::post('/articles/{id}/restore', [AdminArticleApiController::class, 'restore']);

            Route::get('/categories', [AdminTaxonomyApiController::class, 'categories']);
            Route::post('/categories', [AdminTaxonomyApiController::class, 'storeCategory']);
            Route::get('/tags', [AdminTaxonomyApiController::class, 'tags']);
            Route::post('/tags', [AdminTaxonomyApiController::class, 'storeTag']);
        });

    /*
    |--------------------------------------------------------------------------
    | 4. Admin Dev API (เฉพาะ admin_dev เท่านั้น)
    |--------------------------------------------------------------------------
    */
    Route::prefix('admin/dev')
        ->middleware(['auth:sanctum', 'role:admin_dev'])
        ->group(function (): void {
            Route::get('/domains', [AdminDevApiController::class, 'domains']);
            Route::post('/domains', [AdminDevApiController::class, 'storeDomain']);
            Route::patch('/domains/{domain}/toggle', [AdminDevApiController::class, 'toggleDomain']);
            Route::post('/users/{user}/permissions', [AdminDevApiController::class, 'syncUserPermissions']);
            Route::post('/articles/{article}/transfer', [AdminDevApiController::class, 'transferArticle']);
            Route::get('/transfer-logs', [AdminDevApiController::class, 'transferLogs']);
        });
});
