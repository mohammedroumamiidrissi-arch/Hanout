<?php

use App\Http\Controllers\Web\SeoController;
use Illuminate\Support\Facades\Route;

/*
|--------------------------------------------------------------------------
| Web Routes
|--------------------------------------------------------------------------
*/

// SEO endpoints — must be before the SPA catch-all.
Route::get('/robots.txt', [SeoController::class, 'robots']);
Route::get('/sitemap.xml', [SeoController::class, 'sitemap']);

// SPA entry — all non-API requests fall through to the Vue app.
Route::get('/{any?}', fn () => view('app'))
    ->where('any', '^(?!api).*$');
