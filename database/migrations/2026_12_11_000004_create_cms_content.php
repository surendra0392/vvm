<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('page_sections', function (Blueprint $table) {
            $table->id();
            $table->foreignId('page_id')->nullable()->constrained('pages', indexName: 'page_sections_fk_page');
            $table->foreignId('service_id')->nullable()->constrained('services', indexName: 'page_sections_fk_service');
            $table->foreignId('industry_id')->nullable()->constrained('industries', indexName: 'page_sections_fk_industry');
            $table->foreignId('case_study_id')->nullable()->constrained('case_studies', indexName: 'page_sections_fk_case_study');
            $table->string('section_key', 120);
            $table->string('section_type', 40);
            $table->string('internal_label');
            $table->string('eyebrow')->nullable();
            $table->string('heading')->nullable();
            $table->string('subheading')->nullable();
            $table->text('description')->nullable();
            $table->longText('body')->nullable();
            $table->string('layout_variant', 80)->nullable();
            $table->string('theme_variant', 40)->default('default');
            $table->json('content')->nullable();
            $table->json('configuration')->nullable();
            $table->unsignedInteger('sort_order')->default(0);
            $table->boolean('is_enabled')->default(1);
            $table->timestamps();
            $table->unique(['page_id', 'section_key'], 'page_sections_unique_1');
            $table->unique(['service_id', 'section_key'], 'page_sections_unique_2');
            $table->unique(['industry_id', 'section_key'], 'page_sections_unique_3');
            $table->unique(['case_study_id', 'section_key'], 'page_sections_unique_4');
            $table->index(['page_id', 'sort_order'], 'page_sections_index_5');
            $table->index(['service_id', 'sort_order'], 'page_sections_index_6');
            $table->index(['industry_id', 'sort_order'], 'page_sections_index_7');
            $table->index(['case_study_id', 'sort_order'], 'page_sections_index_8');
        });

        Schema::create('page_section_items', function (Blueprint $table) {
            $table->id();
            $table->foreignId('page_section_id')->constrained('page_sections', indexName: 'page_section_items_fk_page_section')->cascadeOnDelete();
            $table->string('item_type', 40);
            $table->string('title')->nullable();
            $table->string('subtitle')->nullable();
            $table->text('description')->nullable();
            $table->longText('body')->nullable();
            $table->string('icon_key', 80)->nullable();
            $table->string('link_label')->nullable();
            $table->string('link_url', 2048)->nullable();
            $table->json('content')->nullable();
            $table->json('configuration')->nullable();
            $table->unsignedInteger('sort_order')->default(0);
            $table->boolean('is_enabled')->default(1);
            $table->timestamps();
            $table->index(['page_section_id', 'sort_order'], 'page_section_items_index_1');
        });

        Schema::create('reusable_blocks', function (Blueprint $table) {
            $table->id();
            $table->string('name');
            $table->string('block_key')->unique();
            $table->string('block_type', 40);
            $table->string('heading')->nullable();
            $table->longText('body')->nullable();
            $table->json('content')->nullable();
            $table->json('configuration')->nullable();
            $table->string('status', 40)->default('draft');
            $table->timestamp('published_at')->nullable();
            $table->timestamps();
            $table->softDeletes();
            $table->index(['status', 'published_at'], 'reusable_blocks_index_1');
        });

        Schema::create('page_section_reusable_blocks', function (Blueprint $table) {
            $table->foreignId('page_section_id')->constrained('page_sections', indexName: 'page_section_reusable_blocks_fk_page_section')->cascadeOnDelete();
            $table->foreignId('reusable_block_id')->constrained('reusable_blocks', indexName: 'page_section_reusable_blocks_fk_reusable_block')->restrictOnDelete();
            $table->unsignedInteger('sort_order')->default(0);
            $table->timestamps();
            $table->primary(['page_section_id', 'reusable_block_id'], 'page_section_reusable_blocks_primary_1');
            $table->index(['page_section_id', 'sort_order'], 'page_section_reusable_blocks_index_2');
            $table->index('reusable_block_id', 'page_section_reusable_blocks_index_3');
        });

        Schema::create('content_revisions', function (Blueprint $table) {
            $table->id();
            $table->string('revisionable_type', 40);
            $table->unsignedBigInteger('revisionable_id');
            $table->unsignedInteger('version_number');
            $table->json('snapshot');
            $table->text('change_summary')->nullable();
            $table->foreignId('created_by_admin_id')->nullable()->constrained('admins', indexName: 'content_revisions_fk_created_by_admin')->nullOnDelete();
            $table->timestamp('created_at');
            $table->unique(['revisionable_type', 'revisionable_id', 'version_number'], 'content_revisions_unique_1');
        });

        Schema::create('testimonials', function (Blueprint $table) {
            $table->id();
            $table->foreignId('client_id')->nullable()->constrained('clients', indexName: 'testimonials_fk_client')->nullOnDelete();
            $table->foreignId('portfolio_project_id')->nullable()->constrained('portfolio_projects', indexName: 'testimonials_fk_portfolio_project')->nullOnDelete();
            $table->string('author_name');
            $table->string('author_designation')->nullable();
            $table->string('organization_name')->nullable();
            $table->longText('testimonial');
            $table->unsignedTinyInteger('rating')->nullable();
            $table->string('source_url', 2048)->nullable();
            $table->string('approval_status', 40)->default('pending');
            $table->timestamp('publication_permission_at')->nullable();
            $table->boolean('is_featured')->default(0);
            $table->string('status', 40)->default('draft');
            $table->timestamp('published_at')->nullable();
            $table->unsignedInteger('sort_order')->default(0);
            $table->timestamps();
            $table->softDeletes();
            $table->index(['status', 'published_at'], 'testimonials_index_1');
            $table->index(['is_featured', 'sort_order'], 'testimonials_index_2');
        });

        Schema::create('testimonial_assignments', function (Blueprint $table) {
            $table->id();
            $table->foreignId('testimonial_id')->constrained('testimonials', indexName: 'testimonial_assignments_fk_testimonial')->cascadeOnDelete();
            $table->string('assignable_type', 40);
            $table->unsignedBigInteger('assignable_id');
            $table->unsignedInteger('sort_order')->default(0);
            $table->timestamps();
            $table->unique(['assignable_type', 'assignable_id', 'testimonial_id'], 'testimonial_assignments_unique_1');
            $table->index(['assignable_type', 'assignable_id', 'sort_order'], 'testimonial_assignments_index_2');
            $table->index('testimonial_id', 'testimonial_assignments_index_3');
        });

        Schema::create('faq_categories', function (Blueprint $table) {
            $table->id();
            $table->string('name');
            $table->string('slug')->unique();
            $table->text('description')->nullable();
            $table->boolean('is_active')->default(1);
            $table->unsignedInteger('sort_order')->default(0);
            $table->timestamps();
            $table->index(['is_active', 'sort_order'], 'faq_categories_index_1');
        });

        Schema::create('faqs', function (Blueprint $table) {
            $table->id();
            $table->foreignId('faq_category_id')->nullable()->constrained('faq_categories', indexName: 'faqs_fk_faq_category')->nullOnDelete();
            $table->string('question');
            $table->longText('answer');
            $table->string('status', 40)->default('draft');
            $table->timestamp('published_at')->nullable();
            $table->boolean('is_featured')->default(0);
            $table->unsignedInteger('sort_order')->default(0);
            $table->timestamps();
            $table->softDeletes();
            $table->index(['status', 'published_at'], 'faqs_index_1');
            $table->index(['faq_category_id', 'sort_order'], 'faqs_index_2');
            $table->index(['is_featured', 'sort_order'], 'faqs_index_3');
        });

        Schema::create('faq_assignments', function (Blueprint $table) {
            $table->id();
            $table->foreignId('faq_id')->constrained('faqs', indexName: 'faq_assignments_fk_faq')->cascadeOnDelete();
            $table->string('assignable_type', 40);
            $table->unsignedBigInteger('assignable_id');
            $table->unsignedInteger('sort_order')->default(0);
            $table->timestamps();
            $table->unique(['assignable_type', 'assignable_id', 'faq_id'], 'faq_assignments_unique_1');
            $table->index(['assignable_type', 'assignable_id', 'sort_order'], 'faq_assignments_index_2');
            $table->index('faq_id', 'faq_assignments_index_3');
        });

        if (DB::connection()->getDriverName() === 'mysql') {
            DB::statement('ALTER TABLE `page_sections` ADD CONSTRAINT `page_sections_check_1` CHECK ((CASE WHEN page_id IS NULL THEN 0 ELSE 1 END + CASE WHEN service_id IS NULL THEN 0 ELSE 1 END + CASE WHEN industry_id IS NULL THEN 0 ELSE 1 END + CASE WHEN case_study_id IS NULL THEN 0 ELSE 1 END) = 1)');
            DB::statement("ALTER TABLE `page_sections` ADD CONSTRAINT `page_sections_check_2` CHECK (`section_type` IN ('hero', 'introduction', 'business_verticals', 'services_grid', 'industries_grid', 'portfolio_showcase', 'featured_projects', 'statistics', 'why_choose_us', 'mission_vision', 'core_values', 'working_process', 'film_promotion_lifecycle', 'testimonials', 'client_logos', 'faqs', 'image_text', 'video', 'gallery', 'cta', 'contact_information', 'enquiry_form', 'custom_structured', 'overview', 'capabilities', 'offerings', 'benefits', 'deliverables', 'market_challenges', 'marketing_opportunities', 'portfolio_highlights', 'campaign_background', 'research', 'creative_direction', 'execution_timeline', 'results', 'client_feedback'))");
            DB::statement("ALTER TABLE `page_sections` ADD CONSTRAINT `page_sections_check_3` CHECK (`theme_variant` IN ('default', 'light', 'dark'))");
            DB::statement("ALTER TABLE `page_section_items` ADD CONSTRAINT `page_section_items_check_4` CHECK (`item_type` IN ('text', 'slide', 'feature', 'statistic', 'step', 'value', 'mission', 'vision', 'cta', 'link', 'media'))");
            DB::statement("ALTER TABLE `reusable_blocks` ADD CONSTRAINT `reusable_blocks_check_5` CHECK (`block_type` IN ('hero', 'introduction', 'business_verticals', 'services_grid', 'industries_grid', 'portfolio_showcase', 'featured_projects', 'statistics', 'why_choose_us', 'mission_vision', 'core_values', 'working_process', 'film_promotion_lifecycle', 'testimonials', 'client_logos', 'faqs', 'image_text', 'video', 'gallery', 'cta', 'contact_information', 'enquiry_form', 'custom_structured', 'overview', 'capabilities', 'offerings', 'benefits', 'deliverables', 'market_challenges', 'marketing_opportunities', 'portfolio_highlights', 'campaign_background', 'research', 'creative_direction', 'execution_timeline', 'results', 'client_feedback'))");
            DB::statement("ALTER TABLE `reusable_blocks` ADD CONSTRAINT `reusable_blocks_check_6` CHECK (`status` IN ('draft', 'in_review', 'published', 'archived'))");
            DB::statement('ALTER TABLE `content_revisions` ADD CONSTRAINT `content_revisions_check_7` CHECK (version_number > 0)');
            DB::statement('ALTER TABLE `testimonials` ADD CONSTRAINT `testimonials_check_8` CHECK (rating IS NULL OR rating BETWEEN 1 AND 5)');
            DB::statement("ALTER TABLE `testimonials` ADD CONSTRAINT `testimonials_check_9` CHECK (`approval_status` IN ('pending', 'approved', 'rejected'))");
            DB::statement("ALTER TABLE `testimonials` ADD CONSTRAINT `testimonials_check_10` CHECK (`status` IN ('draft', 'in_review', 'published', 'archived'))");
            DB::statement("ALTER TABLE `faqs` ADD CONSTRAINT `faqs_check_11` CHECK (`status` IN ('draft', 'in_review', 'published', 'archived'))");
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('faq_assignments');
        Schema::dropIfExists('faqs');
        Schema::dropIfExists('faq_categories');
        Schema::dropIfExists('testimonial_assignments');
        Schema::dropIfExists('testimonials');
        Schema::dropIfExists('content_revisions');
        Schema::dropIfExists('page_section_reusable_blocks');
        Schema::dropIfExists('reusable_blocks');
        Schema::dropIfExists('page_section_items');
        Schema::dropIfExists('page_sections');
    }
};
