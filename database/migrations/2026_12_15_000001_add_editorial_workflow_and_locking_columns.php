<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /** @var list<string> */
    private const array PUBLISHABLE_TABLES = [
        'pages',
        'services',
        'industries',
        'portfolio_projects',
        'case_studies',
        'film_campaigns',
        'reusable_blocks',
        'faqs',
        'testimonials',
    ];

    /** @var list<string> */
    private const array TABLES_NEEDING_PUBLISHER_FK = [
        'services',
        'industries',
        'portfolio_projects',
        'case_studies',
        'film_campaigns',
        'reusable_blocks',
        'faqs',
        'testimonials',
    ];

    public function up(): void
    {
        foreach (self::PUBLISHABLE_TABLES as $tableName) {
            Schema::table($tableName, function (Blueprint $table) use ($tableName): void {
                $table->unsignedInteger('lock_version')->default(1);
                $table->boolean('has_unpublished_changes')->default(false);
                $table->foreignId('published_revision_id')
                    ->nullable()
                    ->constrained('content_revisions', indexName: "{$tableName}_fk_published_revision")
                    ->nullOnDelete();

                if (in_array($tableName, self::TABLES_NEEDING_PUBLISHER_FK, true)) {
                    $table->foreignId('published_by_admin_id')
                        ->nullable()
                        ->constrained('admins', indexName: "{$tableName}_fk_published_by_admin")
                        ->nullOnDelete();
                }
            });
        }

        foreach (['page_sections', 'page_section_items'] as $tableName) {
            Schema::table($tableName, function (Blueprint $table): void {
                $table->unsignedInteger('lock_version')->default(1);
            });
        }
    }

    public function down(): void
    {
        foreach (['page_sections', 'page_section_items'] as $tableName) {
            Schema::table($tableName, function (Blueprint $table): void {
                $table->dropColumn('lock_version');
            });
        }

        foreach (array_reverse(self::PUBLISHABLE_TABLES) as $tableName) {
            Schema::table($tableName, function (Blueprint $table) use ($tableName): void {
                if (in_array($tableName, self::TABLES_NEEDING_PUBLISHER_FK, true)) {
                    $table->dropForeign("{$tableName}_fk_published_by_admin");
                    $table->dropColumn('published_by_admin_id');
                }
                $table->dropForeign("{$tableName}_fk_published_revision");
                $table->dropColumn(['published_revision_id', 'has_unpublished_changes', 'lock_version']);
            });
        }
    }
};
