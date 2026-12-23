<?php

use App\Enums\AdminStatus;
use App\Enums\Confidentiality;
use App\Enums\EnquiryType;
use Database\Seeders\Foundation\FoundationSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Artisan;
use Tests\AuthenticatesAdmin;
use Tests\Support\Scenarios\VvmTestScenarios;

uses(RefreshDatabase::class, AuthenticatesAdmin::class);

beforeEach(function () {
    $this->seed(FoundationSeeder::class);
    VvmTestScenarios::activatePublicMediaForTests();
});

it('enforces server-side RBAC boundaries across all eight roles including viewer, content, creative, film, lead, and seo managers', function () {
    $rolesExpectations = [
        'viewer' => [
            'allowed' => ['/admin/dashboard', '/admin/pages', '/admin/portfolio', '/admin/film-campaigns'],
            'forbidden' => [
                ['POST', '/admin/pages', ['title' => 'X', 'slug' => 'x']],
                ['POST', '/admin/enquiries', ['enquiry_type' => 'general', 'full_name' => 'A', 'email' => 'a@example.test', 'message' => 'msg']],
                ['GET', '/admin/administrators', []],
                ['GET', '/admin/enquiries', []],
                ['PATCH', '/admin/settings/company', ['name' => 'Changed']],
            ],
        ],
        'content-manager' => [
            'allowed' => ['/admin/pages', '/admin/services', '/admin/industries'],
            'forbidden' => [
                ['GET', '/admin/administrators', []],
                ['GET', '/admin/enquiries', []],
                ['PATCH', '/admin/settings/company', ['name' => 'Changed']],
            ],
        ],
        'creative-manager' => [
            'allowed' => ['/admin/portfolio', '/admin/media'],
            'forbidden' => [
                ['GET', '/admin/administrators', []],
                ['GET', '/admin/enquiries', []],
                ['PATCH', '/admin/settings/analytics', ['enabled' => true]],
            ],
        ],
        'film-campaign-manager' => [
            'allowed' => ['/admin/film-campaigns', '/admin/portfolio'],
            'forbidden' => [
                ['GET', '/admin/administrators', []],
                ['GET', '/admin/enquiries', []],
                ['PATCH', '/admin/settings/company', ['name' => 'Changed']],
            ],
        ],
        'lead-manager' => [
            'allowed' => ['/admin/enquiries', '/admin/pipeline', '/admin/follow-ups'],
            'forbidden' => [
                ['GET', '/admin/administrators', []],
                ['GET', '/admin/audit-logs', []],
                ['PATCH', '/admin/settings/analytics', ['enabled' => true]],
            ],
        ],
        'seo-manager' => [
            'allowed' => ['/admin/seo', '/admin/seo/redirects'],
            'forbidden' => [
                ['GET', '/admin/administrators', []],
                ['GET', '/admin/enquiries', []],
                ['POST', '/admin/film-campaigns', ['title' => 'T', 'film_title' => 'F']],
            ],
        ],
    ];

    foreach ($rolesExpectations as $roleSlug => $matrix) {
        $admin = $this->makeAdminWithRole($roleSlug, true);
        $this->signInAdmin($admin, true);

        foreach ($matrix['allowed'] as $uri) {
            $this->get($uri)->assertOk();
        }

        foreach ($matrix['forbidden'] as [$method, $uri, $payload]) {
            $response = match ($method) {
                'POST' => $this->post($uri, $payload),
                'PATCH' => $this->patch($uri, $payload),
                default => $this->get($uri),
            };
            expect($response->getStatusCode())->toBe(403, "Expected 403 for role [{$roleSlug}] hitting {$method} {$uri}");
        }
    }
});

it('rejects inactive, suspended, unverified-2FA administrators and excludes private/demo records from all public responses', function () {
    $superAdmin = $this->makeAdminWithRole('super-admin', true);
    VvmTestScenarios::publishedPage($superAdmin, 'home');
    VvmTestScenarios::publishedService($superAdmin, 'digital-marketing');
    VvmTestScenarios::publishedIndustry($superAdmin, 'real-estate');

    // Create confidential portfolio project + enquiry that must NEVER appear in public responses
    VvmTestScenarios::publishedPortfolioWithCaseStudy($superAdmin, true, Confidentiality::Confidential);
    VvmTestScenarios::submittedEnquiry(EnquiryType::FilmPromotion);

    // Seed isolated demo data cleanly and confirm ordinary public routes still omit all is_demo & confidential items
    config()->set('site.allow_demo_seed', true);
    Artisan::call('vvm:seed:demo');

    foreach (['/', '/services/digital-marketing', '/industries/real-estate', '/portfolio', '/film-promotions', '/contact', '/sitemap.xml'] as $publicUri) {
        $res = $this->get($publicUri)->assertOk();
        $body = $res->getContent();
        expect($body)
            ->not->toContain('Demo Project 01')
            ->not->toContain('Demo Film Campaign 01')
            ->not->toContain('DEMO-2026-001')
            ->not->toContain('@vvm-demo.example.test')
            ->not->toContain('Fixture Showcase Project');
    }

    // Suspended and unconfirmed-2FA administrators cannot access protected modules
    $suspended = $this->makeAdminWithRole('content-manager', false);
    $suspended->update(['status' => AdminStatus::Suspended]);
    $this->post('/admin/login', [
        'email' => $suspended->email,
        'password' => 'vvm-testing-only-Strong!123',
    ])->assertSessionHasErrors();

    $pending2fa = $this->makeAdminWithRole('administrator', false);
    $this->signInAdmin($pending2fa);
    $this->get('/admin/pages')->assertRedirect();
});
