<?php

namespace App\Enums;

enum AuditEvent: string
{
    case RecordCreated = 'record_created';
    case RecordUpdated = 'record_updated';
    case RecordDeleted = 'record_deleted';
    case RecordRestored = 'record_restored';
    case ContentPublished = 'content_published';
    case ContentUnpublished = 'content_unpublished';
    case ContentSubmittedForReview = 'content_submitted_for_review';
    case ContentReviewApproved = 'content_review_approved';
    case ContentChangesRequested = 'content_changes_requested';
    case ContentReviewRejected = 'content_review_rejected';
    case ContentReviewRevoked = 'content_review_revoked';
    case ContentScheduled = 'content_scheduled';
    case ContentScheduleCancelled = 'content_schedule_cancelled';
    case ContentScheduleFailed = 'content_schedule_failed';
    case ContentRevisionRestored = 'content_revision_restored';
    case AdministratorCreated = 'administrator_created';
    case AdministratorUpdated = 'administrator_updated';
    case AdministratorStatusChanged = 'administrator_status_changed';
    case RoleCreated = 'role_created';
    case RoleUpdated = 'role_updated';
    case RoleDeleted = 'role_deleted';
    case RoleAssigned = 'role_assigned';
    case PermissionChanged = 'permission_changed';
    case ApprovalGranted = 'approval_granted';
    case ApprovalWithdrawn = 'approval_withdrawn';
    case EnquiryAssigned = 'enquiry_assigned';
    case LeadStatusChanged = 'lead_status_changed';
    case EnquiryConverted = 'enquiry_converted';
    case EnquiryExported = 'enquiry_exported';
    case ProposalCreated = 'proposal_created';
    case ProposalUpdated = 'proposal_updated';
    case SettingsUpdated = 'settings_updated';
    case MediaUploaded = 'media_uploaded';
    case MediaReplaced = 'media_replaced';
    case MediaVisibilityChanged = 'media_visibility_changed';
    case MediaRemoved = 'media_removed';
    case AdminLogin = 'admin_login';
    case AdminLoginFailed = 'admin_login_failed';
    case AdminThrottled = 'admin_throttled';
    case AdminLogout = 'admin_logout';
    case AdminResetRequested = 'admin_reset_requested';
    case AdminResetCompleted = 'admin_reset_completed';
    case AdminPasswordChanged = 'admin_password_changed';
    case AdminConfirmFailed = 'admin_confirm_failed';
    case AdminMfaStarted = 'admin_mfa_started';
    case AdminMfaConfirmed = 'admin_mfa_confirmed';
    case AdminMfaFailed = 'admin_mfa_failed';
    case AdminRecoveryUsed = 'admin_recovery_used';
    case AdminRecoveryRotated = 'admin_recovery_rotated';
    case AdminRecoveryViewed = 'admin_recovery_viewed';
    case AdminMfaDisabled = 'admin_mfa_disabled';
    case AdminSessionRevoked = 'admin_session_revoked';
    case AdminOtherSessionsRevoked = 'admin_other_sessions_revoked';
    case AdminStatusDenied = 'admin_status_denied';
    case AdminAccessDenied = 'admin_access_denied';
}
