<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('enquiries', function (Blueprint $table) {
            $table->string('email')->nullable()->change();
            $table->string('city', 120)->nullable()->after('preferred_contact_method');
            $table->string('project_name')->nullable()->after('subject');
            $table->string('collaboration_type', 80)->nullable()->after('project_name');
            $table->string('budget_range_key', 80)->nullable()->after('budget_max');
            $table->json('project_objectives')->nullable()->after('project_timeline');
            $table->foreignId('portfolio_project_id')
                ->nullable()
                ->after('industry_id')
                ->constrained('portfolio_projects', indexName: 'enquiries_fk_portfolio_project')
                ->nullOnDelete();
            $table->foreignId('film_campaign_id')
                ->nullable()
                ->after('portfolio_project_id')
                ->constrained('film_campaigns', indexName: 'enquiries_fk_film_campaign')
                ->nullOnDelete();
            $table->json('initial_context')->nullable()->after('utm_content');
            $table->json('privacy_evidence')->nullable()->after('consent_version');
            $table->string('idempotency_key_hash', 64)->nullable()->after('privacy_evidence');
            $table->string('idempotency_payload_hash', 64)->nullable()->after('idempotency_key_hash');
            $table->unique('idempotency_key_hash', 'enquiries_idempotency_key_hash_unique');
        });

        Schema::table('film_enquiry_details', function (Blueprint $table) {
            $table->string('film_status', 40)->nullable()->after('genre');
            $table->string('release_type', 40)->nullable()->after('film_status');
            $table->date('promotional_start_date')->nullable()->after('release_date');
            $table->string('target_audience')->nullable()->after('promotional_start_date');
            $table->json('selected_stages')->nullable()->after('current_campaign_stage');
            $table->json('selected_requirements')->nullable()->after('selected_stages');
        });

        Schema::create('enquiry_service', function (Blueprint $table) {
            $table->foreignId('enquiry_id')
                ->constrained('enquiries', indexName: 'enquiry_service_fk_enquiry')
                ->cascadeOnDelete();
            $table->foreignId('service_id')
                ->constrained('services', indexName: 'enquiry_service_fk_service')
                ->cascadeOnDelete();
            $table->boolean('is_primary')->default(false);
            $table->unsignedSmallInteger('sort_order')->default(0);
            $table->primary(['enquiry_id', 'service_id']);
        });

        Schema::create('enquiry_notifications', function (Blueprint $table) {
            $table->id();
            $table->foreignId('enquiry_id')
                ->constrained('enquiries', indexName: 'enquiry_notifications_fk_enquiry')
                ->restrictOnDelete();
            $table->string('notification_type', 40);
            $table->string('recipient_email');
            $table->foreignId('recipient_admin_id')
                ->nullable()
                ->constrained('admins', indexName: 'enquiry_notifications_fk_admin')
                ->nullOnDelete();
            $table->string('status', 32)->default('pending');
            $table->string('dedupe_key', 120)->unique('enquiry_notifications_dedupe_unique');
            $table->unsignedSmallInteger('attempts')->default(0);
            $table->timestamp('queued_at')->nullable();
            $table->timestamp('sent_at')->nullable();
            $table->timestamp('failed_at')->nullable();
            $table->text('last_error')->nullable();
            $table->timestamps();

            $table->index(['enquiry_id', 'notification_type'], 'enquiry_notifications_index_1');
            $table->index(['status', 'created_at'], 'enquiry_notifications_index_2');
        });

        if (DB::connection()->getDriverName() === 'mysql') {
            DB::statement("ALTER TABLE `enquiry_notifications` ADD CONSTRAINT `enquiry_notifications_check_1` CHECK (`notification_type` IN ('customer_acknowledgement', 'admin_alert'))");
            DB::statement("ALTER TABLE `enquiry_notifications` ADD CONSTRAINT `enquiry_notifications_check_2` CHECK (`status` IN ('pending', 'queued', 'sent', 'failed', 'skipped'))");
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('enquiry_notifications');
        Schema::dropIfExists('enquiry_service');

        Schema::table('film_enquiry_details', function (Blueprint $table) {
            $table->dropColumn([
                'film_status',
                'release_type',
                'promotional_start_date',
                'target_audience',
                'selected_stages',
                'selected_requirements',
            ]);
        });

        Schema::table('enquiries', function (Blueprint $table) {
            $table->dropUnique('enquiries_idempotency_key_hash_unique');
            $table->dropForeign('enquiries_fk_portfolio_project');
            $table->dropForeign('enquiries_fk_film_campaign');
            $table->dropColumn([
                'city',
                'project_name',
                'collaboration_type',
                'budget_range_key',
                'project_objectives',
                'portfolio_project_id',
                'film_campaign_id',
                'initial_context',
                'privacy_evidence',
                'idempotency_key_hash',
                'idempotency_payload_hash',
            ]);
        });
    }
};
