<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('media_folders', function (Blueprint $table): void {
            $table->id();
            $table->string('name', 120);
            $table->string('slug', 120)->unique();
            $table->foreignId('parent_id')
                ->nullable()
                ->constrained('media_folders', indexName: 'media_folders_fk_parent')
                ->nullOnDelete();
            $table->text('description')->nullable();
            $table->unsignedInteger('sort_order')->default(0);
            $table->timestamps();
        });

        Schema::table('media_assets', function (Blueprint $table): void {
            $table->foreignId('media_folder_id')
                ->nullable()
                ->constrained('media_folders', indexName: 'media_assets_fk_folder')
                ->nullOnDelete();
            $table->string('conversion_status', 32)->default('pending');
            $table->text('conversion_error')->nullable();
            $table->boolean('is_canonical')->default(false);
            $table->string('canonical_slot', 100)->nullable();
            $table->boolean('is_alternative_candidate')->default(false);
            $table->index(['conversion_status'], 'media_assets_idx_conversion');
            $table->index(['canonical_slot'], 'media_assets_idx_canonical_slot');
        });

        Schema::create('admin_notifications', function (Blueprint $table): void {
            $table->ulid('id')->primary();
            $table->foreignId('admin_id')
                ->constrained('admins', indexName: 'admin_notifications_fk_admin')
                ->cascadeOnDelete();
            $table->string('category', 40);
            $table->string('event_key', 80);
            $table->string('title', 180);
            $table->string('summary', 500)->nullable();
            $table->string('action_url', 500)->nullable();
            $table->string('subject_type', 40)->nullable();
            $table->unsignedBigInteger('subject_id')->nullable();
            $table->string('dedupe_key', 120)->nullable();
            $table->timestamp('read_at')->nullable();
            $table->timestamp('created_at');

            $table->index(['admin_id', 'read_at', 'created_at'], 'admin_notifications_idx_inbox');
            $table->index(['admin_id', 'dedupe_key'], 'admin_notifications_idx_dedupe');
        });

        Schema::create('enquiry_proposals', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('enquiry_id')
                ->constrained('enquiries', indexName: 'enquiry_proposals_fk_enquiry')
                ->restrictOnDelete();
            $table->string('proposal_reference', 64)->unique();
            $table->string('title');
            $table->text('summary')->nullable();
            $table->decimal('amount', 14, 2)->nullable();
            $table->string('currency', 3)->default('INR');
            $table->string('status', 32)->default('draft');
            $table->timestamp('sent_at')->nullable();
            $table->date('valid_until')->nullable();
            $table->timestamp('decided_at')->nullable();
            $table->foreignId('media_asset_id')
                ->nullable()
                ->constrained('media_assets', indexName: 'enquiry_proposals_fk_media_asset')
                ->restrictOnDelete();
            $table->foreignId('created_by_admin_id')
                ->nullable()
                ->constrained('admins', indexName: 'enquiry_proposals_fk_created_by')
                ->nullOnDelete();
            $table->timestamps();

            $table->index(['enquiry_id', 'status'], 'enquiry_proposals_idx_enquiry_status');
        });

        Schema::create('enquiry_conversions', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('enquiry_id')
                ->unique('enquiry_conversions_unique_enquiry')
                ->constrained('enquiries', indexName: 'enquiry_conversions_fk_enquiry')
                ->restrictOnDelete();
            $table->foreignId('client_id')
                ->nullable()
                ->constrained('clients', indexName: 'enquiry_conversions_fk_client')
                ->nullOnDelete();
            $table->foreignId('film_campaign_id')
                ->nullable()
                ->constrained('film_campaigns', indexName: 'enquiry_conversions_fk_campaign')
                ->nullOnDelete();
            $table->foreignId('converted_by_admin_id')
                ->nullable()
                ->constrained('admins', indexName: 'enquiry_conversions_fk_admin')
                ->nullOnDelete();
            $table->text('notes')->nullable();
            $table->timestamp('converted_at');
            $table->timestamps();
        });

        if (DB::connection()->getDriverName() === 'mysql') {
            DB::statement("ALTER TABLE `media_assets` ADD CONSTRAINT `media_assets_check_conversion` CHECK (`conversion_status` IN ('pending', 'processing', 'ready', 'failed', 'not_applicable'))");
            DB::statement("ALTER TABLE `admin_notifications` ADD CONSTRAINT `admin_notifications_check_category` CHECK (`category` IN ('enquiry', 'lead_assignment', 'follow_up', 'review', 'publication', 'media'))");
            DB::statement("ALTER TABLE `enquiry_proposals` ADD CONSTRAINT `enquiry_proposals_check_status` CHECK (`status` IN ('draft', 'sent', 'revised', 'accepted', 'rejected', 'expired'))");
            DB::statement('ALTER TABLE `enquiry_proposals` ADD CONSTRAINT `enquiry_proposals_check_amount` CHECK (`amount` IS NULL OR `amount` >= 0)');
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('enquiry_conversions');
        Schema::dropIfExists('enquiry_proposals');
        Schema::dropIfExists('admin_notifications');

        if (DB::connection()->getDriverName() === 'mysql') {
            $version = (string) (data_get(DB::selectOne('SELECT VERSION() AS version'), 'version') ?? '');
            $dropKeyword = str_contains(strtolower($version), 'mariadb') ? 'DROP CONSTRAINT' : 'DROP CHECK';
            DB::statement("ALTER TABLE `media_assets` {$dropKeyword} `media_assets_check_conversion`");
        }

        Schema::table('media_assets', function (Blueprint $table): void {
            $table->dropIndex('media_assets_idx_canonical_slot');
            $table->dropIndex('media_assets_idx_conversion');
            $table->dropForeign('media_assets_fk_folder');
            $table->dropColumn(['media_folder_id', 'conversion_status', 'conversion_error', 'is_canonical', 'canonical_slot', 'is_alternative_candidate']);
        });

        Schema::dropIfExists('media_folders');
    }
};
