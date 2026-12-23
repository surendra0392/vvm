<?php

use App\Enums\AuditEvent;
use App\Enums\ScheduleStatus;
use App\Models\Admin;
use App\Models\Client;
use App\Models\ContentRevision;
use App\Models\Enquiry;
use App\Models\Page;
use App\Models\PublicationSchedule;
use Illuminate\Database\QueryException;
use Illuminate\Support\Facades\DB;

beforeEach(function () {
    $password = getenv('VVM_PHASE09B_TEST_MYSQL_PASSWORD');

    if ($password === false || $password === '') {
        $this->markTestSkipped('Set VVM_PHASE09B_TEST_MYSQL_PASSWORD for the disposable schema.');
    }

    config(['database.connections.phase09b_mysql' => array_replace(config('database.connections.mysql'), [
        'url' => null,
        'unix_socket' => '',
        'host' => '127.0.0.1',
        'port' => 33409,
        'database' => 'visual_vibe_media_phase09b_test',
        'username' => 'vvm_phase09b_test',
        'password' => $password,
    ])]);

    $connection = DB::connection('phase09b_mysql');
    $metadata = $connection->selectOne('SELECT DATABASE() AS db, VERSION() AS version, @@port AS port, @@foreign_key_checks AS checks_enabled');

    if ($metadata->db !== 'visual_vibe_media_phase09b_test' || (int) $metadata->port !== 33409
        || ! str_starts_with($metadata->version, '8.4.') || (int) $metadata->checks_enabled !== 1) {
        throw new RuntimeException('MySQL integration tests require the dedicated isolated MySQL 8.4 schema.');
    }

    DB::setDefaultConnection('phase09b_mysql');
    $connection->beginTransaction();
});

afterEach(function () {
    if (DB::getDefaultConnection() === 'phase09b_mysql') {
        DB::connection()->rollBack();
        DB::setDefaultConnection('sqlite');
        DB::purge('phase09b_mysql');
    }
});

it('enforces single active schedule uniqueness, single enquiry conversion uniqueness, and expanded audit CHECK constraint in MySQL 8.4', function () {
    $page = Page::factory()->create();
    $admin = Admin::factory()->create();
    $rev = ContentRevision::create([
        'revisionable_type' => 'page',
        'revisionable_id' => $page->id,
        'version_number' => 1,
        'snapshot' => ['schema_version' => 2, 'attributes' => ['title' => $page->title]],
        'created_by_admin_id' => $admin->id,
    ]);

    // 1. Unique active_lock_key enforces single pending schedule per entity in MySQL 8.4!
    PublicationSchedule::create([
        'schedulable_type' => 'page',
        'schedulable_id' => $page->id,
        'content_revision_id' => $rev->id,
        'scheduled_for' => now()->addHour(),
        'timezone' => 'Asia/Kolkata',
        'scheduled_by_admin_id' => $admin->id,
        'status' => ScheduleStatus::Pending,
        'active_lock_key' => "page:{$page->id}",
    ]);

    expect(fn () => PublicationSchedule::create([
        'schedulable_type' => 'page',
        'schedulable_id' => $page->id,
        'content_revision_id' => $rev->id,
        'scheduled_for' => now()->addHours(2),
        'timezone' => 'Asia/Kolkata',
        'scheduled_by_admin_id' => $admin->id,
        'status' => ScheduleStatus::Pending,
        'active_lock_key' => "page:{$page->id}",
    ]))->toThrow(QueryException::class);

    // 2. Enquiry conversion enforces unique enquiry_id at MySQL constraint level!
    $enquiry = Enquiry::factory()->create();
    $client = Client::factory()->create();
    DB::table('enquiry_conversions')->insert([
        'enquiry_id' => $enquiry->id,
        'client_id' => $client->id,
        'converted_by_admin_id' => $admin->id,
        'converted_at' => now(),
        'created_at' => now(),
        'updated_at' => now(),
    ]);
    expect(fn () => DB::table('enquiry_conversions')->insert([
        'enquiry_id' => $enquiry->id,
        'client_id' => $client->id,
        'converted_by_admin_id' => $admin->id,
        'converted_at' => now(),
        'created_at' => now(),
        'updated_at' => now(),
    ]))->toThrow(QueryException::class);

    // 3. Expanded activity_logs CHECK constraint accepts new Phase 09E.1 audit events and rejects uncontrolled strings!
    DB::table('activity_logs')->insert([
        'event' => AuditEvent::ContentReviewApproved->value,
        'module' => 'reviews',
        'description' => 'MySQL CHECK verification',
        'created_at' => now(),
    ]);
    expect(fn () => DB::table('activity_logs')->insert([
        'event' => 'totally_invalid_uncontrolled_event',
        'module' => 'reviews',
        'description' => 'Must fail CHECK',
        'created_at' => now(),
    ]))->toThrow(QueryException::class);
});
