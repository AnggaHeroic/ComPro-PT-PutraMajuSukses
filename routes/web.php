<?php

use App\Http\Controllers\Web\PageController;
use App\Http\Controllers\Web\ServiceController;
use App\Http\Controllers\Web\SitemapController;
use Illuminate\Support\Facades\Route;

Route::get('/', [PageController::class, 'home'])
    ->name('home');

Route::get('/tentang-kami', [PageController::class, 'about'])
    ->name('about');

Route::get('/layanan-jasa', [ServiceController::class, 'index'])
    ->name('services');

Route::get('/layanan-jasa/{category}', [ServiceController::class, 'category'])
    ->name('services.category');

Route::get('/layanan-jasa/{category}/{activity}', [ServiceController::class, 'detail'])
    ->name('services.detail');

Route::get('/kontak-kami', [PageController::class, 'contact'])
    ->name('contact');

Route::get('/sitemap.xml', [SitemapController::class, 'index'])
    ->name('sitemap');

Route::get('/robots.txt', [SitemapController::class, 'robots'])
    ->name('robots');

require __DIR__.'/auth.php';
require __DIR__.'/admin.php';

// Tanpa rute fallback, URL yang tidak cocok dengan rute mana pun dijawab 404 tanpa middleware web
// (tanpa sesi), sehingga tombol "Kembali ke Dashboard Admin" tidak muncul bagi admin di halaman itu.
Route::any('{path}', fn () => abort(404))->where('path', '.*')->fallback();
