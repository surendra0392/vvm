<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    private const array EXISTING = [
        'record_created', 'record_updated', 'record_deleted', 'record_restored',
        'content_published', 'content_unpublished', 'administrator_created', 'role_assigned',
        'permission_changed', 'enquiry_assigned', 'lead_status_changed', 'settings_updated',
        'media_uploaded', 'media_removed',
    ];

    private const array ADMIN = [
        'admin_login',
        'admin_login_failed',
        'admin_throttled',
        'admin_logout',
        'admin_reset_requested',
        'admin_reset_completed',
        'admin_password_changed',
        'admin_confirm_failed',
        'admin_mfa_started',
        'admin_mfa_confirmed',
        'admin_mfa_failed',
        'admin_recovery_used',
        'admin_recovery_rotated',
        'admin_mfa_disabled',
        'admin_session_revoked',
        'admin_other_sessions_revoked',
        'admin_status_denied',
        'admin_access_denied',
    ];

    public function up(): void
    {
        $this->replace([...self::EXISTING, ...self::ADMIN]);
    }

    public function down(): void
    {
        $this->replace(self::EXISTING);
    }

    /** @param list<string> $events */
    private function replace(array $events): void
    {
        if (DB::connection()->getDriverName() !== 'mysql') {
            return;
        }

        $version = (string) (data_get(DB::selectOne('SELECT VERSION() AS version'), 'version') ?? '');
        $dropKeyword = str_contains(strtolower($version), 'mariadb') ? 'DROP CONSTRAINT' : 'DROP CHECK';
        $events = implode(', ', array_map(fn (string $event) => "'".$event."'", $events));
        DB::statement("ALTER TABLE activity_logs {$dropKeyword} activity_logs_check_11");
        DB::statement("ALTER TABLE activity_logs ADD CONSTRAINT activity_logs_check_11 CHECK (event IN ($events))");
    }
};
