<?php

use App\Enums\ApprovalStatus;
use App\Enums\AssetStatus;
use App\Enums\MediaCollection;
use App\Enums\PublicationStatus;
use App\Enums\Visibility;
use App\Models\Client;
use App\Models\Enquiry;
use App\Models\MediaAsset;
use App\Models\Partner;
use App\Models\Role;
use App\Models\Testimonial;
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

function makePngForMediaTest(string $name = 'sample.png'): UploadedFile
{
    $img = imagecreatetruecolor(80, 60);
    imagefilledrectangle($img, 0, 0, 80, 60, imagecolorallocate($img, 14, 14, 14));
    $tmp = tempnam(sys_get_temp_dir(), 'vvm_m_');
    imagepng($img, $tmp);
    imagedestroy($img);

    return new UploadedFile($tmp, $name, 'image/png', null, true);
}

it('blocks dangerous uploads (SVG, PHP, double extensions, MIME spoofing) and enforces referenced asset deletion guard', function () {
    $super = $this->makeAdminWithRole('super-admin');
    $media = app(MediaService::class);

    $svg = UploadedFile::fake()->createWithContent('icon.svg', '<svg xmlns="http://www.w3.org/2000/svg"><script>alert(1)</script></svg>');
    expect(fn () => $media->upload($svg, $super))->toThrow(ValidationException::class);

    $php = UploadedFile::fake()->createWithContent('shell.php', '<?php system($_GET["c"]); ?>');
    expect(fn () => $media->upload($php, $super))->toThrow(ValidationException::class);

    $doubleExt = UploadedFile::fake()->createWithContent('shell.php.png', 'not-a-real-png');
    expect(fn () => $media->upload($doubleExt, $super))->toThrow(ValidationException::class);

    // Referenced asset deletion must be rejected!
    $asset = $media->upload(makePngForMediaTest('attached.png'), $super, ['visibility' => Visibility::Private->value]);
    $enquiry = Enquiry::factory()->create();
    $media->syncAssignments($enquiry, MediaCollection::Document, [['media_asset_id' => $asset->id]], $super);

    $this->signInAdmin($super);
    $this->delete("/admin/media/{$asset->id}")->assertSessionHasErrors('asset');
    expect(MediaAsset::find($asset->id))->not->toBeNull();
});

it('enforces parent confidentiality on private media and revokes public physical files immediately when switched to private', function () {
    $super = $this->makeAdminWithRole('super-admin');
    $mediaOnlyAdmin = $this->makeAdminWithRole('creative-manager');
    // Ensure creative-manager has media.view but NOT enquiries.view.
    $cmRole = Role::where('slug', 'creative-manager')->firstOrFail();
    $cmRole->permissions()->detach(
        $cmRole->permissions()->where('key', 'enquiries.view')->pluck('permissions.id')->all()
    );

    $media = app(MediaService::class);

    // 1. Private CRM enquiry attachment -> creative-manager with media.view MUST receive 403!
    $privateBrief = $media->upload(makePngForMediaTest('client-nda.png'), $super, ['visibility' => Visibility::Private->value]);
    $enquiry = Enquiry::factory()->create();
    $media->syncAssignments($enquiry, MediaCollection::Document, [['media_asset_id' => $privateBrief->id]], $super);

    // Guest cannot access file route.
    $this->get("/admin/media/{$privateBrief->id}/file")->assertRedirect('/admin/login');

    // Admin with media.view ONLY (no enquiries.view) MUST be forbidden!
    $this->signInAdmin($mediaOnlyAdmin);
    $this->get("/admin/media/{$privateBrief->id}/file")->assertForbidden();
    $this->get("/admin/media/{$privateBrief->id}")->assertForbidden();

    // Super admin with enquiries.view CAN download it cleanly.
    $this->signInAdmin($super);
    $this->get("/admin/media/{$privateBrief->id}/file")->assertOk();

    // 2. Public asset switched to Private immediately deletes physical public_delivery copy!
    $publicAsset = $media->upload(makePngForMediaTest('hero-public.png'), $super, ['visibility' => Visibility::Public->value]);
    expect($publicAsset->getFirstMedia('public_delivery'))->not->toBeNull()
        ->and($publicAsset->publicUrl('hero'))->not->toBeNull();

    $media->setVisibility($publicAsset, Visibility::Private, $super);
    $publicAsset->refresh();
    expect($publicAsset->getFirstMedia('public_delivery'))->toBeNull()
        ->and($publicAsset->publicUrl())->toBeNull()
        ->and(app(PublicContentResolver::class)->resolveMediaDescriptor($publicAsset))->toBeNull();
});

it('immediately enforces live privacy overrides across social proof and guarantees zero private fields in public serialization', function () {
    $super = $this->makeAdminWithRole('super-admin');
    $media = app(MediaService::class);
    $publisher = app(PublicationService::class);
    $resolver = app(PublicContentResolver::class);

    $logoAsset = $media->upload(makePngForMediaTest('logo.png'), $super, ['visibility' => Visibility::Public->value]);

    // Client with approved logo -> visible -> withdraw approval -> immediately excluded!
    $client = Client::create([
        'name' => 'Approved Brand Co',
        'slug' => 'approved-brand-co',
        'is_public' => true,
        'logo_publication_approved_at' => now()->subDay(),
        'status' => 'active',
    ]);
    $media->syncAssignments($client, MediaCollection::Logo, [['media_asset_id' => $logoAsset->id]], $super);

    // Partner with approved logo -> visible -> archive media -> logo omitted!
    $partner = Partner::create([
        'name' => 'Cinema Partner',
        'slug' => 'cinema-partner',
        'partner_type' => 'distribution',
        'is_public' => true,
        'logo_publication_approved_at' => now()->subDay(),
        'status' => 'active',
    ]);

    // Approved & published testimonial -> visible -> withdraw consent -> immediately excluded!
    $testimonial = Testimonial::create([
        'client_id' => $client->id,
        'author_name' => 'Rohan Director',
        'organization_name' => 'Approved Brand Co',
        'testimonial' => 'Outstanding theatrical campaign execution.',
        'approval_status' => ApprovalStatus::Approved,
        'publication_permission_at' => now()->subDay(),
        'status' => PublicationStatus::Draft,
    ]);
    $publisher->publish($testimonial, $super, null, true);

    $social = $resolver->resolveSocialProof();
    expect($social['clients'])->toHaveCount(1)
        ->and($social['partners'])->toHaveCount(1)
        ->and($social['testimonials'])->toHaveCount(1);

    // Serialize entire public output and confirm zero internal/private keys appear!
    $serialized = json_encode($social);
    expect($serialized)
        ->not->toContain('two_factor')
        ->not->toContain('created_by_admin_id')
        ->not->toContain('storage_path')
        ->not->toContain('password');

    // Withdraw client logo approval, partner approval, testimonial consent, and archive logo asset!
    $client->update(['is_public' => false, 'logo_publication_approved_at' => null]);
    $partner->update(['is_public' => false, 'logo_publication_approved_at' => null]);
    $testimonial->update(['approval_status' => ApprovalStatus::Rejected, 'publication_permission_at' => null]);
    $media->setAssetStatus($logoAsset, AssetStatus::Archived, $super);

    $after = $resolver->resolveSocialProof();
    expect($after['clients'])->toBeEmpty()
        ->and($after['partners'])->toBeEmpty()
        ->and($after['testimonials'])->toBeEmpty()
        ->and($resolver->resolveMediaDescriptor($logoAsset->fresh()))->toBeNull();
});
