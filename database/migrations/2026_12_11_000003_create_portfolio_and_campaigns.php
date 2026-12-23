<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('portfolio_categories', function (Blueprint $table) {
            $table->id();
            $table->string('name');
            $table->string('slug')->unique();
            $table->text('description')->nullable();
            $table->unsignedInteger('sort_order')->default(0);
            $table->boolean('is_active')->default(1);
            $table->timestamps();
            $table->index(['is_active', 'sort_order'], 'portfolio_categories_index_1');
        });

        Schema::create('portfolio_projects', function (Blueprint $table) {
            $table->id();
            $table->string('title');
            $table->string('slug')->unique();
            $table->foreignId('client_id')->nullable()->constrained('clients', indexName: 'portfolio_projects_fk_client')->nullOnDelete();
            $table->string('display_client_name')->nullable();
            $table->text('short_description')->nullable();
            $table->longText('overview')->nullable();
            $table->string('project_type', 80);
            $table->string('location')->nullable();
            $table->date('project_date')->nullable();
            $table->date('started_at')->nullable();
            $table->date('completed_at')->nullable();
            $table->string('external_project_url', 2048)->nullable();
            $table->string('confidentiality_level', 40)->default('private');
            $table->boolean('is_featured')->default(0);
            $table->boolean('is_demo')->default(0);
            $table->string('status', 40)->default('draft');
            $table->timestamp('published_at')->nullable();
            $table->unsignedInteger('sort_order')->default(0);
            $table->foreignId('created_by_admin_id')->nullable()->constrained('admins', indexName: 'portfolio_projects_fk_created_by_admin')->nullOnDelete();
            $table->foreignId('updated_by_admin_id')->nullable()->constrained('admins', indexName: 'portfolio_projects_fk_updated_by_admin')->nullOnDelete();
            $table->timestamps();
            $table->softDeletes();
            $table->index(['status', 'published_at'], 'portfolio_projects_index_1');
            $table->index(['is_featured', 'sort_order'], 'portfolio_projects_index_2');
        });

        Schema::create('portfolio_category_project', function (Blueprint $table) {
            $table->foreignId('portfolio_category_id')->constrained('portfolio_categories', indexName: 'portfolio_category_project_fk_portfolio_category')->cascadeOnDelete();
            $table->foreignId('portfolio_project_id')->constrained('portfolio_projects', indexName: 'portfolio_category_project_fk_portfolio_project')->cascadeOnDelete();
            $table->unsignedInteger('sort_order')->default(0);
            $table->timestamps();
            $table->primary(['portfolio_category_id', 'portfolio_project_id'], 'portfolio_category_project_primary_1');
            $table->index(['portfolio_project_id', 'sort_order'], 'portfolio_category_project_index_2');
        });

        Schema::create('portfolio_project_service', function (Blueprint $table) {
            $table->foreignId('portfolio_project_id')->constrained('portfolio_projects', indexName: 'portfolio_project_service_fk_portfolio_project')->cascadeOnDelete();
            $table->foreignId('service_id')->constrained('services', indexName: 'portfolio_project_service_fk_service')->cascadeOnDelete();
            $table->unsignedInteger('sort_order')->default(0);
            $table->timestamps();
            $table->primary(['portfolio_project_id', 'service_id'], 'portfolio_project_service_primary_1');
            $table->index(['portfolio_project_id', 'sort_order'], 'portfolio_project_service_index_2');
            $table->index('service_id', 'portfolio_project_service_index_3');
        });

        Schema::create('industry_portfolio_project', function (Blueprint $table) {
            $table->foreignId('industry_id')->constrained('industries', indexName: 'industry_portfolio_project_fk_industry')->cascadeOnDelete();
            $table->foreignId('portfolio_project_id')->constrained('portfolio_projects', indexName: 'industry_portfolio_project_fk_portfolio_project')->cascadeOnDelete();
            $table->unsignedInteger('sort_order')->default(0);
            $table->timestamps();
            $table->primary(['industry_id', 'portfolio_project_id'], 'industry_portfolio_project_primary_1');
            $table->index(['industry_id', 'sort_order'], 'industry_portfolio_project_index_2');
            $table->index('portfolio_project_id', 'industry_portfolio_project_index_3');
        });

        Schema::create('case_studies', function (Blueprint $table) {
            $table->id();
            $table->foreignId('portfolio_project_id')->unique()->constrained('portfolio_projects', indexName: 'case_studies_fk_portfolio_project')->cascadeOnDelete();
            $table->longText('challenge')->nullable();
            $table->longText('objectives')->nullable();
            $table->longText('strategy')->nullable();
            $table->longText('execution')->nullable();
            $table->longText('outcomes')->nullable();
            $table->longText('conclusion')->nullable();
            $table->string('status', 40)->default('draft');
            $table->timestamp('published_at')->nullable();
            $table->timestamps();
            $table->index(['status', 'published_at'], 'case_studies_index_1');
        });

        Schema::create('project_metrics', function (Blueprint $table) {
            $table->id();
            $table->foreignId('portfolio_project_id')->constrained('portfolio_projects', indexName: 'project_metrics_fk_portfolio_project')->cascadeOnDelete();
            $table->string('label');
            $table->decimal('numeric_value', 18, 4)->nullable();
            $table->string('display_value')->nullable();
            $table->string('unit', 40)->nullable();
            $table->string('measurement_period')->nullable();
            $table->text('source_description')->nullable();
            $table->string('verification_status', 40)->default('pending');
            $table->timestamp('verified_at')->nullable();
            $table->foreignId('verified_by_admin_id')->nullable()->constrained('admins', indexName: 'project_metrics_fk_verified_by_admin')->nullOnDelete();
            $table->boolean('is_public')->default(0);
            $table->unsignedInteger('sort_order')->default(0);
            $table->timestamps();
            $table->index(['portfolio_project_id', 'sort_order'], 'project_metrics_index_1');
        });

        Schema::create('film_campaigns', function (Blueprint $table) {
            $table->id();
            $table->string('title');
            $table->string('slug')->unique();
            $table->string('film_title');
            $table->string('production_house')->nullable();
            $table->foreignId('client_id')->nullable()->constrained('clients', indexName: 'film_campaigns_fk_client')->nullOnDelete();
            $table->foreignId('portfolio_project_id')->nullable()->constrained('portfolio_projects', indexName: 'film_campaigns_fk_portfolio_project')->nullOnDelete();
            $table->string('language', 80)->nullable();
            $table->string('genre', 80)->nullable();
            $table->date('release_date')->nullable();
            $table->date('campaign_start_date')->nullable();
            $table->date('campaign_end_date')->nullable();
            $table->longText('campaign_overview')->nullable();
            $table->text('campaign_objectives')->nullable();
            $table->text('distribution_notes')->nullable();
            $table->string('campaign_status', 40)->default('planned');
            $table->string('publication_status', 40)->default('draft');
            $table->timestamp('published_at')->nullable();
            $table->boolean('is_featured')->default(0);
            $table->boolean('is_demo')->default(0);
            $table->unsignedInteger('sort_order')->default(0);
            $table->foreignId('created_by_admin_id')->nullable()->constrained('admins', indexName: 'film_campaigns_fk_created_by_admin')->nullOnDelete();
            $table->foreignId('updated_by_admin_id')->nullable()->constrained('admins', indexName: 'film_campaigns_fk_updated_by_admin')->nullOnDelete();
            $table->timestamps();
            $table->softDeletes();
            $table->index(['campaign_status', 'release_date'], 'film_campaigns_index_1');
            $table->index(['publication_status', 'published_at'], 'film_campaigns_index_2');
            $table->index(['is_featured', 'sort_order'], 'film_campaigns_index_3');
        });

        Schema::create('film_campaign_stages', function (Blueprint $table) {
            $table->id();
            $table->foreignId('film_campaign_id')->constrained('film_campaigns', indexName: 'film_campaign_stages_fk_film_campaign')->cascadeOnDelete();
            $table->string('stage_type', 40);
            $table->string('title');
            $table->text('description')->nullable();
            $table->date('start_date')->nullable();
            $table->date('end_date')->nullable();
            $table->string('status', 40)->default('planned');
            $table->unsignedInteger('sort_order')->default(0);
            $table->timestamps();
            $table->unique(['film_campaign_id', 'id'], 'film_campaign_stages_unique_1');
            $table->index(['film_campaign_id', 'sort_order'], 'film_campaign_stages_index_2');
        });

        Schema::create('film_campaign_activities', function (Blueprint $table) {
            $table->id();
            $table->foreignId('film_campaign_id')->constrained('film_campaigns', indexName: 'film_campaign_activities_fk_film_campaign')->cascadeOnDelete();
            $table->unsignedBigInteger('film_campaign_stage_id')->nullable();
            $table->string('activity_type', 40);
            $table->string('title');
            $table->text('description')->nullable();
            $table->timestamp('scheduled_at')->nullable();
            $table->timestamp('completed_at')->nullable();
            $table->string('status', 40)->default('planned');
            $table->string('external_url', 2048)->nullable();
            $table->boolean('is_public')->default(0);
            $table->unsignedInteger('sort_order')->default(0);
            $table->timestamps();
            $table->foreign(['film_campaign_id', 'film_campaign_stage_id'], 'film_campaign_activities_owner_fk')->references(['film_campaign_id', 'id'])->on('film_campaign_stages')->restrictOnDelete();
            $table->index(['film_campaign_id', 'sort_order'], 'film_campaign_activities_index_1');
            $table->index('film_campaign_stage_id', 'film_campaign_activities_index_2');
        });

        Schema::create('film_campaign_service', function (Blueprint $table) {
            $table->foreignId('film_campaign_id')->constrained('film_campaigns', indexName: 'film_campaign_service_fk_film_campaign')->cascadeOnDelete();
            $table->foreignId('service_id')->constrained('services', indexName: 'film_campaign_service_fk_service')->cascadeOnDelete();
            $table->unsignedInteger('sort_order')->default(0);
            $table->timestamps();
            $table->primary(['film_campaign_id', 'service_id'], 'film_campaign_service_primary_1');
            $table->index(['film_campaign_id', 'sort_order'], 'film_campaign_service_index_2');
            $table->index('service_id', 'film_campaign_service_index_3');
        });

        Schema::create('film_campaign_metrics', function (Blueprint $table) {
            $table->id();
            $table->foreignId('film_campaign_id')->constrained('film_campaigns', indexName: 'film_campaign_metrics_fk_film_campaign')->cascadeOnDelete();
            $table->string('label');
            $table->decimal('numeric_value', 18, 4)->nullable();
            $table->string('display_value')->nullable();
            $table->string('unit', 40)->nullable();
            $table->string('measurement_period')->nullable();
            $table->text('source_description')->nullable();
            $table->string('verification_status', 40)->default('pending');
            $table->timestamp('verified_at')->nullable();
            $table->foreignId('verified_by_admin_id')->nullable()->constrained('admins', indexName: 'film_campaign_metrics_fk_verified_by_admin')->nullOnDelete();
            $table->boolean('is_public')->default(0);
            $table->unsignedInteger('sort_order')->default(0);
            $table->timestamps();
            $table->index(['film_campaign_id', 'sort_order'], 'film_campaign_metrics_index_1');
        });

        if (DB::connection()->getDriverName() === 'mysql') {
            DB::statement('ALTER TABLE `portfolio_projects` ADD CONSTRAINT `portfolio_projects_check_1` CHECK (completed_at IS NULL OR started_at IS NULL OR completed_at >= started_at)');
            DB::statement("ALTER TABLE `portfolio_projects` ADD CONSTRAINT `portfolio_projects_check_2` CHECK (`confidentiality_level` IN ('public', 'private', 'confidential'))");
            DB::statement("ALTER TABLE `portfolio_projects` ADD CONSTRAINT `portfolio_projects_check_3` CHECK (`status` IN ('draft', 'in_review', 'published', 'archived'))");
            DB::statement("ALTER TABLE `case_studies` ADD CONSTRAINT `case_studies_check_4` CHECK (`status` IN ('draft', 'in_review', 'published', 'archived'))");
            DB::statement("ALTER TABLE `project_metrics` ADD CONSTRAINT `project_metrics_check_5` CHECK (`verification_status` IN ('pending', 'verified', 'rejected'))");
            DB::statement('ALTER TABLE `film_campaigns` ADD CONSTRAINT `film_campaigns_check_6` CHECK (campaign_end_date IS NULL OR campaign_start_date IS NULL OR campaign_end_date >= campaign_start_date)');
            DB::statement("ALTER TABLE `film_campaigns` ADD CONSTRAINT `film_campaigns_check_7` CHECK (`campaign_status` IN ('planned', 'in_progress', 'completed', 'cancelled', 'archived'))");
            DB::statement("ALTER TABLE `film_campaigns` ADD CONSTRAINT `film_campaigns_check_8` CHECK (`publication_status` IN ('draft', 'in_review', 'published', 'archived'))");
            DB::statement('ALTER TABLE `film_campaign_stages` ADD CONSTRAINT `film_campaign_stages_check_9` CHECK (end_date IS NULL OR start_date IS NULL OR end_date >= start_date)');
            DB::statement("ALTER TABLE `film_campaign_stages` ADD CONSTRAINT `film_campaign_stages_check_10` CHECK (`stage_type` IN ('pre_release', 'theatrical_release', 'post_release'))");
            DB::statement("ALTER TABLE `film_campaign_stages` ADD CONSTRAINT `film_campaign_stages_check_11` CHECK (`status` IN ('planned', 'in_progress', 'completed', 'cancelled'))");
            DB::statement("ALTER TABLE `film_campaign_activities` ADD CONSTRAINT `film_campaign_activities_check_12` CHECK (`activity_type` IN ('first_look_launch', 'poster_launch', 'teaser_promotion', 'trailer_promotion', 'social_media_campaign', 'influencer_collaboration', 'celebrity_collaboration', 'press_meet', 'media_interview', 'premiere_event', 'theatrical_promotion', 'audience_reaction_campaign', 'post_release_promotion'))");
            DB::statement("ALTER TABLE `film_campaign_activities` ADD CONSTRAINT `film_campaign_activities_check_13` CHECK (`status` IN ('planned', 'in_progress', 'completed', 'cancelled'))");
            DB::statement("ALTER TABLE `film_campaign_metrics` ADD CONSTRAINT `film_campaign_metrics_check_14` CHECK (`verification_status` IN ('pending', 'verified', 'rejected'))");
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('film_campaign_metrics');
        Schema::dropIfExists('film_campaign_service');
        Schema::dropIfExists('film_campaign_activities');
        Schema::dropIfExists('film_campaign_stages');
        Schema::dropIfExists('film_campaigns');
        Schema::dropIfExists('project_metrics');
        Schema::dropIfExists('case_studies');
        Schema::dropIfExists('industry_portfolio_project');
        Schema::dropIfExists('portfolio_project_service');
        Schema::dropIfExists('portfolio_category_project');
        Schema::dropIfExists('portfolio_projects');
        Schema::dropIfExists('portfolio_categories');
    }
};
