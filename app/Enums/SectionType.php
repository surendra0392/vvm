<?php

namespace App\Enums;

enum SectionType: string
{
    case Hero = 'hero';
    case Introduction = 'introduction';
    case BusinessVerticals = 'business_verticals';
    case ServicesGrid = 'services_grid';
    case IndustriesGrid = 'industries_grid';
    case PortfolioShowcase = 'portfolio_showcase';
    case FeaturedProjects = 'featured_projects';
    case Statistics = 'statistics';
    case WhyChooseUs = 'why_choose_us';
    case MissionVision = 'mission_vision';
    case CoreValues = 'core_values';
    case WorkingProcess = 'working_process';
    case FilmPromotionLifecycle = 'film_promotion_lifecycle';
    case Testimonials = 'testimonials';
    case ClientLogos = 'client_logos';
    case Faqs = 'faqs';
    case ImageText = 'image_text';
    case Video = 'video';
    case Gallery = 'gallery';
    case Cta = 'cta';
    case ContactInformation = 'contact_information';
    case EnquiryForm = 'enquiry_form';
    case CustomStructured = 'custom_structured';
    case Overview = 'overview';
    case Capabilities = 'capabilities';
    case Offerings = 'offerings';
    case Benefits = 'benefits';
    case Deliverables = 'deliverables';
    case MarketChallenges = 'market_challenges';
    case MarketingOpportunities = 'marketing_opportunities';
    case PortfolioHighlights = 'portfolio_highlights';
    case CampaignBackground = 'campaign_background';
    case Research = 'research';
    case CreativeDirection = 'creative_direction';
    case ExecutionTimeline = 'execution_timeline';
    case Results = 'results';
    case ClientFeedback = 'client_feedback';
}
