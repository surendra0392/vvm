<?php

namespace App\Support;

use App\Models\Admin;
use App\Models\CaseStudy;
use App\Models\Client;
use App\Models\ContentReview;
use App\Models\Enquiry;
use App\Models\EnquiryConversion;
use App\Models\EnquiryFollowUp;
use App\Models\EnquiryProposal;
use App\Models\Faq;
use App\Models\FaqCategory;
use App\Models\FilmCampaign;
use App\Models\FilmCampaignActivity;
use App\Models\FilmCampaignMetric;
use App\Models\FilmCampaignStage;
use App\Models\Industry;
use App\Models\MediaAsset;
use App\Models\MediaFolder;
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
use App\Models\PublicationSchedule;
use App\Models\Redirect;
use App\Models\ReusableBlock;
use App\Models\Role;
use App\Models\SeoMetadata;
use App\Models\Service;
use App\Models\Setting;
use App\Models\Testimonial;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\Relation;
use InvalidArgumentException;

final class ContentTargets
{
    public const array MAP = [
        'admin' => Admin::class,
        'page' => Page::class,
        'service' => Service::class,
        'industry' => Industry::class,
        'portfolio-project' => PortfolioProject::class,
        'case-study' => CaseStudy::class,
        'film-campaign' => FilmCampaign::class,
        'film-campaign-activity' => FilmCampaignActivity::class,
        'page-section' => PageSection::class,
        'page-section-item' => PageSectionItem::class,
        'reusable-block' => ReusableBlock::class,
        'media-asset' => MediaAsset::class,
        'media-folder' => MediaFolder::class,
        'client' => Client::class,
        'partner' => Partner::class,
        'testimonial' => Testimonial::class,
        'faq' => Faq::class,
        'enquiry' => Enquiry::class,
        'enquiry-proposal' => EnquiryProposal::class,
        'enquiry-conversion' => EnquiryConversion::class,
        'role' => Role::class,
        'permission' => Permission::class,
        'redirect' => Redirect::class,
        'setting' => Setting::class,
        'menu' => Menu::class,
        'menu-item' => MenuItem::class,
        'portfolio-category' => PortfolioCategory::class,
        'faq-category' => FaqCategory::class,
        'film-campaign-stage' => FilmCampaignStage::class,
        'project-metric' => ProjectMetric::class,
        'film-campaign-metric' => FilmCampaignMetric::class,
        'seo-metadata' => SeoMetadata::class,
        'enquiry-follow-up' => EnquiryFollowUp::class,
        'content-review' => ContentReview::class,
        'publication-schedule' => PublicationSchedule::class,
    ];

    public const array REVISIONABLE = [
        'page',
        'service',
        'industry',
        'portfolio-project',
        'case-study',
        'film-campaign',
        'reusable-block',
        'faq',
        'testimonial',
    ];

    public const array SEO = ['page', 'service', 'industry', 'portfolio-project', 'film-campaign'];

    public const array MEDIA = [
        'page',
        'page-section',
        'page-section-item',
        'service',
        'industry',
        'portfolio-project',
        'case-study',
        'film-campaign',
        'film-campaign-activity',
        'reusable-block',
        'client',
        'partner',
        'testimonial',
        'enquiry',
        'enquiry-proposal',
    ];

    public const array FAQ = ['page', 'service', 'industry', 'film-campaign'];

    public const array TESTIMONIAL = ['page', 'service', 'industry', 'portfolio-project'];

    /** @param list<string> $allowed */
    public static function require(?string $alias, ?int $id, array $allowed): void
    {
        $target = $alias === null ? null : Relation::getMorphedModel($alias);

        if ($target === null || ! in_array($alias, $allowed, true) || $id === null || ! $target::query()->whereKey($id)->exists()) {
            throw new InvalidArgumentException('The selected record is not an eligible target.');
        }
    }

    public static function aliasFor(Model $model): string
    {
        $alias = array_search($model::class, self::MAP, true);

        if (! is_string($alias)) {
            throw new InvalidArgumentException('Unsupported content target model: '.$model::class);
        }

        return $alias;
    }

    /**
     * @param  list<string>|null  $allowed
     * @return class-string<Model>
     */
    public static function classFor(string $alias, ?array $allowed = null): string
    {
        if ($allowed !== null && ! in_array($alias, $allowed, true)) {
            throw new InvalidArgumentException('Unsupported target type: '.$alias);
        }

        $class = self::MAP[$alias] ?? null;

        if ($class === null) {
            throw new InvalidArgumentException('Unknown content target alias: '.$alias);
        }

        return $class;
    }
}
