<?php

namespace App\Http\Controllers\Public;

use App\Services\Crm\EnquirySubmissionTokenService;
use App\Services\Crm\PublicEnquirySubmissionService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\ValidationException;

class PublicEnquiryController
{
    public function store(
        Request $request,
        PublicEnquirySubmissionService $submission,
        EnquirySubmissionTokenService $tokens,
    ): RedirectResponse {
        $tokenCheck = $tokens->verify(
            is_string($request->input('submission_token')) ? $request->input('submission_token') : null,
            $request,
        );

        if (! $tokenCheck['valid']) {
            throw ValidationException::withMessages([
                'submission_token' => 'Your form session expired or could not be verified. Please try submitting again.',
            ]);
        }

        // Strict explicit allowlist — protected CRM fields (status, priority, assigned_admin_id) are never forwarded.
        $payload = $request->only([
            'enquiry_type',
            'full_name',
            'email',
            'phone',
            'company_name',
            'designation',
            'website_url',
            'city',
            'service_id',
            'service_ids',
            'industry_id',
            'industry_fallback',
            'subject',
            'project_name',
            'collaboration_type',
            'message',
            'budget_range_key',
            'preferred_contact_method',
            'expected_start_date',
            'project_timeline',
            'project_objectives',
            'source_page',
            'source_channel',
            'utm_source',
            'utm_medium',
            'utm_campaign',
            'utm_term',
            'utm_content',
            'context_service',
            'context_industry',
            'context_project',
            'context_campaign',
            'privacy_consent',
            'consent_version',
            'privacy_policy_available',
            'idempotency_key',
            'film_details',
            'honeypot',
            'website_hp',
        ]);

        $payload['session_hash'] = $tokens->sessionHash($request);
        $payload['elapsed_seconds'] = $tokenCheck['elapsed_seconds'];

        $receipt = $submission->submit($payload);

        $request->session()->put('public_enquiry_receipt', [
            'enquiry_reference' => $receipt['enquiry_reference'],
            'enquiry_type' => $receipt['enquiry_type'],
            'submitted_at' => $receipt['submitted_at'],
            'email_acknowledgement_status' => $receipt['email_acknowledgement_status'],
            'duplicate_replayed' => $receipt['duplicate_replayed'],
        ]);

        return redirect()
            ->route('public.contact.thank-you')
            ->setStatusCode(303);
    }
}
