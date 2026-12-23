<?php

namespace App\Support;

use App\Enums\AdminStatus;
use App\Enums\ApprovalStatus;
use App\Enums\AssetStatus;
use App\Enums\CampaignStatus;
use App\Enums\Confidentiality;
use App\Enums\LeadStatus;
use App\Enums\ProposalStatus;
use App\Enums\PublicationStatus;
use App\Enums\ReviewStatus;
use App\Enums\ScheduleStatus;
use App\Enums\VerificationStatus;
use App\Enums\Visibility;

final class AuditPayload
{
    /** @param array<mixed>|null $payload
     * @return array<string, bool|int|string|null>|null
     */
    public static function filter(?array $payload): ?array
    {
        $output = [];
        $stateValues = array_column([
            ...AdminStatus::cases(),
            ...ApprovalStatus::cases(),
            ...AssetStatus::cases(),
            ...CampaignStatus::cases(),
            ...Confidentiality::cases(),
            ...LeadStatus::cases(),
            ...ProposalStatus::cases(),
            ...PublicationStatus::cases(),
            ...ReviewStatus::cases(),
            ...ScheduleStatus::cases(),
            ...VerificationStatus::cases(),
            ...Visibility::cases(),
        ], 'value');

        $stateFields = [
            'status',
            'asset_status',
            'campaign_status',
            'publication_status',
            'visibility',
            'approval_status',
            'confidentiality_level',
            'verification_status',
            'review_status',
            'schedule_status',
        ];

        $intFields = [
            'assigned_admin_id',
            'previous_admin_id',
            'role_id',
            'permission_id',
            'sort_order',
            'revision_id',
            'version_number',
            'review_id',
            'schedule_id',
            'client_id',
            'film_campaign_id',
            'proposal_id',
            'media_asset_id',
            'count',
        ];

        $boolFields = ['is_featured', 'is_enabled', 'is_public', 'is_active', 'is_demo'];

        foreach ($payload ?? [] as $name => $value) {
            if (in_array($name, $stateFields, true) && is_string($value) && in_array($value, $stateValues, true)) {
                $output[$name] = $value;
            } elseif (in_array($name, $intFields, true) && ($value === null || is_int($value))) {
                $output[$name] = $value;
            } elseif (in_array($name, $boolFields, true) && is_bool($value)) {
                $output[$name] = $value;
            }
        }

        return $output === [] ? null : $output;
    }
}
