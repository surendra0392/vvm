<?php

use App\Http\Controllers\Admin\AccountController as Account;
use App\Http\Controllers\Admin\AdministratorController;
use App\Http\Controllers\Admin\AuditLogController;
use App\Http\Controllers\Admin\AuthenticationController as Auth;
use App\Http\Controllers\Admin\CatalogPreviewController;
use App\Http\Controllers\Admin\CatalogPublicationController;
use App\Http\Controllers\Admin\ClientController;
use App\Http\Controllers\Admin\ClientDetailController;
use App\Http\Controllers\Admin\CommunicationController;
use App\Http\Controllers\Admin\ContentReviewController;
use App\Http\Controllers\Admin\ConversionController;
use App\Http\Controllers\Admin\CrmDashboardController;
use App\Http\Controllers\Admin\CrmNotificationController;
use App\Http\Controllers\Admin\DashboardController;
use App\Http\Controllers\Admin\EnquiryController;
use App\Http\Controllers\Admin\EnquiryDetailController;
use App\Http\Controllers\Admin\EnquiryNoteController;
use App\Http\Controllers\Admin\FaqCategoryController;
use App\Http\Controllers\Admin\FaqController;
use App\Http\Controllers\Admin\FilmCampaignCollaborationController;
use App\Http\Controllers\Admin\FilmCampaignController;
use App\Http\Controllers\Admin\FilmCampaignDetailController;
use App\Http\Controllers\Admin\FollowUpController;
use App\Http\Controllers\Admin\IndustryController;
use App\Http\Controllers\Admin\IndustryDetailController;
use App\Http\Controllers\Admin\MediaAssetDetailController;
use App\Http\Controllers\Admin\MediaAssignmentController;
use App\Http\Controllers\Admin\MediaCoverageController;
use App\Http\Controllers\Admin\MediaFolderController;
use App\Http\Controllers\Admin\MediaLibraryController;
use App\Http\Controllers\Admin\MediaUploadController;
use App\Http\Controllers\Admin\PageController;
use App\Http\Controllers\Admin\PagePreviewController;
use App\Http\Controllers\Admin\PagePublicationController;
use App\Http\Controllers\Admin\PartnerController;
use App\Http\Controllers\Admin\PasswordRecoveryController as Recovery;
use App\Http\Controllers\Admin\PipelineController;
use App\Http\Controllers\Admin\PortfolioProjectController;
use App\Http\Controllers\Admin\PortfolioProjectDetailController;
use App\Http\Controllers\Admin\ProjectMetricController;
use App\Http\Controllers\Admin\ProposalController;
use App\Http\Controllers\Admin\PublicationScheduleController;
use App\Http\Controllers\Admin\ReusableBlockController;
use App\Http\Controllers\Admin\RevisionController;
use App\Http\Controllers\Admin\RoleController;
use App\Http\Controllers\Admin\SectionController;
use App\Http\Controllers\Admin\Seo\RedirectController;
use App\Http\Controllers\Admin\Seo\SeoDashboardController;
use App\Http\Controllers\Admin\Seo\SeoInventoryController;
use App\Http\Controllers\Admin\Seo\SeoMetadataController;
use App\Http\Controllers\Admin\Seo\SeoSettingsController;
use App\Http\Controllers\Admin\ServiceController;
use App\Http\Controllers\Admin\ServiceDetailController;
use App\Http\Controllers\Admin\ServiceFaqController;
use App\Http\Controllers\Admin\ServiceIndustryRelationshipController;
use App\Http\Controllers\Admin\Settings\NavigationController;
use App\Http\Controllers\Admin\Settings\WebsiteSettingsController;
use App\Http\Controllers\Admin\TestimonialController;
use App\Http\Controllers\Admin\TestimonialDetailController;
use App\Http\Controllers\Admin\TwoFactorController as TwoFactor;
use App\Http\Middleware\AdminGuest;
use App\Http\Middleware\AdminPasswordConfirmed as Confirmed;
use App\Http\Middleware\AdminPermission;
use App\Http\Middleware\AdminSessionRequired;
use App\Http\Middleware\AdminTwoFactorRequired;
use App\Support\Admin\AdminFlow;
use Illuminate\Support\Facades\Route;

Route::middleware(AdminGuest::class)->group(function (): void {
    Route::inertia('login', 'admin/auth/login')->name('login');
    Route::post('login', [Auth::class, 'login'])->block()->name('login.store');
    Route::inertia('forgot-password', 'admin/auth/forgot')->name('password.request');
    Route::post('forgot-password', [Recovery::class, 'send'])->middleware('throttle:admin-reset')->name('password.email');
    Route::get('reset-password/{token}', [Recovery::class, 'form'])->middleware('throttle:admin-security')->name('password.reset');
    Route::get('reset-password', [Recovery::class, 'show'])->name('password.reset.form');
    Route::post('reset-password', [Recovery::class, 'reset'])->middleware('throttle:admin-security')->block()->name('password.update');
    Route::get('two-factor-challenge', [Auth::class, 'challenge'])->name('two-factor.challenge');
    Route::post('two-factor-challenge', [TwoFactor::class, 'challenge'])->middleware('throttle:admin-challenge')->block()->name('two-factor.challenge.store');
});

Route::middleware(AdminSessionRequired::class)->group(function (): void {
    Route::post('logout', [Auth::class, 'logout'])->block()->name('logout');
    Route::get('confirm-password', [Auth::class, 'confirmation'])->name('password.confirm');
    Route::post('confirm-password', [Auth::class, 'confirm'])->block()->name('password.confirm.store');
    Route::get('two-factor/enrollment', [Account::class, 'enrollment'])->name('two-factor.enrollment');
    Route::middleware([Confirmed::class, 'throttle:admin-security'])->group(function (): void {
        Route::post('two-factor', [TwoFactor::class, 'start'])->block()->name('two-factor.start');
        Route::get('two-factor/setup', [TwoFactor::class, 'setup'])->name('two-factor.setup');
        Route::post('two-factor/confirm', [TwoFactor::class, 'confirm'])->block()->name('two-factor.confirm');
    });

    Route::middleware(AdminTwoFactorRequired::class)->group(function (): void {
        Route::get('/', fn () => redirect(AdminFlow::intended(null, AdminFlow::admin())))->name('index');
        Route::get('dashboard', [DashboardController::class, '__invoke'])->middleware(AdminPermission::class.':all,dashboard.view')->name('dashboard');

        // Administration: Administrators, Roles & Audit Logs (fixed real permission keys + recent-password confirmation on sensitive mutations)
        Route::get('administrators', [AdministratorController::class, 'index'])->middleware(AdminPermission::class.':all,administrators.view')->name('administrators.index');
        Route::middleware([Confirmed::class, 'throttle:admin-security'])->group(function (): void {
            Route::post('administrators', [AdministratorController::class, 'store'])->middleware(AdminPermission::class.':all,administrators.create')->block()->name('administrators.store');
            Route::patch('administrators/{administrator}', [AdministratorController::class, 'update'])->middleware(AdminPermission::class.':all,administrators.update')->block()->name('administrators.update');
            Route::post('administrators/{administrator}/revoke-sessions', [AdministratorController::class, 'revokeSessions'])->middleware(AdminPermission::class.':all,administrators.update')->block()->name('administrators.revoke-sessions');
            Route::post('administrators/{administrator}/password-reset', [AdministratorController::class, 'sendPasswordReset'])->middleware(AdminPermission::class.':all,administrators.update')->block()->name('administrators.password-reset');

            Route::post('roles', [RoleController::class, 'store'])->middleware(AdminPermission::class.':all,roles.create')->block()->name('roles.store');
            Route::patch('roles/{role}', [RoleController::class, 'update'])->middleware(AdminPermission::class.':all,roles.update,permissions.assign')->block()->name('roles.update');
            Route::delete('roles/{role}', [RoleController::class, 'destroy'])->middleware(AdminPermission::class.':all,roles.delete')->block()->name('roles.destroy');
        });
        Route::get('roles', [RoleController::class, 'index'])->middleware(AdminPermission::class.':all,roles.view')->name('roles.index');
        Route::get('roles/{role}', [RoleController::class, 'show'])->middleware(AdminPermission::class.':all,roles.view')->name('roles.show');
        Route::get('audit-logs', [AuditLogController::class, 'index'])->middleware(AdminPermission::class.':all,audit-logs.view')->name('audit-logs.index');

        // Editorial Reviews, Publication Schedule & Unified Revisions
        Route::get('reviews', [ContentReviewController::class, 'index'])->middleware(AdminPermission::class.':all,content-reviews.view')->name('reviews.index');
        Route::get('reviews/{review}', [ContentReviewController::class, 'show'])->middleware(AdminPermission::class.':all,content-reviews.view')->name('reviews.show');
        Route::post('reviews/{review}/approve', [ContentReviewController::class, 'approve'])->middleware(AdminPermission::class.':all,content-reviews.approve')->block()->name('reviews.approve');
        Route::post('reviews/{review}/request-changes', [ContentReviewController::class, 'requestChanges'])->middleware(AdminPermission::class.':all,content-reviews.approve')->block()->name('reviews.request-changes');
        Route::post('reviews/{review}/reject', [ContentReviewController::class, 'reject'])->middleware(AdminPermission::class.':all,content-reviews.approve')->block()->name('reviews.reject');
        Route::post('reviews/{review}/revoke', [ContentReviewController::class, 'revoke'])->middleware(AdminPermission::class.':all,content-reviews.approve')->block()->name('reviews.revoke');

        Route::get('publication-schedule', [PublicationScheduleController::class, 'index'])->middleware(AdminPermission::class.':all,content-reviews.view')->name('publication-schedule.index');
        Route::patch('publication-schedule/{schedule}', [PublicationScheduleController::class, 'update'])->middleware(AdminPermission::class.':all,content-reviews.schedule')->block()->name('publication-schedule.update');
        Route::delete('publication-schedule/{schedule}', [PublicationScheduleController::class, 'destroy'])->middleware(AdminPermission::class.':all,content-reviews.schedule')->block()->name('publication-schedule.destroy');

        Route::post('editorial/{type}/{id}/submit-review', [ContentReviewController::class, 'submit'])->whereNumber('id')->middleware(AdminPermission::class.':all,content-reviews.submit')->block()->name('editorial.submit-review');
        Route::post('editorial/{type}/{id}/schedule', [PublicationScheduleController::class, 'store'])->whereNumber('id')->middleware(AdminPermission::class.':all,content-reviews.schedule')->block()->name('editorial.schedule');
        Route::post('editorial/{type}/{id}/publish', [PublicationScheduleController::class, 'publishNow'])->whereNumber('id')->block()->name('editorial.publish');
        Route::post('editorial/{type}/{id}/unpublish', [PublicationScheduleController::class, 'unpublish'])->whereNumber('id')->block()->name('editorial.unpublish');
        Route::post('editorial/{type}/{id}/archive', [PublicationScheduleController::class, 'archive'])->whereNumber('id')->block()->name('editorial.archive');
        Route::post('editorial/{type}/{id}/restore', [PublicationScheduleController::class, 'restore'])->whereNumber('id')->block()->name('editorial.restore');

        Route::get('revisions/{type}/{id}', [RevisionController::class, 'history'])->whereNumber('id')->name('revisions.history');
        Route::get('revisions/{type}/{id}/compare', [RevisionController::class, 'compare'])->whereNumber('id')->name('revisions.compare');
        Route::post('revisions/{type}/{id}/{revision}/restore', [RevisionController::class, 'restore'])->whereNumber('id')->block()->name('revisions.restore');

        // Pages CMS, Sections, FAQs & Reusable Blocks
        Route::get('pages', [PageController::class, 'index'])->middleware(AdminPermission::class.':all,pages.view')->name('pages.index');
        Route::post('pages', [PageController::class, 'store'])->middleware(AdminPermission::class.':all,pages.create')->block()->name('pages.store');
        Route::get('pages/{page}', [PageController::class, 'show'])->middleware(AdminPermission::class.':all,pages.view')->name('pages.show');
        Route::patch('pages/{page}', [PageController::class, 'update'])->middleware(AdminPermission::class.':all,pages.update')->block()->name('pages.update');
        Route::delete('pages/{page}', [PageController::class, 'destroy'])->middleware(AdminPermission::class.':all,pages.delete')->block()->name('pages.destroy');
        Route::get('pages/{page}/sections', [SectionController::class, 'index'])->middleware(AdminPermission::class.':all,pages.view')->name('pages.sections');
        Route::post('pages/{page}/sections', [SectionController::class, 'store'])->middleware(AdminPermission::class.':any,pages.update,sections.create')->block()->name('pages.sections.store');
        Route::patch('pages/{page}/sections/reorder', [SectionController::class, 'reorder'])->middleware(AdminPermission::class.':any,pages.update,sections.update')->block()->name('pages.sections.reorder');
        Route::patch('pages/{page}/sections/{section}', [SectionController::class, 'update'])->middleware(AdminPermission::class.':any,pages.update,sections.update')->block()->name('pages.sections.update');
        Route::post('pages/{page}/sections/{section}/duplicate', [SectionController::class, 'duplicate'])->middleware(AdminPermission::class.':any,pages.update,sections.create')->block()->name('pages.sections.duplicate');
        Route::delete('pages/{page}/sections/{section}', [SectionController::class, 'destroy'])->middleware(AdminPermission::class.':any,pages.update,sections.delete')->block()->name('pages.sections.destroy');
        Route::post('pages/{page}/publish', [PagePublicationController::class, 'publish'])->middleware(AdminPermission::class.':all,pages.publish')->block()->name('pages.publish');
        Route::post('pages/{page}/unpublish', [PagePublicationController::class, 'unpublish'])->middleware(AdminPermission::class.':all,pages.publish')->block()->name('pages.unpublish');
        Route::get('pages/{page}/revisions', [RevisionController::class, 'index'])->middleware(AdminPermission::class.':all,pages.view')->name('pages.revisions');
        Route::get('pages/{page}/preview', [PagePreviewController::class, 'show'])->middleware(AdminPermission::class.':all,pages.view')->name('pages.preview');

        Route::get('faqs', [FaqController::class, 'index'])->middleware(AdminPermission::class.':all,faqs.view')->name('faqs.index');
        Route::post('faqs', [FaqController::class, 'store'])->middleware(AdminPermission::class.':all,faqs.create')->block()->name('faqs.store');
        Route::patch('faqs/{faq}', [FaqController::class, 'update'])->middleware(AdminPermission::class.':all,faqs.update')->block()->name('faqs.update');
        Route::delete('faqs/{faq}', [FaqController::class, 'destroy'])->middleware(AdminPermission::class.':all,faqs.delete')->block()->name('faqs.destroy');
        Route::get('faq-categories', [FaqCategoryController::class, 'index'])->middleware(AdminPermission::class.':all,faqs.view')->name('faq-categories.index');
        Route::post('faq-categories', [FaqCategoryController::class, 'store'])->middleware(AdminPermission::class.':all,faqs.create')->block()->name('faq-categories.store');
        Route::patch('faq-categories/{faqCategory}', [FaqCategoryController::class, 'update'])->middleware(AdminPermission::class.':all,faqs.update')->block()->name('faq-categories.update');
        Route::delete('faq-categories/{faqCategory}', [FaqCategoryController::class, 'destroy'])->middleware(AdminPermission::class.':all,faqs.delete')->block()->name('faq-categories.destroy');

        Route::get('reusable-blocks', [ReusableBlockController::class, 'index'])->middleware(AdminPermission::class.':all,reusable-blocks.view')->name('reusable-blocks.index');
        Route::post('reusable-blocks', [ReusableBlockController::class, 'store'])->middleware(AdminPermission::class.':all,reusable-blocks.create')->block()->name('reusable-blocks.store');
        Route::patch('reusable-blocks/{reusableBlock}', [ReusableBlockController::class, 'update'])->middleware(AdminPermission::class.':all,reusable-blocks.update')->block()->name('reusable-blocks.update');
        Route::delete('reusable-blocks/{reusableBlock}', [ReusableBlockController::class, 'destroy'])->middleware(AdminPermission::class.':all,reusable-blocks.delete')->block()->name('reusable-blocks.destroy');

        // Services & Industries
        Route::get('services', [ServiceController::class, 'index'])->middleware(AdminPermission::class.':all,services.view')->name('services.index');
        Route::post('services', [ServiceController::class, 'store'])->middleware(AdminPermission::class.':all,services.create')->block()->name('services.store');
        Route::get('services/{service}', [ServiceDetailController::class, 'show'])->middleware(AdminPermission::class.':all,services.view')->name('services.show');
        Route::get('services/{service}/preview', [CatalogPreviewController::class, 'service'])->middleware(AdminPermission::class.':all,services.view')->name('services.preview');
        Route::patch('services/{service}', [ServiceController::class, 'update'])->middleware(AdminPermission::class.':all,services.update')->block()->name('services.update');
        Route::post('services/{service}/publish', [CatalogPublicationController::class, 'publishService'])->middleware(AdminPermission::class.':all,services.publish')->block()->name('services.publish');
        Route::post('services/{service}/unpublish', [CatalogPublicationController::class, 'unpublishService'])->middleware(AdminPermission::class.':all,services.publish')->block()->name('services.unpublish');
        Route::post('services/{service}/industries', [ServiceIndustryRelationshipController::class, 'sync'])->middleware(AdminPermission::class.':all,services.update')->block()->name('services.industries.sync');
        Route::post('services/{service}/faqs', [ServiceFaqController::class, 'sync'])->middleware(AdminPermission::class.':all,services.update')->block()->name('services.faqs.sync');

        Route::get('industries', [IndustryController::class, 'index'])->middleware(AdminPermission::class.':all,industries.view')->name('industries.index');
        Route::post('industries', [IndustryController::class, 'store'])->middleware(AdminPermission::class.':all,industries.create')->block()->name('industries.store');
        Route::get('industries/{industry}', [IndustryDetailController::class, 'show'])->middleware(AdminPermission::class.':all,industries.view')->name('industries.show');
        Route::get('industries/{industry}/preview', [CatalogPreviewController::class, 'industry'])->middleware(AdminPermission::class.':all,industries.view')->name('industries.preview');
        Route::patch('industries/{industry}', [IndustryController::class, 'update'])->middleware(AdminPermission::class.':all,industries.update')->block()->name('industries.update');
        Route::post('industries/{industry}/publish', [CatalogPublicationController::class, 'publishIndustry'])->middleware(AdminPermission::class.':all,industries.publish')->block()->name('industries.publish');
        Route::post('industries/{industry}/unpublish', [CatalogPublicationController::class, 'unpublishIndustry'])->middleware(AdminPermission::class.':all,industries.publish')->block()->name('industries.unpublish');
        Route::post('industries/{industry}/services', [ServiceIndustryRelationshipController::class, 'syncIndustry'])->middleware(AdminPermission::class.':all,industries.update')->block()->name('industries.services.sync');

        // Portfolio, Case Studies, Metrics & Film Campaigns
        Route::get('portfolio', [PortfolioProjectController::class, 'index'])->middleware(AdminPermission::class.':all,portfolio.view')->name('portfolio.index');
        Route::post('portfolio', [PortfolioProjectController::class, 'store'])->middleware(AdminPermission::class.':all,portfolio.create')->block()->name('portfolio.store');
        Route::post('portfolio/categories', [PortfolioProjectController::class, 'storeCategory'])->middleware(AdminPermission::class.':all,portfolio.create')->block()->name('portfolio.categories.store');
        Route::get('portfolio/{project}', [PortfolioProjectDetailController::class, 'show'])->middleware(AdminPermission::class.':all,portfolio.view')->name('portfolio.show');
        Route::get('portfolio/{project}/preview', [CatalogPreviewController::class, 'portfolio'])->middleware(AdminPermission::class.':all,portfolio.view')->name('portfolio.preview');
        Route::patch('portfolio/{project}', [PortfolioProjectController::class, 'update'])->middleware(AdminPermission::class.':all,portfolio.update')->block()->name('portfolio.update');
        Route::post('portfolio/{project}/case-study', [PortfolioProjectController::class, 'upsertCaseStudy'])->middleware(AdminPermission::class.':all,case-studies.update')->block()->name('portfolio.case-study.upsert');
        Route::post('portfolio/{project}/metrics', [ProjectMetricController::class, 'store'])->middleware(AdminPermission::class.':all,portfolio.update')->block()->name('portfolio.metrics.store');
        Route::post('portfolio/{project}/metrics/{metric}/verify', [ProjectMetricController::class, 'verify'])->middleware(AdminPermission::class.':all,portfolio.verify-metrics')->block()->name('portfolio.metrics.verify');
        Route::post('portfolio/{project}/metrics/{metric}/revoke', [ProjectMetricController::class, 'revoke'])->middleware(AdminPermission::class.':all,portfolio.verify-metrics')->block()->name('portfolio.metrics.revoke');
        Route::delete('portfolio/{project}/metrics/{metric}', [ProjectMetricController::class, 'destroy'])->middleware(AdminPermission::class.':all,portfolio.update')->block()->name('portfolio.metrics.destroy');
        Route::post('portfolio/{project}/publish', [CatalogPublicationController::class, 'publishProject'])->middleware(AdminPermission::class.':all,portfolio.publish')->block()->name('portfolio.publish');
        Route::post('portfolio/{project}/unpublish', [CatalogPublicationController::class, 'unpublishProject'])->middleware(AdminPermission::class.':all,portfolio.publish')->block()->name('portfolio.unpublish');
        Route::get('metrics', [ProjectMetricController::class, 'index'])->middleware(AdminPermission::class.':all,portfolio.view')->name('metrics.index');

        Route::get('film-campaigns', [FilmCampaignController::class, 'index'])->middleware(AdminPermission::class.':all,film-campaigns.view')->name('film-campaigns.index');
        Route::post('film-campaigns', [FilmCampaignController::class, 'store'])->middleware(AdminPermission::class.':all,film-campaigns.create')->block()->name('film-campaigns.store');
        Route::get('film-campaigns/{campaign}', [FilmCampaignDetailController::class, 'show'])->middleware(AdminPermission::class.':all,film-campaigns.view')->name('film-campaigns.show');
        Route::get('film-campaigns/{campaign}/preview', [CatalogPreviewController::class, 'filmCampaign'])->middleware(AdminPermission::class.':all,film-campaigns.view')->name('film-campaigns.preview');
        Route::patch('film-campaigns/{campaign}', [FilmCampaignController::class, 'update'])->middleware(AdminPermission::class.':all,film-campaigns.update')->block()->name('film-campaigns.update');
        Route::patch('film-campaigns/{campaign}/stages/{stage}', [FilmCampaignController::class, 'updateStage'])->middleware(AdminPermission::class.':all,film-campaigns.update')->block()->name('film-campaigns.stages.update');
        Route::post('film-campaigns/{campaign}/activities', [FilmCampaignController::class, 'storeActivity'])->middleware(AdminPermission::class.':all,film-campaigns.update')->block()->name('film-campaigns.activities.store');
        Route::delete('film-campaigns/{campaign}/activities/{activity}', [FilmCampaignController::class, 'destroyActivity'])->middleware(AdminPermission::class.':all,film-campaigns.update')->block()->name('film-campaigns.activities.destroy');
        Route::post('film-campaigns/{campaign}/metrics', [FilmCampaignController::class, 'storeMetric'])->middleware(AdminPermission::class.':all,film-campaigns.update')->block()->name('film-campaigns.metrics.store');
        Route::post('film-campaigns/{campaign}/metrics/{metric}/verify', [FilmCampaignController::class, 'verifyMetric'])->middleware(AdminPermission::class.':all,film-campaigns.verify-metrics')->block()->name('film-campaigns.metrics.verify');
        Route::get('film-campaigns/{campaign}/collaborations', [FilmCampaignCollaborationController::class, 'index'])->middleware(AdminPermission::class.':all,film-campaigns.view')->name('film-campaigns.collaborations');
        Route::get('film-campaigns/{campaign}/coverage', [MediaCoverageController::class, 'index'])->middleware(AdminPermission::class.':all,film-campaigns.view')->name('film-campaigns.coverage');
        Route::post('film-campaigns/{campaign}/publish', [CatalogPublicationController::class, 'publishCampaign'])->middleware(AdminPermission::class.':all,film-campaigns.publish')->block()->name('film-campaigns.publish');
        Route::post('film-campaigns/{campaign}/unpublish', [CatalogPublicationController::class, 'unpublishCampaign'])->middleware(AdminPermission::class.':all,film-campaigns.publish')->block()->name('film-campaigns.unpublish');

        // Clients, Partners & Testimonials
        Route::get('clients', [ClientController::class, 'index'])->middleware(AdminPermission::class.':all,clients.view')->name('clients.index');
        Route::post('clients', [ClientController::class, 'store'])->middleware(AdminPermission::class.':all,clients.create')->block()->name('clients.store');
        Route::get('clients/{client}', [ClientDetailController::class, 'show'])->middleware(AdminPermission::class.':all,clients.view')->name('clients.show');
        Route::patch('clients/{client}', [ClientController::class, 'update'])->middleware(AdminPermission::class.':all,clients.update')->block()->name('clients.update');
        Route::post('clients/{client}/approve-logo', [ClientController::class, 'approveLogo'])->middleware(AdminPermission::class.':all,clients.approve')->block()->name('clients.approve-logo');
        Route::post('clients/{client}/withdraw-logo', [ClientController::class, 'withdrawLogoApproval'])->middleware(AdminPermission::class.':all,clients.approve')->block()->name('clients.withdraw-logo');

        Route::get('partners', [PartnerController::class, 'index'])->middleware(AdminPermission::class.':all,partners.view')->name('partners.index');
        Route::post('partners', [PartnerController::class, 'store'])->middleware(AdminPermission::class.':all,partners.create')->block()->name('partners.store');
        Route::patch('partners/{partner}', [PartnerController::class, 'update'])->middleware(AdminPermission::class.':all,partners.update')->block()->name('partners.update');
        Route::post('partners/{partner}/approve-logo', [PartnerController::class, 'approveLogo'])->middleware(AdminPermission::class.':all,partners.approve')->block()->name('partners.approve-logo');
        Route::post('partners/{partner}/withdraw-logo', [PartnerController::class, 'withdrawLogoApproval'])->middleware(AdminPermission::class.':all,partners.approve')->block()->name('partners.withdraw-logo');

        Route::get('testimonials', [TestimonialController::class, 'index'])->middleware(AdminPermission::class.':all,testimonials.view')->name('testimonials.index');
        Route::post('testimonials', [TestimonialController::class, 'store'])->middleware(AdminPermission::class.':all,testimonials.create')->block()->name('testimonials.store');
        Route::get('testimonials/{testimonial}', [TestimonialDetailController::class, 'show'])->middleware(AdminPermission::class.':all,testimonials.view')->name('testimonials.show');
        Route::patch('testimonials/{testimonial}', [TestimonialController::class, 'update'])->middleware(AdminPermission::class.':all,testimonials.update')->block()->name('testimonials.update');
        Route::post('testimonials/{testimonial}/approve', [TestimonialController::class, 'approve'])->middleware(AdminPermission::class.':all,testimonials.approve')->block()->name('testimonials.approve');
        Route::post('testimonials/{testimonial}/withdraw-approval', [TestimonialController::class, 'withdrawApproval'])->middleware(AdminPermission::class.':all,testimonials.approve')->block()->name('testimonials.withdraw-approval');

        // Media Library (static routes BEFORE numeric {asset} route so media/folders is never shadowed!)
        Route::get('media', [MediaLibraryController::class, 'index'])->middleware(AdminPermission::class.':all,media.view')->name('media.index');
        Route::get('media/picker', [MediaLibraryController::class, 'picker'])->middleware(AdminPermission::class.':any,media.view,enquiries.view,portfolio.view,film-campaigns.view')->name('media.picker');
        Route::get('media/upload', [MediaUploadController::class, 'create'])->middleware(AdminPermission::class.':all,media.upload')->name('media.upload');
        Route::post('media/upload', [MediaUploadController::class, 'store'])->middleware(AdminPermission::class.':all,media.upload')->block()->name('media.upload.store');
        Route::get('media/folders', [MediaFolderController::class, 'index'])->middleware(AdminPermission::class.':all,media.view')->name('media.folders');
        Route::post('media/folders', [MediaFolderController::class, 'store'])->middleware(AdminPermission::class.':all,media.update')->block()->name('media.folders.store');
        Route::delete('media/folders/{folder}', [MediaFolderController::class, 'destroy'])->middleware(AdminPermission::class.':all,media.delete')->block()->name('media.folders.destroy');
        Route::post('media/assign/{type}/{id}', [MediaAssignmentController::class, 'sync'])->whereNumber('id')->block()->name('media.assign');
        Route::get('media/{asset}', [MediaAssetDetailController::class, 'show'])->whereNumber('asset')->middleware(AdminPermission::class.':all,media.view')->name('media.show');
        Route::get('media/{asset}/file', [MediaAssetDetailController::class, 'serveFile'])->whereNumber('asset')->name('media.file');
        Route::patch('media/{asset}', [MediaAssetDetailController::class, 'update'])->whereNumber('asset')->middleware(AdminPermission::class.':all,media.update')->block()->name('media.update');
        Route::patch('media/{asset}/visibility', [MediaAssetDetailController::class, 'updateVisibility'])->whereNumber('asset')->middleware(AdminPermission::class.':all,media.update')->block()->name('media.visibility');
        Route::patch('media/{asset}/status', [MediaAssetDetailController::class, 'updateStatus'])->whereNumber('asset')->middleware(AdminPermission::class.':all,media.update')->block()->name('media.status');
        Route::post('media/{asset}/replace', [MediaAssetDetailController::class, 'replace'])->whereNumber('asset')->middleware(AdminPermission::class.':all,media.upload')->block()->name('media.replace');
        Route::delete('media/{asset}', [MediaAssetDetailController::class, 'destroy'])->whereNumber('asset')->middleware(AdminPermission::class.':all,media.delete')->block()->name('media.destroy');

        // CRM & Enquiries
        Route::get('crm', [CrmDashboardController::class, 'index'])->middleware(AdminPermission::class.':all,enquiries.view')->name('crm.dashboard');
        Route::get('enquiries', [EnquiryController::class, 'index'])->middleware(AdminPermission::class.':all,enquiries.view')->name('enquiries.index');
        Route::post('enquiries', [EnquiryController::class, 'store'])->middleware(AdminPermission::class.':all,enquiries.update')->block()->name('enquiries.store');
        Route::get('enquiries/export', [EnquiryController::class, 'export'])->middleware(AdminPermission::class.':all,enquiries.export')->name('enquiries.export');
        Route::get('enquiries/{enquiry}', [EnquiryDetailController::class, 'show'])->whereNumber('enquiry')->middleware(AdminPermission::class.':all,enquiries.view')->name('enquiries.show');
        Route::patch('enquiries/{enquiry}/status', [EnquiryController::class, 'updateStatus'])->whereNumber('enquiry')->middleware(AdminPermission::class.':all,enquiries.update')->block()->name('enquiries.status');
        Route::patch('enquiries/{enquiry}/priority', [EnquiryController::class, 'updatePriority'])->whereNumber('enquiry')->middleware(AdminPermission::class.':all,enquiries.update')->block()->name('enquiries.priority');
        Route::patch('enquiries/{enquiry}/assign', [EnquiryController::class, 'assign'])->whereNumber('enquiry')->middleware(AdminPermission::class.':all,enquiries.assign')->block()->name('enquiries.assign');
        Route::get('enquiries/{enquiry}/notes', [EnquiryNoteController::class, 'index'])->whereNumber('enquiry')->middleware(AdminPermission::class.':all,enquiries.view')->name('enquiries.notes');
        Route::post('enquiries/{enquiry}/notes', [EnquiryNoteController::class, 'store'])->whereNumber('enquiry')->middleware(AdminPermission::class.':all,enquiries.update')->block()->name('enquiries.notes.store');
        Route::delete('enquiries/{enquiry}/notes/{note}', [EnquiryNoteController::class, 'destroy'])->whereNumber('enquiry')->middleware(AdminPermission::class.':all,enquiries.update')->block()->name('enquiries.notes.destroy');
        Route::get('enquiries/{enquiry}/communications', [CommunicationController::class, 'index'])->whereNumber('enquiry')->middleware(AdminPermission::class.':all,enquiries.view')->name('enquiries.communications');
        Route::post('enquiries/{enquiry}/communications', [CommunicationController::class, 'store'])->whereNumber('enquiry')->middleware(AdminPermission::class.':all,enquiries.update')->block()->name('enquiries.communications.store');
        Route::post('enquiries/{enquiry}/follow-ups', [FollowUpController::class, 'store'])->whereNumber('enquiry')->middleware(AdminPermission::class.':all,enquiries.update')->block()->name('enquiries.follow-ups.store');
        Route::patch('enquiries/{enquiry}/follow-ups/{followUp}', [FollowUpController::class, 'update'])->whereNumber('enquiry')->middleware(AdminPermission::class.':all,enquiries.update')->block()->name('enquiries.follow-ups.update');
        Route::post('enquiries/{enquiry}/proposals', [ProposalController::class, 'store'])->whereNumber('enquiry')->middleware(AdminPermission::class.':all,proposals.manage')->block()->name('enquiries.proposals.store');
        Route::patch('enquiries/{enquiry}/proposals/{proposal}', [ProposalController::class, 'update'])->whereNumber('enquiry')->middleware(AdminPermission::class.':all,proposals.manage')->block()->name('enquiries.proposals.update');
        Route::post('enquiries/{enquiry}/convert', [ConversionController::class, 'store'])->whereNumber('enquiry')->middleware(AdminPermission::class.':all,enquiries.convert')->block()->name('enquiries.convert');
        Route::post('enquiries/{enquiry}/notifications/{notification}/retry', [EnquiryController::class, 'retryNotification'])->whereNumber(['enquiry', 'notification'])->middleware(AdminPermission::class.':all,enquiries.update')->block()->name('enquiries.notifications.retry');

        Route::get('follow-ups', [FollowUpController::class, 'index'])->middleware(AdminPermission::class.':all,enquiries.view')->name('follow-ups.index');
        Route::get('proposals', [ProposalController::class, 'index'])->middleware(AdminPermission::class.':all,enquiries.view')->name('proposals.index');
        Route::get('pipeline', [PipelineController::class, 'index'])->middleware(AdminPermission::class.':all,enquiries.view')->name('pipeline.index');
        Route::get('conversions', [ConversionController::class, 'index'])->middleware(AdminPermission::class.':all,enquiries.view')->name('conversions.index');

        // Administration Notification Center (accessible to all authenticated eligible admins, strictly recipient-isolated!)
        Route::get('notifications', [CrmNotificationController::class, 'index'])->name('crm.notifications');
        Route::post('notifications/read-all', [CrmNotificationController::class, 'markAllRead'])->block()->name('notifications.read-all');
        Route::patch('notifications/{notification}/read', [CrmNotificationController::class, 'markRead'])->block()->name('notifications.read');

        // SEO Management & Redirects
        Route::get('seo', SeoDashboardController::class)->middleware(AdminPermission::class.':all,seo.view')->name('seo.index');
        Route::get('seo/inventory', [SeoInventoryController::class, 'index'])->middleware(AdminPermission::class.':all,seo.view')->name('seo.inventory');
        Route::get('seo/metadata/{type}/{id}', [SeoMetadataController::class, 'edit'])->whereNumber('id')->middleware(AdminPermission::class.':all,seo.view')->name('seo.metadata.edit');
        Route::patch('seo/metadata/{type}/{id}', [SeoMetadataController::class, 'update'])->whereNumber('id')->middleware(AdminPermission::class.':all,seo.update')->block()->name('seo.metadata.update');
        Route::get('seo/defaults', [SeoSettingsController::class, 'defaults'])->middleware(AdminPermission::class.':all,seo.view')->name('seo.defaults');
        Route::patch('seo/defaults', [SeoSettingsController::class, 'updateDefaults'])->middleware(AdminPermission::class.':all,seo.update')->block()->name('seo.defaults.update');
        Route::get('seo/structured-data', [SeoSettingsController::class, 'structuredData'])->middleware(AdminPermission::class.':all,seo.view')->name('seo.structured-data');
        Route::patch('seo/structured-data', [SeoSettingsController::class, 'updateStructuredData'])->middleware(AdminPermission::class.':all,seo.update')->block()->name('seo.structured-data.update');
        Route::get('seo/sitemap-robots', [SeoSettingsController::class, 'sitemapRobots'])->middleware(AdminPermission::class.':all,seo.view')->name('seo.sitemap-robots');
        Route::post('seo/sitemap/regenerate', [SeoSettingsController::class, 'regenerateSitemap'])->middleware(AdminPermission::class.':all,seo.sitemap.manage')->block()->name('seo.sitemap.regenerate');
        Route::patch('seo/robots', [SeoSettingsController::class, 'updateRobots'])
            ->middleware([AdminPermission::class.':all,seo.indexing.manage', Confirmed::class, 'throttle:admin-security'])
            ->block()
            ->name('seo.robots.update');
        Route::get('seo/issues', [SeoSettingsController::class, 'issues'])->middleware(AdminPermission::class.':all,seo.view')->name('seo.issues');
        Route::get('seo/redirects', [RedirectController::class, 'index'])->middleware(AdminPermission::class.':all,redirects.view')->name('seo.redirects.index');
        Route::post('seo/redirects', [RedirectController::class, 'store'])->middleware(AdminPermission::class.':all,redirects.create')->block()->name('seo.redirects.store');
        Route::patch('seo/redirects/{redirect}', [RedirectController::class, 'update'])->whereNumber('redirect')->middleware(AdminPermission::class.':all,redirects.update')->block()->name('seo.redirects.update');
        Route::delete('seo/redirects/{redirect}', [RedirectController::class, 'destroy'])->whereNumber('redirect')->middleware(AdminPermission::class.':all,redirects.delete')->block()->name('seo.redirects.destroy');

        // Global Website Settings, Navigation, Email, Analytics & Privacy
        Route::get('settings/company', [WebsiteSettingsController::class, 'company'])->middleware(AdminPermission::class.':all,settings.view')->name('settings.company');
        Route::patch('settings/company', [WebsiteSettingsController::class, 'updateCompany'])
            ->middleware(AdminPermission::class.':any,settings.update,settings.branding.update')
            ->block()
            ->name('settings.company.update');
        Route::get('settings/navigation', [NavigationController::class, 'index'])->middleware(AdminPermission::class.':all,navigation.view')->name('settings.navigation');
        Route::patch('settings/navigation/{menu}/draft', [NavigationController::class, 'saveDraft'])->whereNumber('menu')->middleware(AdminPermission::class.':all,navigation.update')->block()->name('settings.navigation.draft');
        Route::post('settings/navigation/{menu}/publish', [NavigationController::class, 'publish'])->whereNumber('menu')->middleware(AdminPermission::class.':all,navigation.update')->block()->name('settings.navigation.publish');
        Route::post('settings/navigation/{menu}/discard', [NavigationController::class, 'discard'])->whereNumber('menu')->middleware(AdminPermission::class.':all,navigation.update')->block()->name('settings.navigation.discard');
        Route::get('settings/email', [WebsiteSettingsController::class, 'email'])->middleware(AdminPermission::class.':all,settings.view')->name('settings.email');
        Route::patch('settings/email', [WebsiteSettingsController::class, 'updateEmail'])->middleware(AdminPermission::class.':all,settings.notifications.update')->block()->name('settings.email.update');
        Route::post('settings/email/test-mail', [WebsiteSettingsController::class, 'sendTestMail'])
            ->middleware([AdminPermission::class.':all,settings.notifications.update', Confirmed::class, 'throttle:admin-security'])
            ->block()
            ->name('settings.email.test-mail');
        Route::get('settings/enquiries', [WebsiteSettingsController::class, 'enquiries'])->middleware(AdminPermission::class.':all,settings.view')->name('settings.enquiries');
        Route::patch('settings/enquiries', [WebsiteSettingsController::class, 'updateEnquiries'])->middleware(AdminPermission::class.':all,settings.update')->block()->name('settings.enquiries.update');
        Route::get('settings/analytics', [WebsiteSettingsController::class, 'analytics'])->middleware(AdminPermission::class.':all,settings.view')->name('settings.analytics');
        Route::patch('settings/analytics', [WebsiteSettingsController::class, 'updateAnalytics'])
            ->middleware([AdminPermission::class.':all,settings.analytics.update', Confirmed::class, 'throttle:admin-security'])
            ->block()
            ->name('settings.analytics.update');
        Route::get('settings/privacy', [WebsiteSettingsController::class, 'privacy'])->middleware(AdminPermission::class.':all,settings.view')->name('settings.privacy');
        Route::patch('settings/privacy', [WebsiteSettingsController::class, 'updatePrivacy'])->middleware(AdminPermission::class.':all,settings.privacy.update')->block()->name('settings.privacy.update');

        // My Account
        Route::get('profile', [Account::class, 'profile'])->name('profile');
        Route::patch('profile', [Account::class, 'update'])->middleware('throttle:admin-security')->block()->name('profile.update');
        Route::get('security', [Account::class, 'security'])->name('security');

        Route::middleware([Confirmed::class, 'throttle:admin-security'])->group(function (): void {
            Route::put('security/password', [Account::class, 'password'])->block()->name('security.password');
            Route::get('security/recovery-codes', [TwoFactor::class, 'recovery'])->name('security.recovery');
            Route::post('security/recovery-codes', [TwoFactor::class, 'rotate'])->block()->name('security.recovery.rotate');
            Route::delete('security/two-factor', [TwoFactor::class, 'disable'])->block()->name('security.two-factor.disable');
            Route::delete('security/sessions/others', [Account::class, 'revokeOthers'])->block()->name('security.sessions.others');
            Route::delete('security/sessions/{reference}', [Account::class, 'revoke'])->whereUlid('reference')->block()->name('security.sessions.revoke');
        });
    });
});
