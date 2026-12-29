<?php

use App\Http\Controllers\Api\InquiryController;
use App\Http\Controllers\Api\V1\ContentController;
use App\Http\Controllers\Api\V1\InquiryController as WebInquiryController;
use App\Http\Middleware\VerifyInquiryToken;
use Illuminate\Support\Facades\Route;

// Receives inquiries from WordPress (CF7). Protected by a shared secret token in the X-Inquiry-Token header.
// Goes away once WordPress is switched off.
Route::post('/inquiries', [InquiryController::class, 'store'])
    ->middleware(VerifyInquiryToken::class);

// Public API for the new website.
Route::prefix('v1')->group(function () {
    Route::controller(ContentController::class)
        ->middleware(['throttle:web-content', 'cache.headers:public;max_age=300;etag'])
        ->group(function () {
            Route::get('/site', 'site');
            Route::get('/categories', 'categories');
            Route::get('/categories/{slug}', 'category');
            Route::get('/programs', 'programs');
            Route::get('/programs/{slug}', 'program');
            Route::get('/filters', 'filters');
            Route::get('/locations', 'locations');
            Route::get('/rental', 'rental');
            Route::get('/news', 'newsList');
            Route::get('/news/{slug}', 'news');
            Route::get('/pages/{slug}', 'page');
            Route::get('/faq', 'faq');
            Route::get('/team', 'team');
            Route::get('/testimonials', 'testimonials');
            Route::get('/sitemap', 'sitemap');
            Route::get('/redirects', 'redirects');
        });

    Route::post('/inquiries', [WebInquiryController::class, 'store'])->middleware('throttle:web-inquiries');
});
