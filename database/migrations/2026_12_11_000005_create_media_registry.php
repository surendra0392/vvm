<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('media_assets', function (Blueprint $table) {
            $table->id();
            $table->string('asset_key')->unique();
            $table->string('title');
            $table->string('original_filename');
            $table->text('description')->nullable();
            $table->text('alt_text')->nullable();
            $table->text('caption')->nullable();
            $table->string('credit')->nullable();
            $table->text('copyright_information')->nullable();
            $table->string('source_type', 40)->default('other');
            $table->string('asset_category', 80);
            $table->string('asset_status', 40)->default('pending_import');
            $table->string('mime_type', 120)->nullable();
            $table->unsignedInteger('width')->nullable();
            $table->unsignedInteger('height')->nullable();
            $table->unsignedBigInteger('file_size')->nullable();
            $table->string('checksum', 64)->nullable();
            $table->decimal('focal_point_x', 5, 4)->nullable();
            $table->decimal('focal_point_y', 5, 4)->nullable();
            $table->string('visibility', 40)->default('private');
            $table->foreignId('uploaded_by_admin_id')->nullable()->constrained('admins', indexName: 'media_assets_fk_uploaded_by_admin')->nullOnDelete();
            $table->timestamps();
            $table->softDeletes();
            $table->index(['asset_category', 'asset_status'], 'media_assets_index_1');
            $table->index(['asset_status', 'visibility'], 'media_assets_index_2');
        });

        Schema::create('media_assignments', function (Blueprint $table) {
            $table->id();
            $table->foreignId('media_asset_id')->constrained('media_assets', indexName: 'media_assignments_fk_media_asset')->restrictOnDelete();
            $table->string('assignable_type', 40);
            $table->unsignedBigInteger('assignable_id');
            $table->string('collection_key', 40);
            $table->unsignedInteger('sort_order')->default(0);
            $table->text('alt_text_override')->nullable();
            $table->text('caption_override')->nullable();
            $table->json('configuration')->nullable();
            $table->timestamps();
            $table->unique(['assignable_type', 'assignable_id', 'collection_key', 'media_asset_id'], 'media_assignments_unique_1');
            $table->index(['assignable_type', 'assignable_id', 'collection_key', 'sort_order'], 'media_assignments_index_2');
            $table->index('media_asset_id', 'media_assignments_index_3');
            $table->string('singleton_collection', 40)->nullable()->storedAs("CASE WHEN collection_key IN ('hero', 'mobile_hero', 'card', 'featured', 'logo', 'poster', 'thumbnail', 'avatar', 'video') THEN collection_key ELSE NULL END");
            $table->unique(['assignable_type', 'assignable_id', 'singleton_collection'], 'media_assignments_singleton_unique');
        });

        if (DB::connection()->getDriverName() === 'mysql') {
            DB::statement('ALTER TABLE `media_assets` ADD CONSTRAINT `media_assets_check_1` CHECK ((focal_point_x IS NULL OR focal_point_x BETWEEN 0 AND 1) AND (focal_point_y IS NULL OR focal_point_y BETWEEN 0 AND 1))');
            DB::statement("ALTER TABLE `media_assets` ADD CONSTRAINT `media_assets_check_2` CHECK (`source_type` IN ('generated', 'client_supplied', 'licensed_stock', 'original_production', 'other'))");
            DB::statement("ALTER TABLE `media_assets` ADD CONSTRAINT `media_assets_check_3` CHECK (`asset_status` IN ('pending_import', 'active', 'archived'))");
            DB::statement("ALTER TABLE `media_assets` ADD CONSTRAINT `media_assets_check_4` CHECK (`visibility` IN ('public', 'private'))");
            DB::statement("ALTER TABLE `media_assignments` ADD CONSTRAINT `media_assignments_check_5` CHECK (`collection_key` IN ('hero', 'mobile_hero', 'card', 'featured', 'logo', 'video', 'poster', 'thumbnail', 'avatar', 'gallery', 'document', 'artwork', 'press'))");
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('media_assignments');
        Schema::dropIfExists('media_assets');
    }
};
