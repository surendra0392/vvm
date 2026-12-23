<?php

use App\Models\ActivityLog;
use App\Models\Admin;
use App\Models\CaseStudy;
use App\Models\Client;
use App\Models\ContentRevision;
use App\Models\Enquiry;
use App\Models\EnquiryAssignmentHistory;
use App\Models\EnquiryCommunication;
use App\Models\EnquiryFollowUp;
use App\Models\EnquiryNote;
use App\Models\EnquiryStatusHistory;
use App\Models\Faq;
use App\Models\FaqAssignment;
use App\Models\FaqCategory;
use App\Models\FilmCampaign;
use App\Models\FilmCampaignActivity;
use App\Models\FilmCampaignMetric;
use App\Models\FilmCampaignStage;
use App\Models\FilmEnquiryDetail;
use App\Models\Industry;
use App\Models\MediaAsset;
use App\Models\MediaAssignment;
use App\Models\Menu;
use App\Models\MenuItem;
use App\Models\Page;
use App\Models\PageSection;
use App\Models\PageSectionItem;
use App\Models\Partner;
use App\Models\Permission;
use App\Models\PortfolioCategory;
use App\Models\PortfolioProject;
use App\Models\ProjectMetric;
use App\Models\Redirect;
use App\Models\ReusableBlock;
use App\Models\Role;
use App\Models\SeoMetadata;
use App\Models\Service;
use App\Models\Setting;
use App\Models\Testimonial;
use App\Models\TestimonialAssignment;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

it('persists a consistent isolated fixture', function (string $model) {
    $record = $model::factory()->create();

    expect($record)->toBeInstanceOf(Model::class)
        ->and($record->exists)->toBeTrue()
        ->and($record->getKey())->not->toBeNull();
})->with([
    Admin::class,
    Role::class,
    Permission::class,
    Page::class,
    Service::class,
    Industry::class,
    Client::class,
    Partner::class,
    PortfolioCategory::class,
    PortfolioProject::class,
    CaseStudy::class,
    ProjectMetric::class,
    FilmCampaign::class,
    FilmCampaignStage::class,
    FilmCampaignActivity::class,
    FilmCampaignMetric::class,
    PageSection::class,
    PageSectionItem::class,
    ReusableBlock::class,
    ContentRevision::class,
    Testimonial::class,
    TestimonialAssignment::class,
    FaqCategory::class,
    Faq::class,
    FaqAssignment::class,
    MediaAsset::class,
    MediaAssignment::class,
    Enquiry::class,
    FilmEnquiryDetail::class,
    EnquiryNote::class,
    EnquiryStatusHistory::class,
    EnquiryAssignmentHistory::class,
    EnquiryFollowUp::class,
    EnquiryCommunication::class,
    Menu::class,
    MenuItem::class,
    SeoMetadata::class,
    Redirect::class,
    Setting::class,
    ActivityLog::class,
]);
