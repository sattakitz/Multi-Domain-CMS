<?php

use App\Http\Controllers\Web\ArticleController;
use App\Http\Controllers\Web\ArticleTransferController;
use App\Http\Controllers\Web\AuthController;
use App\Http\Controllers\Web\CategoryController;
use App\Http\Controllers\Web\DashboardController;
use App\Http\Controllers\Web\DevDomainController;
use App\Http\Controllers\Web\DomainSelectionController;
use App\Http\Controllers\Web\TagController;
use Illuminate\Support\Facades\Route;

Route::get('/', fn () => redirect()->route('login'));

Route::middleware('guest')->group(function (): void {
    Route::get('/login', [AuthController::class, 'showLoginForm'])->name('login');
    Route::post('/login', [AuthController::class, 'login'])->name('login.attempt');
});

Route::middleware('auth')->group(function (): void {
    Route::post('/logout', [AuthController::class, 'logout'])->name('logout');

    // หน้าเลือกโดเมนก่อนเริ่มทำงาน
    Route::get('/select-domain', [DomainSelectionController::class, 'index'])->name('admin.domains.select');
    Route::post('/select-domain/{domain}', [DomainSelectionController::class, 'choose'])->name('admin.domains.choose');

    // พื้นที่จัดการเนื้อหา (ต้องเลือกโดเมนก่อนเสมอ)
    Route::prefix('admin')->name('admin.')->middleware(['role:admin_dev,admin_webmaster', 'domain.selected'])->group(function (): void {
        Route::get('/dashboard', [DashboardController::class, 'index'])->name('dashboard');

        // บทความ
        Route::get('/articles', [ArticleController::class, 'index'])->name('articles.index');
        Route::get('/articles/create', [ArticleController::class, 'create'])->name('articles.create');
        Route::post('/articles', [ArticleController::class, 'store'])->name('articles.store');
        Route::get('/articles/{article}/edit', [ArticleController::class, 'edit'])->name('articles.edit');
        Route::put('/articles/{article}', [ArticleController::class, 'update'])->name('articles.update');
        Route::post('/articles/{article}/autosave', [ArticleController::class, 'autosave'])->name('articles.autosave');
        Route::get('/articles/{article}/preview', [ArticleController::class, 'preview'])->name('articles.preview');
        Route::post('/articles/{article}/duplicate', [ArticleController::class, 'duplicate'])->name('articles.duplicate');
        Route::post('/articles/{article}/revisions/{revision}/restore', [ArticleController::class, 'restoreRevision'])->name('articles.revisions.restore');
        Route::delete('/articles/{article}', [ArticleController::class, 'destroy'])->name('articles.destroy');
        Route::post('/articles/{id}/restore', [ArticleController::class, 'restore'])->name('articles.restore');
        Route::delete('/articles/{id}/force-delete', [ArticleController::class, 'forceDelete'])->name('articles.force-delete');

        // หมวดหมู่ (+ Quick Store ในหน้าเขียนบทความ)
        Route::get('/categories', [CategoryController::class, 'index'])->name('categories.index');
        Route::post('/categories', [CategoryController::class, 'store'])->name('categories.store');
        Route::post('/categories/quick', [CategoryController::class, 'quickStore'])->name('categories.quick-store');
        Route::put('/categories/{category}', [CategoryController::class, 'update'])->name('categories.update');
        Route::delete('/categories/{category}', [CategoryController::class, 'destroy'])->name('categories.destroy');

        // แท็ก (+ Quick Store ในหน้าเขียนบทความ)
        Route::get('/tags', [TagController::class, 'index'])->name('tags.index');
        Route::post('/tags', [TagController::class, 'store'])->name('tags.store');
        Route::post('/tags/quick', [TagController::class, 'quickStore'])->name('tags.quick-store');
        Route::delete('/tags/{tag}', [TagController::class, 'destroy'])->name('tags.destroy');
    });

    // พื้นที่เฉพาะ admin_dev เท่านั้น (ไม่ต้องบังคับเลือกโดเมนก่อนก็ได้)
    Route::prefix('admin/dev')->name('admin.dev.')->middleware(['role:admin_dev'])->group(function (): void {
        Route::get('/domains', [DevDomainController::class, 'index'])->name('domains.index');
        Route::post('/domains', [DevDomainController::class, 'store'])->name('domains.store');
        Route::put('/domains/{domain}', [DevDomainController::class, 'update'])->name('domains.update');
        Route::patch('/domains/{domain}/toggle', [DevDomainController::class, 'toggle'])->name('domains.toggle');
        Route::post('/domains/{domain}/regenerate-key', [DevDomainController::class, 'regenerateKey'])->name('domains.regenerate-key');
        Route::delete('/domains/{domain}', [DevDomainController::class, 'destroy'])->name('domains.destroy');
        Route::post('/users/{user}/permissions', [DevDomainController::class, 'syncUserPermissions'])->name('users.permissions');

        // โอนย้ายบทความข้ามโดเมน
        Route::get('/transfer', [ArticleTransferController::class, 'index'])->name('transfer.index');
        Route::post('/transfer', [ArticleTransferController::class, 'transfer'])->name('transfer.execute');
        Route::get('/domains/{domain}/taxonomy', [ArticleTransferController::class, 'domainTaxonomy'])->name('domains.taxonomy');
    });
});
