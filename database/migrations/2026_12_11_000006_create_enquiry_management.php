<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('enquiries', function (Blueprint $table) {
            $table->id();
            $table->string('enquiry_reference', 64)->unique();
            $table->string('enquiry_type', 40)->default('general');
            $table->string('full_name');
            $table->string('email');
            $table->string('phone', 40)->nullable();
            $table->string('company_name')->nullable();
            $table->string('designation')->nullable();
            $table->string('website_url', 2048)->nullable();
            $table->foreignId('service_id')->nullable()->constrained('services', indexName: 'enquiries_fk_service')->nullOnDelete();
            $table->foreignId('industry_id')->nullable()->constrained('industries', indexName: 'enquiries_fk_industry')->nullOnDelete();
            $table->string('subject')->nullable();
            $table->longText('message');
            $table->decimal('budget_min', 14, 2)->nullable();
            $table->decimal('budget_max', 14, 2)->nullable();
            $table->string('currency', 3)->default('INR');
            $table->string('preferred_contact_method', 40)->nullable();
            $table->date('expected_start_date')->nullable();
            $table->string('project_timeline')->nullable();
            $table->string('status', 40)->default('new');
            $table->string('priority', 40)->default('normal');
            $table->foreignId('assigned_admin_id')->nullable()->constrained('admins', indexName: 'enquiries_fk_assigned_admin')->nullOnDelete();
            $table->string('source_page', 2048)->nullable();
            $table->string('source_channel', 80)->nullable();
            $table->string('utm_source')->nullable();
            $table->string('utm_medium')->nullable();
            $table->string('utm_campaign')->nullable();
            $table->string('utm_term')->nullable();
            $table->string('utm_content')->nullable();
            $table->timestamp('privacy_consent_at')->nullable();
            $table->string('consent_version', 60)->nullable();
            $table->timestamp('contacted_at')->nullable();
            $table->timestamp('qualified_at')->nullable();
            $table->timestamp('closed_at')->nullable();
            $table->timestamp('last_activity_at')->nullable();
            $table->timestamps();
            $table->softDeletes();
            $table->index(['status', 'created_at'], 'enquiries_index_1');
            $table->index(['assigned_admin_id', 'status'], 'enquiries_index_2');
        });

        Schema::create('film_enquiry_details', function (Blueprint $table) {
            $table->id();
            $table->foreignId('enquiry_id')->unique()->constrained('enquiries', indexName: 'film_enquiry_details_fk_enquiry')->cascadeOnDelete();
            $table->string('film_title')->nullable();
            $table->string('production_house')->nullable();
            $table->string('language', 80)->nullable();
            $table->string('genre', 80)->nullable();
            $table->date('release_date')->nullable();
            $table->string('current_campaign_stage', 40)->nullable();
            $table->longText('promotional_requirements')->nullable();
            $table->timestamps();
        });

        Schema::create('enquiry_notes', function (Blueprint $table) {
            $table->id();
            $table->foreignId('enquiry_id')->constrained('enquiries', indexName: 'enquiry_notes_fk_enquiry')->restrictOnDelete();
            $table->foreignId('admin_id')->nullable()->constrained('admins', indexName: 'enquiry_notes_fk_admin')->nullOnDelete();
            $table->longText('note');
            $table->string('note_type', 40)->default('internal');
            $table->timestamps();
            $table->index(['enquiry_id', 'created_at'], 'enquiry_notes_index_1');
        });

        Schema::create('enquiry_status_histories', function (Blueprint $table) {
            $table->id();
            $table->foreignId('enquiry_id')->constrained('enquiries', indexName: 'enquiry_status_histories_fk_enquiry')->restrictOnDelete();
            $table->string('previous_status', 40)->nullable();
            $table->string('new_status', 40);
            $table->foreignId('changed_by_admin_id')->nullable()->constrained('admins', indexName: 'enquiry_status_histories_fk_changed_by_admin')->nullOnDelete();
            $table->text('remarks')->nullable();
            $table->timestamp('created_at');
            $table->index(['enquiry_id', 'created_at'], 'enquiry_status_histories_index_1');
        });

        Schema::create('enquiry_assignment_histories', function (Blueprint $table) {
            $table->id();
            $table->foreignId('enquiry_id')->constrained('enquiries', indexName: 'enquiry_assignment_histories_fk_enquiry')->restrictOnDelete();
            $table->foreignId('previous_admin_id')->nullable()->constrained('admins', indexName: 'enquiry_assignment_histories_fk_previous_admin')->nullOnDelete();
            $table->foreignId('assigned_admin_id')->nullable()->constrained('admins', indexName: 'enquiry_assignment_histories_fk_assigned_admin')->nullOnDelete();
            $table->foreignId('assigned_by_admin_id')->nullable()->constrained('admins', indexName: 'enquiry_assignment_histories_fk_assigned_by_admin')->nullOnDelete();
            $table->text('reason')->nullable();
            $table->timestamp('created_at');
            $table->index(['enquiry_id', 'created_at'], 'enquiry_assignment_histories_index_1');
        });

        Schema::create('enquiry_follow_ups', function (Blueprint $table) {
            $table->id();
            $table->foreignId('enquiry_id')->constrained('enquiries', indexName: 'enquiry_follow_ups_fk_enquiry')->restrictOnDelete();
            $table->foreignId('assigned_admin_id')->nullable()->constrained('admins', indexName: 'enquiry_follow_ups_fk_assigned_admin')->nullOnDelete();
            $table->foreignId('created_by_admin_id')->nullable()->constrained('admins', indexName: 'enquiry_follow_ups_fk_created_by_admin')->nullOnDelete();
            $table->string('title');
            $table->text('description')->nullable();
            $table->timestamp('due_at');
            $table->timestamp('completed_at')->nullable();
            $table->string('status', 40)->default('pending');
            $table->timestamps();
            $table->index(['enquiry_id', 'status', 'due_at'], 'enquiry_follow_ups_index_1');
            $table->index(['assigned_admin_id', 'status', 'due_at'], 'enquiry_follow_ups_index_2');
            $table->index(['status', 'due_at'], 'enquiry_follow_ups_index_3');
        });

        Schema::create('enquiry_communications', function (Blueprint $table) {
            $table->id();
            $table->foreignId('enquiry_id')->constrained('enquiries', indexName: 'enquiry_communications_fk_enquiry')->restrictOnDelete();
            $table->foreignId('admin_id')->nullable()->constrained('admins', indexName: 'enquiry_communications_fk_admin')->nullOnDelete();
            $table->string('channel', 40);
            $table->string('direction', 40);
            $table->text('summary');
            $table->timestamp('occurred_at');
            $table->timestamps();
            $table->index(['enquiry_id', 'occurred_at'], 'enquiry_communications_index_1');
        });

        if (DB::connection()->getDriverName() === 'mysql') {
            DB::statement('ALTER TABLE `enquiries` ADD CONSTRAINT `enquiries_check_1` CHECK ((budget_min IS NULL OR budget_min >= 0) AND (budget_max IS NULL OR budget_max >= 0) AND (budget_min IS NULL OR budget_max IS NULL OR budget_min <= budget_max))');
            DB::statement("ALTER TABLE `enquiries` ADD CONSTRAINT `enquiries_check_2` CHECK (`enquiry_type` IN ('general', 'service', 'film_promotion', 'business_partnership', 'other'))");
            DB::statement("ALTER TABLE `enquiries` ADD CONSTRAINT `enquiries_check_3` CHECK (`preferred_contact_method` IN ('email', 'phone', 'whatsapp', 'other'))");
            DB::statement("ALTER TABLE `enquiries` ADD CONSTRAINT `enquiries_check_4` CHECK (`status` IN ('new', 'contacted', 'qualified', 'proposal_sent', 'negotiation', 'won', 'lost', 'spam', 'archived'))");
            DB::statement("ALTER TABLE `enquiries` ADD CONSTRAINT `enquiries_check_5` CHECK (`priority` IN ('low', 'normal', 'high', 'urgent'))");
            DB::statement("ALTER TABLE `film_enquiry_details` ADD CONSTRAINT `film_enquiry_details_check_6` CHECK (`current_campaign_stage` IN ('pre_release', 'theatrical_release', 'post_release'))");
            DB::statement("ALTER TABLE `enquiry_notes` ADD CONSTRAINT `enquiry_notes_check_7` CHECK (`note_type` IN ('internal', 'sales', 'follow_up'))");
            DB::statement("ALTER TABLE `enquiry_status_histories` ADD CONSTRAINT `enquiry_status_histories_check_8` CHECK (`previous_status` IN ('new', 'contacted', 'qualified', 'proposal_sent', 'negotiation', 'won', 'lost', 'spam', 'archived'))");
            DB::statement("ALTER TABLE `enquiry_status_histories` ADD CONSTRAINT `enquiry_status_histories_check_9` CHECK (`new_status` IN ('new', 'contacted', 'qualified', 'proposal_sent', 'negotiation', 'won', 'lost', 'spam', 'archived'))");
            DB::statement("ALTER TABLE `enquiry_follow_ups` ADD CONSTRAINT `enquiry_follow_ups_check_10` CHECK ((status = 'completed' AND completed_at IS NOT NULL) OR (status <> 'completed' AND completed_at IS NULL))");
            DB::statement("ALTER TABLE `enquiry_follow_ups` ADD CONSTRAINT `enquiry_follow_ups_check_11` CHECK (`status` IN ('pending', 'completed', 'cancelled'))");
            DB::statement("ALTER TABLE `enquiry_communications` ADD CONSTRAINT `enquiry_communications_check_12` CHECK (`channel` IN ('email', 'phone', 'whatsapp', 'other'))");
            DB::statement("ALTER TABLE `enquiry_communications` ADD CONSTRAINT `enquiry_communications_check_13` CHECK (`direction` IN ('inbound', 'outbound'))");
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('enquiry_communications');
        Schema::dropIfExists('enquiry_follow_ups');
        Schema::dropIfExists('enquiry_assignment_histories');
        Schema::dropIfExists('enquiry_status_histories');
        Schema::dropIfExists('enquiry_notes');
        Schema::dropIfExists('film_enquiry_details');
        Schema::dropIfExists('enquiries');
    }
};
