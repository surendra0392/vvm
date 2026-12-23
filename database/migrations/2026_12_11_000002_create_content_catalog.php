<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('pages', function (Blueprint $table) {
            $table->id();
            $table->string('title');
            $table->string('slug')->unique();
            $table->string('internal_name')->nullable();
            $table->string('page_type', 40);
            $table->string('template_key', 80);
            $table->text('excerpt')->nullable();
            $table->string('status', 40)->default('draft');
            $table->timestamp('published_at')->nullable();
            $table->foreignId('created_by_admin_id')->nullable()->constrained('admins', indexName: 'pages_fk_created_by_admin')->nullOnDelete();
            $table->foreignId('updated_by_admin_id')->nullable()->constrained('admins', indexName: 'pages_fk_updated_by_admin')->nullOnDelete();
            $table->foreignId('published_by_admin_id')->nullable()->constrained('admins', indexName: 'pages_fk_published_by_admin')->nullOnDelete();
            $table->timestamps();
            $table->softDeletes();
            $table->index(['status', 'published_at'], 'pages_index_1');
            $table->string('singleton_page_type', 40)->nullable()->storedAs("CASE WHEN page_type IN ('home', 'about', 'services', 'industries', 'portfolio', 'film-promotions', 'contact') THEN page_type ELSE NULL END");
            $table->unique('singleton_page_type', 'pages_singleton_unique');
        });

        Schema::create('services', function (Blueprint $table) {
            $table->id();
            $table->string('name');
            $table->string('slug')->unique();
            $table->text('short_description')->nullable();
            $table->text('introduction')->nullable();
            $table->longText('description')->nullable();
            $table->string('eyebrow')->nullable();
            $table->string('hero_heading')->nullable();
            $table->text('hero_description')->nullable();
            $table->string('icon_key', 80)->nullable();
            $table->string('template_key', 80);
            $table->string('destination_type', 40)->default('detail');
            $table->string('destination_url', 2048)->nullable();
            $table->boolean('is_featured')->default(0);
            $table->string('status', 40)->default('draft');
            $table->timestamp('published_at')->nullable();
            $table->unsignedInteger('sort_order')->default(0);
            $table->foreignId('created_by_admin_id')->nullable()->constrained('admins', indexName: 'services_fk_created_by_admin')->nullOnDelete();
            $table->foreignId('updated_by_admin_id')->nullable()->constrained('admins', indexName: 'services_fk_updated_by_admin')->nullOnDelete();
            $table->timestamps();
            $table->softDeletes();
            $table->index(['status', 'published_at'], 'services_index_1');
            $table->index(['is_featured', 'sort_order'], 'services_index_2');
        });

        Schema::create('industries', function (Blueprint $table) {
            $table->id();
            $table->string('name');
            $table->string('slug')->unique();
            $table->text('short_description')->nullable();
            $table->text('introduction')->nullable();
            $table->longText('description')->nullable();
            $table->string('eyebrow')->nullable();
            $table->string('hero_heading')->nullable();
            $table->text('hero_description')->nullable();
            $table->string('icon_key', 80)->nullable();
            $table->string('template_key', 80);
            $table->boolean('is_featured')->default(0);
            $table->string('status', 40)->default('draft');
            $table->timestamp('published_at')->nullable();
            $table->unsignedInteger('sort_order')->default(0);
            $table->foreignId('created_by_admin_id')->nullable()->constrained('admins', indexName: 'industries_fk_created_by_admin')->nullOnDelete();
            $table->foreignId('updated_by_admin_id')->nullable()->constrained('admins', indexName: 'industries_fk_updated_by_admin')->nullOnDelete();
            $table->timestamps();
            $table->softDeletes();
            $table->index(['status', 'published_at'], 'industries_index_1');
            $table->index(['is_featured', 'sort_order'], 'industries_index_2');
        });

        Schema::create('industry_service', function (Blueprint $table) {
            $table->foreignId('industry_id')->constrained('industries', indexName: 'industry_service_fk_industry')->cascadeOnDelete();
            $table->foreignId('service_id')->constrained('services', indexName: 'industry_service_fk_service')->cascadeOnDelete();
            $table->unsignedInteger('sort_order')->default(0);
            $table->boolean('is_highlighted')->default(0);
            $table->timestamps();
            $table->primary(['industry_id', 'service_id'], 'industry_service_primary_1');
            $table->index(['industry_id', 'sort_order'], 'industry_service_index_2');
            $table->index('service_id', 'industry_service_index_3');
        });

        Schema::create('related_services', function (Blueprint $table) {
            $table->foreignId('service_id')->constrained('services', indexName: 'related_services_fk_service');
            $table->foreignId('related_service_id')->constrained('services', indexName: 'related_services_fk_related_service');
            $table->unsignedInteger('sort_order')->default(0);
            $table->timestamps();
            $table->primary(['service_id', 'related_service_id'], 'related_services_primary_1');
            $table->index('related_service_id', 'related_services_index_2');
        });

        Schema::create('clients', function (Blueprint $table) {
            $table->id();
            $table->string('name');
            $table->string('slug')->unique();
            $table->text('short_description')->nullable();
            $table->foreignId('industry_id')->nullable()->constrained('industries', indexName: 'clients_fk_industry')->nullOnDelete();
            $table->string('website_url', 2048)->nullable();
            $table->string('location')->nullable();
            $table->boolean('is_featured')->default(0);
            $table->boolean('is_public')->default(0);
            $table->timestamp('logo_publication_approved_at')->nullable();
            $table->unsignedInteger('sort_order')->default(0);
            $table->string('status', 40)->default('active');
            $table->timestamps();
            $table->softDeletes();
            $table->index(['status', 'is_public'], 'clients_index_1');
            $table->index(['is_featured', 'sort_order'], 'clients_index_2');
        });

        Schema::create('partners', function (Blueprint $table) {
            $table->id();
            $table->string('name');
            $table->string('slug')->unique();
            $table->string('partner_type', 80);
            $table->text('description')->nullable();
            $table->string('website_url', 2048)->nullable();
            $table->boolean('is_featured')->default(0);
            $table->boolean('is_public')->default(0);
            $table->timestamp('logo_publication_approved_at')->nullable();
            $table->unsignedInteger('sort_order')->default(0);
            $table->string('status', 40)->default('active');
            $table->timestamps();
            $table->softDeletes();
            $table->index(['status', 'is_public'], 'partners_index_1');
            $table->index(['is_featured', 'sort_order'], 'partners_index_2');
        });

        if (DB::connection()->getDriverName() === 'mysql') {
            DB::statement("ALTER TABLE `pages` ADD CONSTRAINT `pages_check_1` CHECK (`page_type` IN ('home', 'about', 'services', 'industries', 'portfolio', 'film-promotions', 'contact', 'legal', 'custom'))");
            DB::statement("ALTER TABLE `pages` ADD CONSTRAINT `pages_check_2` CHECK (`status` IN ('draft', 'in_review', 'published', 'archived'))");
            DB::statement("ALTER TABLE `services` ADD CONSTRAINT `services_check_3` CHECK ((destination_type = 'detail' AND destination_url IS NULL) OR (destination_type = 'dedicated_page' AND destination_url IS NOT NULL))");
            DB::statement("ALTER TABLE `services` ADD CONSTRAINT `services_check_4` CHECK (`destination_type` IN ('detail', 'dedicated_page'))");
            DB::statement("ALTER TABLE `services` ADD CONSTRAINT `services_check_5` CHECK (`status` IN ('draft', 'in_review', 'published', 'archived'))");
            DB::statement("ALTER TABLE `industries` ADD CONSTRAINT `industries_check_6` CHECK (`status` IN ('draft', 'in_review', 'published', 'archived'))");
            DB::statement('ALTER TABLE `related_services` ADD CONSTRAINT `related_services_check_7` CHECK (service_id <> related_service_id)');
            DB::statement("ALTER TABLE `clients` ADD CONSTRAINT `clients_check_8` CHECK (`status` IN ('active', 'inactive', 'archived'))");
            DB::statement("ALTER TABLE `partners` ADD CONSTRAINT `partners_check_9` CHECK (`status` IN ('active', 'inactive', 'archived'))");
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('partners');
        Schema::dropIfExists('clients');
        Schema::dropIfExists('related_services');
        Schema::dropIfExists('industry_service');
        Schema::dropIfExists('industries');
        Schema::dropIfExists('services');
        Schema::dropIfExists('pages');
    }
};
