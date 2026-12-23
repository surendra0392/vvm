<?php

use Illuminate\Support\Facades\Route;
use Inertia\Testing\AssertableInertia as Assert;

it('renders the public home through Inertia with explicit public props', function () {
    $this->get(route('public.home'))->assertOk()
        ->assertSee('noindex, nofollow')
        ->assertInertia(fn (Assert $page) => $page
            ->component('public/home')
            ->where('email', 'info@visualvibemedia.in')
            ->where('seo.canonical', 'https://visualvibemedia.in/')
            ->where('tagline', 'We Create. We Connect. We Make Brands Visible.')
            ->missing('auth')
            ->missing('sidebarOpen'));
});

it('excludes the reserved admin paths from indexing', function (string $path) {
    $response = $this->get($path)->assertHeader('X-Robots-Tag', 'noindex, nofollow');
    match ($path) {
        '/admin/login' => $response->assertOk(),
        '/admin/missing' => $response->assertNotFound(),
        default => $response->assertRedirect('/admin/login'),
    };
})->with(['/admin', '/admin/login', '/admin/dashboard', '/admin/missing']);

it('does not expose starter membership or unpublished routes', function (string $path) {
    $this->get($path)->assertNotFound();
    $this->postJson($path)->assertNotFound();
})->with([
    '/login', '/register', '/forgot-password', '/reset-password', '/dashboard',
    '/settings/profile', '/user/confirm-password', '/two-factor-challenge', '/_inertia/devtools/entries',
]);

it('returns 404 for unpublished draft legal pages and rejects POST requests', function (string $path) {
    $this->get($path)->assertNotFound();
    $this->postJson($path)->assertMethodNotAllowed();
})->with(['/privacy-policy', '/terms-and-conditions']);

it('keeps authentication routes scoped to the administrator namespace', function () {
    $routes = collect(Route::getRoutes()->getRoutes())->filter(fn ($route) => str_starts_with($route->getName() ?? '', 'admin.'));

    expect($routes)->not->toBeEmpty()
        ->and($routes->every(fn ($route) => $route->uri() === 'admin' || str_starts_with($route->uri(), 'admin/')))->toBeTrue()
        ->and(Route::has('login'))->toBeFalse()
        ->and(Route::has('register'))->toBeFalse();
});

it('serves a branded 404 and rejects an untrusted host when enabled', function () {
    $this->get('/missing')->assertNotFound()->assertSee('Page not found');

    app()->instance('env', 'production');
    $this->get('http://untrusted.example/')->assertBadRequest();
});
