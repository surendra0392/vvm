<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('seo_metadata', function (Blueprint $table) {
            $table->string('twitter_card_type', 40)->nullable()->after('twitter_description');
            $table->string('robots_mode', 20)->default('inherit')->after('robots_follow');
        });

        Schema::table('redirects', function (Blueprint $table) {
            $table->string('destination', 2048)->change();
            $table->string('description', 500)->nullable()->after('status_code');
            $table->foreignId('updated_by_admin_id')
                ->nullable()
                ->after('created_by_admin_id')
                ->constrained('admins', indexName: 'redirects_fk_updated_by_admin')
                ->nullOnDelete();
        });

        Schema::table('menus', function (Blueprint $table) {
            $table->json('draft_items')->nullable()->after('is_active');
            $table->boolean('has_unpublished_changes')->default(false)->after('draft_items');
            $table->timestamp('published_at')->nullable()->after('has_unpublished_changes');
            $table->foreignId('published_by_admin_id')
                ->nullable()
                ->after('published_at')
                ->constrained('admins', indexName: 'menus_fk_published_by_admin')
                ->nullOnDelete();
        });

        if (DB::connection()->getDriverName() === 'mysql') {
            $version = (string) (data_get(DB::selectOne('SELECT VERSION() AS version'), 'version') ?? '');
            $dropKeyword = str_contains(strtolower($version), 'mariadb') ? 'DROP CONSTRAINT' : 'DROP CHECK';
            DB::statement("ALTER TABLE `seo_metadata` ADD CONSTRAINT `seo_metadata_check_7` CHECK (`robots_mode` IN ('inherit', 'index', 'noindex'))");
            DB::statement("ALTER TABLE `settings` {$dropKeyword} `settings_check_9`");
            DB::statement("ALTER TABLE `settings` ADD CONSTRAINT `settings_check_9` CHECK (`group` IN ('company', 'branding', 'social_media', 'website', 'seo', 'enquiries', 'analytics', 'privacy', 'system'))");
        }
    }

    public function down(): void
    {
        if (DB::connection()->getDriverName() === 'mysql') {
            $version = (string) (data_get(DB::selectOne('SELECT VERSION() AS version'), 'version') ?? '');
            $dropKeyword = str_contains(strtolower($version), 'mariadb') ? 'DROP CONSTRAINT' : 'DROP CHECK';
            DB::statement("ALTER TABLE `seo_metadata` {$dropKeyword} `seo_metadata_check_7`");
            DB::statement("ALTER TABLE `settings` {$dropKeyword} `settings_check_9`");
            DB::statement("ALTER TABLE `settings` ADD CONSTRAINT `settings_check_9` CHECK (`group` IN ('company', 'branding', 'social_media', 'website', 'seo', 'enquiries', 'analytics'))");
        }

        Schema::table('menus', function (Blueprint $table) {
            $table->dropForeign('menus_fk_published_by_admin');
            $table->dropColumn([
                'draft_items',
                'has_unpublished_changes',
                'published_at',
                'published_by_admin_id',
            ]);
        });

        Schema::table('redirects', function (Blueprint $table) {
            $table->dropForeign('redirects_fk_updated_by_admin');
            $table->dropColumn(['description', 'updated_by_admin_id']);
            $table->string('destination', 255)->change();
        });

        Schema::table('seo_metadata', function (Blueprint $table) {
            $table->dropColumn(['twitter_card_type', 'robots_mode']);
        });
    }
};
