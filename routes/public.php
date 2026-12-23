<?php

use App\Http\Controllers\Public\AboutController;
use App\Http\Controllers\Public\ContactPublicController;
use App\Http\Controllers\Public\CustomPagePublicController;
use App\Http\Controllers\Public\DesignSystemShowcaseController;
use App\Http\Controllers\Public\FilmPromotionsPublicController;
use App\Http\Controllers\Public\HomeController;
use App\Http\Controllers\Public\IndustryPublicController;
use App\Http\Controllers\Public\LegalPublicController;
use App\Http\Controllers\Public\PortfolioPublicController;
use App\Http\Controllers\Public\PublicEnquiryController;
use App\Http\Controllers\Public\RobotsTxtController;
use App\Http\Controllers\Public\ServicePublicController;
use App\Http\Controllers\Public\SitemapController;
use App\Http\Middleware\EnsureDevelopmentShowcaseEnabled;
use Illuminate\Support\Facades\Route;

Route::get('/', HomeController::class)->name('home');
Route::get('/about', AboutController::class)->name('about');

Route::get('/services', [ServicePublicController::class, 'index'])->name('services.index');
Route::get('/services/{slug}', [ServicePublicController::class, 'show'])
    ->where('slug', '[a-z0-9-]+')
    ->name('services.show');

Route::get('/industries', [IndustryPublicController::class, 'index'])->name('industries.index');
Route::get('/industries/{slug}', [IndustryPublicController::class, 'show'])
    ->where('slug', '[a-z0-9-]+')
    ->name('industries.show');

Route::get('/portfolio', [PortfolioPublicController::class, 'index'])->name('portfolio.index');
Route::get('/portfolio/{slug}', [PortfolioPublicController::class, 'show'])
    ->where('slug', '[a-z0-9-]+')
    ->name('portfolio.show');

Route::get('/film-promotions', FilmPromotionsPublicController::class)->name('film-promotions');

Route::get('/contact', [ContactPublicController::class, 'show'])->name('contact.show');
Route::get('/contact/thank-you', [ContactPublicController::class, 'thankYou'])->name('contact.thank-you');
Route::get('/enquiries', fn () => redirect('/contact', 301))->name('enquiries.redirect');
Route::post('/enquiries', [PublicEnquiryController::class, 'store'])
    ->middleware('throttle:public-enquiry')
    ->name('enquiries.store');

Route::get('/privacy-policy', [LegalPublicController::class, 'privacyPolicy'])->name('privacy-policy');
Route::get('/terms-and-conditions', [LegalPublicController::class, 'termsAndConditions'])->name('terms-and-conditions');
Route::get('/pages/{slug}', [CustomPagePublicController::class, 'show'])
    ->where('slug', '[a-z0-9-]+')
    ->name('pages.show');

Route::get('/sitemap.xml', SitemapController::class)->name('sitemap');
Route::get('/robots.txt', RobotsTxtController::class)->name('robots');

Route::get('/dev/design-system', DesignSystemShowcaseController::class)
    ->middleware(EnsureDevelopmentShowcaseEnabled::class)
    ->name('dev.design-system');
