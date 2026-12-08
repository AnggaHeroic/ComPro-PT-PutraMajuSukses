<?php

use App\Http\Controllers\Admin\ActivityLogController;
use App\Http\Controllers\Admin\BusinessActivityController;
use App\Http\Controllers\Admin\DashboardController;
use App\Http\Controllers\Admin\GalleryController;
use App\Http\Controllers\Admin\PageContentController;
use App\Http\Controllers\Admin\ServiceCategoryController;
use App\Http\Controllers\Admin\SessionActivityController;
use Illuminate\Support\Facades\Route;

// Dipanggil pewaktu tidak aktif di browser; sengaja di luar admin.idle agar sesi yang sudah lewat batas tetap tercatat keluar otomatis.
Route::post('/admin/idle-logout', [SessionActivityController::class, 'idleLogout'])
    ->middleware('auth')
    ->name('admin.idle-logout');

Route::middleware(['auth', 'admin.idle'])
    ->prefix('admin')
    ->name('admin.')
    ->group(function () {
        Route::get('/', [DashboardController::class, 'index'])
            ->name('dashboard');

        Route::post('/keep-alive', [SessionActivityController::class, 'keepAlive'])->name('keep-alive');
        Route::post('/idle-warning', [SessionActivityController::class, 'idleWarning'])->name('idle-warning');

        // Harus sebelum resource: "reorder" bukan id.
        Route::put('categories/reorder', [ServiceCategoryController::class, 'reorder'])->name('categories.reorder');
        Route::put('activities/reorder', [BusinessActivityController::class, 'reorder'])->name('activities.reorder');

        Route::resource('categories', ServiceCategoryController::class)
            ->parameters(['categories' => 'category'])
            ->except(['show']);

        Route::resource('activities', BusinessActivityController::class)
            ->parameters(['activities' => 'activity'])
            ->except(['show']);

        Route::controller(GalleryController::class)
            ->prefix('gallery')
            ->name('gallery.')
            ->scopeBindings()
            ->group(function () {
                Route::get('/', 'index')->name('index');
                Route::get('/{activity}', 'show')->name('show');
                Route::post('/{activity}/images', 'store')->name('store');
                Route::put('/{activity}/order', 'reorder')->name('reorder');
                Route::patch('/{activity}/images/{image}', 'update')->name('update');
                Route::delete('/{activity}/images/{image}', 'destroy')->name('destroy');
            });

        Route::controller(PageContentController::class)
            ->prefix('pages')
            ->name('pages.')
            ->group(function () {
                Route::get('/', 'index')->name('index');
                Route::get('/{page}', 'edit')->name('edit');
                Route::put('/{page}', 'update')->name('update');
                Route::delete('/{page}', 'reset')->name('reset');
                Route::post('/{page}/default', 'setDefault')->name('default.set');
                Route::delete('/{page}/default', 'clearDefault')->name('default.clear');
                Route::post('/{page}/preview/{section}', 'preview')->name('preview');
            });

        Route::get('/activity-log', [ActivityLogController::class, 'index'])->name('activity-log.index');

    });
