<?php

use App\Enums\Confidentiality;
use App\Enums\LeadStatus;
use App\Enums\MediaCollection;
use App\Enums\PublicationStatus;
use App\Enums\Visibility;
use App\Models\Client;
use App\Models\Enquiry;
use App\Models\Faq;
use App\Models\FilmCampaign;
use App\Models\Industry;
use App\Models\MediaAsset;
use App\Models\PortfolioProject;
use App\Models\Service;
use App\Services\Crm\EnquiryDomainService;
use App\Services\Crm\PublicEnquirySubmissionService;
use App\Services\Editorial\EditorialReviewService;
use App\Services\Editorial\PublicationService;
use App\Services\Media\MediaService;
use App\Services\PublicContent\PublicContentResolver;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\ValidationException;
use Tests\AuthenticatesAdmin;

uses(RefreshDatabase::class, AuthenticatesAdmin::class);

beforeEach(function () {
    $this->seed(DatabaseSeeder::class);
    Storage::fake('local');
    Storage::fake('public');
});

function createValidPngUpload(string $filename = 'brand-sample.png'): UploadedFile
{
    $img = imagecreatetruecolor(120, 80);
    $gold = imagecolorallocate($img, 217, 185, 120);
    imagefilledrectangle($img, 0, 0, 120, 80, $gold);
    $tmp = tempnam(sys_get_temp_dir(), 'vvm_png_');
    imagepng($img, $tmp);
    imagedestroy($img);

    return new UploadedFile($tmp, $filename, 'image/png', null, true);
}

it('executes Workflow A (Service draft -> media/industries/FAQs -> review -> approve -> publish -> draft isolation & /film-promotions)', function () {
    $editor = $this->makeAdminWithRole('content-manager');
    $approver = $this->makeAdminWithRole('super-admin');

    $service = Service::where('slug', 'digital-marketing')->firstOrFail();
    $industry = Industry::where('slug', 'consumer-brands')->firstOrFail();
    $faq = Faq::create(['question' => 'How do retainers work?', 'answer' => '<p>Monthly transparent retainers.</p>', 'status' => PublicationStatus::Draft]);
    $publisher = app(PublicationService::class);
    $publisher->publish($faq, $approver, null, true);
    $publisher->publish($industry, $approver, null, true);

    $asset = app(MediaService::class)->upload(createValidPngUpload('dm-hero.png'), $editor, [
        'title' => 'Digital Marketing Hero',
        'visibility' => Visibility::Public->value,
    ]);

    $this->signInAdmin($editor);
    $this->patch("/admin/services/{$service->id}", [
        'name' => $service->name,
        'slug' => $service->slug,
        'short_description' => 'Live Published Short Description',
        'description' => '<p>Approved service methodology.</p>',
        'lock_version' => $service->lock_version,
    ])->assertRedirect();

    $this->post("/admin/services/{$service->id}/industries", ['industry_ids' => [$industry->id]])->assertRedirect();
    $this->post("/admin/services/{$service->id}/faqs", ['faq_ids' => [$faq->id]])->assertRedirect();
    $this->post("/admin/media/assign/service/{$service->id}", [
        'collection_key' => 'hero',
        'items' => [['media_asset_id' => $asset->id]],
    ])->assertRedirect();

    $reviews = app(EditorialReviewService::class);
    $review = $reviews->submitForReview($service->fresh(), $editor, 'Ready for review');
    $reviews->approve($review, $approver, 'Approved');
    $publisher->publish($service->fresh(), $approver, $review->revision);

    // Edit new working draft AFTER publish -> live public service MUST remain unchanged!
    $service->fresh()->update(['short_description' => 'Unpublished Next Quarter Copy']);

    $resolver = app(PublicContentResolver::class);
    $resolved = $resolver->resolveService('digital-marketing');
    expect($resolved)->not->toBeNull()
        ->and($resolved['short_description'])->toBe('Live Published Short Description')
        ->and($resolved['faqs'])->toHaveCount(1)
        ->and($resolved['industries'])->toHaveCount(1)
        ->and($resolved['media']['hero'])->toHaveCount(1);

    // Confirm Film & Entertainment Promotions resolves canonically to /film-promotions
    $filmService = Service::where('slug', 'film-entertainment-promotions')->firstOrFail();
    $publisher->publish($filmService, $approver, null, true);
    $filmResolved = $resolver->resolveService('film-entertainment-promotions');
    expect($filmResolved['canonical_path'])->toBe('/film-promotions')
        ->and($filmResolved['redirect_to'])->toBe('/film-promotions');
});

it('executes Workflow B (Portfolio private client -> case study -> verified metric -> publish -> withdraw approval)', function () {
    $super = $this->makeAdminWithRole('super-admin');
    $this->signInAdmin($super);

    $client = Client::create([
        'name' => 'Studio North',
        'slug' => 'studio-north',
        'is_public' => false,
        'status' => 'active',
    ]);

    $this->post('/admin/portfolio', [
        'title' => 'Studio North Brand Relaunch',
        'client_id' => $client->id,
        'project_type' => 'branding',
        'short_description' => 'Full identity and launch campaign.',
        'confidentiality_level' => Confidentiality::Public->value,
        'is_demo' => false,
    ])->assertRedirect();

    $project = PortfolioProject::where('slug', 'studio-north-brand-relaunch')->firstOrFail();

    $this->post("/admin/portfolio/{$project->id}/case-study", [
        'challenge' => '<p>Modernizing brand perception.</p>',
        'outcomes' => '<p>Strong regional awareness.</p>',
    ])->assertRedirect();

    $this->post("/admin/portfolio/{$project->id}/metrics", [
        'label' => 'Organic Reach Growth',
        'display_value' => '180%',
        'is_public' => true,
    ])->assertRedirect();

    $metric = $project->metrics()->firstOrFail();
    $this->post("/admin/portfolio/{$project->id}/metrics/{$metric->id}/verify")->assertRedirect();

    $publisher = app(PublicationService::class);
    $publisher->publish($project->fresh(), $super, null, true);
    $publisher->publish($project->caseStudy->fresh(), $super, null, true);

    $resolver = app(PublicContentResolver::class);
    $publicProj = $resolver->resolvePortfolioProject($project->slug);
    expect($publicProj)->not->toBeNull()
        ->and($publicProj['metrics'])->toHaveCount(1)
        ->and($publicProj['case_study'])->not->toBeNull()
        ->and($publicProj['client_name'])->toBeNull(); // Private client name must NOT leak!

    // Withdraw public confidentiality -> immediate live public removal!
    $project->update(['confidentiality_level' => Confidentiality::Confidential]);
    expect($resolver->resolvePortfolioProject($project->slug))->toBeNull();
});

it('executes Workflow C (Film Campaign stages & operational independence from public presentation)', function () {
    $super = $this->makeAdminWithRole('super-admin');
    $this->signInAdmin($super);

    $this->post('/admin/film-campaigns', [
        'title' => 'Monsoon Premiere Campaign',
        'film_title' => 'Monsoon Premiere',
        'production_house' => 'Deccan Films',
        'campaign_status' => 'in_progress',
    ])->assertRedirect();

    $campaign = FilmCampaign::where('slug', 'monsoon-premiere-campaign')->firstOrFail();
    expect($campaign->stages()->count())->toBe(3);

    $campaign->update([
        'campaign_overview' => '<p>Theatrical promotional roll-out.</p>',
        'distribution_notes' => 'CONFIDENTIAL: Internal distributor budget split INR 45L.',
    ]);

    $campaign->activities()->create([
        'film_campaign_stage_id' => $campaign->stages()->first()->id,
        'activity_type' => 'trailer_promotion',
        'title' => 'Public Trailer Launch Event',
        'status' => 'completed',
        'is_public' => true,
    ]);
    $campaign->activities()->create([
        'film_campaign_stage_id' => $campaign->stages()->first()->id,
        'activity_type' => 'press_meet',
        'title' => 'PRIVATE INTERNAL NEGOTIATION',
        'status' => 'planned',
        'is_public' => false,
    ]);

    app(PublicationService::class)->publish($campaign->fresh(), $super, null, true);

    // Mutate operational status & private notes -> must never affect public presentation or leak!
    $campaign->update(['campaign_status' => 'completed', 'distribution_notes' => 'TOP SECRET CONTRACT']);

    $publicList = app(PublicContentResolver::class)->resolveFilmCampaigns();
    $json = json_encode($publicList);
    expect($publicList)->toHaveCount(1)
        ->and($publicList[0]['public_activities'])->toHaveCount(1)
        ->and($json)->not->toContain('CONFIDENTIAL')
        ->and($json)->not->toContain('TOP SECRET CONTRACT')
        ->and($json)->not->toContain('PRIVATE INTERNAL NEGOTIATION');
});

it('executes Workflow D (Public submission -> CRM lifecycle -> idempotent private client & draft campaign conversion -> safe CSV export)', function () {
    $super = $this->makeAdminWithRole('super-admin');
    $leadMgr = $this->makeAdminWithRole('lead-manager');
    $service = Service::where('slug', 'film-entertainment-promotions')->firstOrFail();
    $service->update(['status' => PublicationStatus::Published, 'published_at' => now()->subDay()]);

    // 1. Reusable public enquiry submission service creates safe receipt DTO & server-controlled status.
    $submitter = app(PublicEnquirySubmissionService::class);
    $receipt = $submitter->submit([
        'enquiry_type' => 'film_promotion',
        'full_name' => '=CMD("calc") Aarav Producer',
        'email' => 'aarav@example.test',
        'company_name' => '+Malicious Formula Studios',
        'service_id' => $service->id,
        'message' => 'Looking for full theatrical release marketing.',
        'privacy_consent' => true,
        'consent_version' => '2026-v1',
    ]);

    expect($receipt['status'])->toBe(LeadStatus::New->value)
        ->and($receipt['enquiry_reference'])->toStartWith('VVM-');

    $enquiry = Enquiry::where('enquiry_reference', $receipt['enquiry_reference'])->firstOrFail();

    // Duplicate protection rejects identical rapid resubmission!
    expect(fn () => $submitter->submit([
        'enquiry_type' => 'film_promotion',
        'full_name' => '=CMD("calc") Aarav Producer',
        'email' => 'aarav@example.test',
        'message' => 'Looking for full theatrical release marketing.',
        'privacy_consent' => true,
        'consent_version' => '2026-v1',
    ]))->toThrow(ValidationException::class);

    // 2. CRM lifecycle via HTTP routes.
    $this->signInAdmin($super);
    $this->patch("/admin/enquiries/{$enquiry->id}/assign", ['assigned_admin_id' => $leadMgr->id])->assertRedirect();
    $this->post("/admin/enquiries/{$enquiry->id}/communications", [
        'channel' => 'phone',
        'direction' => 'outbound',
        'summary' => 'Discovery call completed.',
    ])->assertRedirect();
    $this->post("/admin/enquiries/{$enquiry->id}/follow-ups", [
        'title' => 'Send launch deck',
        'due_at' => now()->addDays(2)->format('Y-m-d\TH:i'),
    ])->assertRedirect();
    $this->post("/admin/enquiries/{$enquiry->id}/proposals", [
        'title' => 'Film Launch Retainer',
        'amount' => 450000,
        'currency' => 'INR',
        'status' => 'sent',
    ])->assertRedirect();
    $this->patch("/admin/enquiries/{$enquiry->id}/status", ['status' => 'won', 'remarks' => 'Signed'])->assertRedirect();

    // 3. Idempotent conversion to PRIVATE client + DRAFT film campaign!
    $crm = app(EnquiryDomainService::class);
    $conv1 = $crm->convert($enquiry->fresh(), ['create_film_campaign' => true, 'film_title' => 'Silver Screen 2026'], $super);
    $conv2 = $crm->convert($enquiry->fresh(), ['create_film_campaign' => true, 'film_title' => 'Silver Screen 2026'], $super);

    expect($conv1->id)->toBe($conv2->id)
        ->and($conv1->client->is_public)->toBeFalse()
        ->and($conv1->client->logo_publication_approved_at)->toBeNull()
        ->and($conv1->filmCampaign)->not->toBeNull()
        ->and($conv1->filmCampaign->publication_status)->toBe(PublicationStatus::Draft)
        ->and($conv1->filmCampaign->stages()->count())->toBe(3);

    // 4. CSV export neutralizes spreadsheet formula injection!
    $csvResponse = $this->get('/admin/enquiries/export');
    $csvResponse->assertOk();
    $csv = $csvResponse->getContent();
    expect($csv)->toContain("'=CMD")
        ->and($csv)->toContain("'+Malicious Formula Studios");
});

it('executes Workflow E (Media upload -> WebP derivatives -> publish -> versioned replacement preserving published & historical refs)', function () {
    $super = $this->makeAdminWithRole('super-admin');
    $media = app(MediaService::class);
    $publisher = app(PublicationService::class);
    $resolver = app(PublicContentResolver::class);

    $service = Service::where('slug', 'creative-designing-branding')->firstOrFail();

    // 1. Upload v1 image -> verify private original + WebP conversions generated!
    $assetV1 = $media->upload(createValidPngUpload('creative-v1.png'), $super, [
        'title' => 'Creative Hero v1',
        'visibility' => Visibility::Public->value,
    ]);
    $origMedia = $assetV1->getFirstMedia('original');
    expect($origMedia)->not->toBeNull()
        ->and($origMedia->hasGeneratedConversion('thumb'))->toBeTrue()
        ->and($origMedia->hasGeneratedConversion('card'))->toBeTrue()
        ->and($origMedia->hasGeneratedConversion('hero'))->toBeTrue();

    $media->syncAssignments($service, MediaCollection::Hero, [['media_asset_id' => $assetV1->id]], $super);
    $publisher->publish($service->fresh(), $super, null, true);

    // 2. Upload versioned replacement -> assign to new working draft without publishing yet!
    $assetV2 = $media->createReplacementAsset($assetV1, createValidPngUpload('creative-v2.png'), $super);
    expect($assetV2->id)->not->toBe($assetV1->id);

    $media->syncAssignments($service->fresh(), MediaCollection::Hero, [['media_asset_id' => $assetV2->id]], $super);

    // Existing live published service MUST still resolve v1!
    $liveBefore = $resolver->resolveService('creative-designing-branding');
    expect($liveBefore['media']['hero'][0]['id'])->toBe($assetV1->id);

    // Publish updated draft -> live now resolves v2 while historical revision retains v1!
    $publisher->publish($service->fresh(), $super, null, true);
    $liveAfter = $resolver->resolveService('creative-designing-branding');
    expect($liveAfter['media']['hero'][0]['id'])->toBe($assetV2->id)
        ->and(MediaAsset::find($assetV1->id))->not->toBeNull();
});
