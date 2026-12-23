<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('menus', function (Blueprint $table) {
            $table->id();
            $table->string('name');
            $table->string('menu_key', 80)->unique();
            $table->string('location', 40)->unique();
            $table->boolean('is_active')->default(1);
            $table->timestamps();
        });

        Schema::create('menu_items', function (Blueprint $table) {
            $table->id();
            $table->foreignId('menu_id')->constrained('menus', indexName: 'menu_items_fk_menu')->cascadeOnDelete();
            $table->unsignedBigInteger('parent_id')->nullable();
            $table->string('label');
            $table->string('link_type', 40);
            $table->string('linkable_type', 40)->nullable();
            $table->unsignedBigInteger('linkable_id')->nullable();
            $table->string('url', 2048)->nullable();
            $table->string('icon_key', 80)->nullable();
            $table->string('css_variant', 80)->nullable();
            $table->string('target', 40)->default('_self');
            $table->string('rel', 120)->nullable();
            $table->unsignedInteger('sort_order')->default(0);
            $table->boolean('is_enabled')->default(1);
            $table->timestamps();
            $table->unique(['menu_id', 'id'], 'menu_items_unique_1');
            $table->foreign(['menu_id', 'parent_id'], 'menu_items_owner_fk')->references(['menu_id', 'id'])->on('menu_items')->restrictOnDelete();
            $table->index(['menu_id', 'parent_id', 'sort_order'], 'menu_items_index_2');
            $table->index(['linkable_type', 'linkable_id'], 'menu_items_index_3');
        });

        Schema::create('seo_metadata', function (Blueprint $table) {
            $table->id();
            $table->string('seoable_type', 40);
            $table->unsignedBigInteger('seoable_id');
            $table->string('meta_title')->nullable();
            $table->text('meta_description')->nullable();
            $table->string('canonical_url', 2048)->nullable();
            $table->string('og_title')->nullable();
            $table->text('og_description')->nullable();
            $table->foreignId('og_image_media_asset_id')->nullable()->constrained('media_assets', indexName: 'seo_metadata_fk_og_image_media_asset')->nullOnDelete();
            $table->string('twitter_title')->nullable();
            $table->text('twitter_description')->nullable();
            $table->foreignId('twitter_image_media_asset_id')->nullable()->constrained('media_assets', indexName: 'seo_metadata_fk_twitter_image_media_asset')->nullOnDelete();
            $table->boolean('robots_index')->default(0);
            $table->boolean('robots_follow')->default(0);
            $table->boolean('include_in_sitemap')->default(0);
            $table->json('structured_data')->nullable();
            $table->decimal('sitemap_priority', 5, 4)->nullable();
            $table->string('sitemap_change_frequency', 40)->nullable();
            $table->timestamps();
            $table->unique(['seoable_type', 'seoable_id'], 'seo_metadata_unique_1');
        });

        Schema::create('redirects', function (Blueprint $table) {
            $table->id();
            $table->string('source_path')->unique();
            $table->string('destination', 255);
            $table->unsignedSmallInteger('status_code')->default(301);
            $table->boolean('is_active')->default(1);
            $table->unsignedBigInteger('hit_count')->default(0);
            $table->timestamp('last_hit_at')->nullable();
            $table->foreignId('created_by_admin_id')->nullable()->constrained('admins', indexName: 'redirects_fk_created_by_admin')->nullOnDelete();
            $table->timestamps();
        });

        Schema::create('settings', function (Blueprint $table) {
            $table->id();
            $table->string('group', 40);
            $table->string('key', 120);
            $table->json('value')->nullable();
            $table->string('value_type', 40);
            $table->foreignId('media_asset_id')->nullable()->constrained('media_assets')->restrictOnDelete();
            $table->text('description')->nullable();
            $table->boolean('is_public')->default(0);
            $table->boolean('is_editable')->default(1);
            $table->foreignId('updated_by_admin_id')->nullable()->constrained('admins', indexName: 'settings_fk_updated_by_admin')->nullOnDelete();
            $table->timestamps();
            $table->unique(['group', 'key'], 'settings_unique_1');
        });

        Schema::create('activity_logs', function (Blueprint $table) {
            $table->id();
            $table->string('actor_type', 40)->nullable();
            $table->foreignId('actor_id')->nullable()->constrained('admins', indexName: 'activity_logs_fk_actor')->nullOnDelete();
            $table->string('event', 40);
            $table->string('subject_type', 40)->nullable();
            $table->unsignedBigInteger('subject_id')->nullable();
            $table->string('module', 80);
            $table->text('description')->nullable();
            $table->json('old_values')->nullable();
            $table->json('new_values')->nullable();
            $table->string('request_identifier', 80)->nullable();
            $table->timestamp('created_at');
            $table->index(['event', 'created_at'], 'activity_logs_index_1');
            $table->index('created_at', 'activity_logs_index_2');
            $table->index(['subject_type', 'subject_id'], 'activity_logs_index_3');
            $table->index('request_identifier', 'activity_logs_index_4');
        });

        if (DB::connection()->getDriverName() === 'mysql') {
            DB::statement("ALTER TABLE `menus` ADD CONSTRAINT `menus_check_1` CHECK (`location` IN ('primary_header', 'footer_services', 'footer_company', 'footer_legal'))");
            DB::statement('ALTER TABLE `menu_items` ADD CONSTRAINT `menu_items_check_2` CHECK ((linkable_type IS NULL AND linkable_id IS NULL) OR (linkable_type IS NOT NULL AND linkable_id IS NOT NULL))');
            DB::statement("ALTER TABLE `menu_items` ADD CONSTRAINT `menu_items_check_3` CHECK (`link_type` IN ('internal_page', 'service', 'industry', 'portfolio_project', 'internal_url', 'external_url'))");
            DB::statement("ALTER TABLE `menu_items` ADD CONSTRAINT `menu_items_check_4` CHECK (`target` IN ('_self', '_blank'))");
            DB::statement('ALTER TABLE `seo_metadata` ADD CONSTRAINT `seo_metadata_check_5` CHECK (sitemap_priority IS NULL OR sitemap_priority BETWEEN 0 AND 1)');
            DB::statement("ALTER TABLE `seo_metadata` ADD CONSTRAINT `seo_metadata_check_6` CHECK (`sitemap_change_frequency` IN ('always', 'hourly', 'daily', 'weekly', 'monthly', 'yearly', 'never'))");
            DB::statement('ALTER TABLE `redirects` ADD CONSTRAINT `redirects_check_7` CHECK (status_code IN (301, 302))');
            DB::statement('ALTER TABLE `redirects` ADD CONSTRAINT `redirects_check_8` CHECK (source_path <> destination)');
            DB::statement("ALTER TABLE `settings` ADD CONSTRAINT `settings_check_9` CHECK (`group` IN ('company', 'branding', 'social_media', 'website', 'seo', 'enquiries', 'analytics'))");
            DB::statement("ALTER TABLE `settings` ADD CONSTRAINT `settings_check_10` CHECK (`value_type` IN ('string', 'integer', 'boolean', 'object', 'array', 'media_asset'))");
            DB::statement("ALTER TABLE `activity_logs` ADD CONSTRAINT `activity_logs_check_11` CHECK (`event` IN ('record_created', 'record_updated', 'record_deleted', 'record_restored', 'content_published', 'content_unpublished', 'administrator_created', 'role_assigned', 'permission_changed', 'enquiry_assigned', 'lead_status_changed', 'settings_updated', 'media_uploaded', 'media_removed'))");
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('activity_logs');
        Schema::dropIfExists('settings');
        Schema::dropIfExists('redirects');
        Schema::dropIfExists('seo_metadata');
        Schema::dropIfExists('menu_items');
        Schema::dropIfExists('menus');
    }
};
