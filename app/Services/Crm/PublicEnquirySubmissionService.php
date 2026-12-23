<?php

namespace App\Services\Crm;

use App\Enums\AuditEvent;
use App\Enums\CampaignStage;
use App\Enums\ContactMethod;
use App\Enums\EnquiryType;
use App\Enums\LeadStatus;
use App\Enums\NotificationCategory;
use App\Enums\Priority;
use App\Jobs\SendEnquiryAdminNotificationJob;
use App\Jobs\SendEnquiryCustomerAcknowledgementJob;
use App\Models\Admin;
use App\Models\Enquiry;
use App\Models\EnquiryNotification;
use App\Models\FilmCampaign;
use App\Models\Industry;
use App\Models\Page;
use App\Models\PortfolioProject;
use App\Models\Service;
use App\Models\Setting;
use App\Services\Notifications\AdminNotificationService;
use App\Support\Admin\Audit;
use App\Support\Crm\EnquiryFormSchema;
use App\Support\SafeDestination;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Validator;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

final class PublicEnquirySubmissionService
{
    public function __construct(
        private readonly AdminNotificationService $notifications,
    ) {}

    /**
     * Authoritative Phase 09O public enquiry creation domain service.
     *
     * Enforces:
     * - Conditional field isolation & strict server validation
     * - Published-only contextual service / industry / portfolio / film campaign linking
     * - HMAC / session-scoped idempotency & legacy rapid-duplicate protection
     * - Transactional Enquiry + pivot + FilmEnquiryDetail + status/assignment history + durable notification outbox
     * - Post-commit queued email delivery + internal AdminNotification dispatch
     *
     * @param  array<string, mixed>  $payload
     * @return array{
     *   enquiry_reference: string,
     *   enquiry_type: string,
     *   status: string,
     *   submitted_at: string,
     *   email_acknowledgement_status: 'queued'|'not_applicable',
     *   duplicate_replayed: bool
     * }
     */
    public function submit(array $payload): array
    {
        $rawType = is_string($payload['enquiry_type'] ?? null) ? $payload['enquiry_type'] : null;
        $normalizedType = EnquiryFormSchema::normalizeType($rawType);
        if ($normalizedType === null) {
            throw ValidationException::withMessages(['enquiry_type' => 'Please select a valid enquiry type.']);
        }
        $payload['enquiry_type'] = $normalizedType->value;

        // Normalize blank email/phone strings early so cross-field rules stay consistent.
        $payload['email'] = is_string($payload['email'] ?? null) && trim($payload['email']) !== ''
            ? Str::lower(trim($payload['email']))
            : null;
        $payload['phone'] = is_string($payload['phone'] ?? null) && trim($payload['phone']) !== ''
            ? trim($payload['phone'])
            : null;
        $payload['website_url'] = is_string($payload['website_url'] ?? null) && trim($payload['website_url']) !== ''
            ? trim($payload['website_url'])
            : null;
        $payload['expected_start_date'] = is_string($payload['expected_start_date'] ?? null) && trim($payload['expected_start_date']) !== ''
            ? trim($payload['expected_start_date'])
            : null;

        if (is_array($payload['film_details'] ?? null)) {
            if (is_string($payload['film_details']['release_date'] ?? null) && trim($payload['film_details']['release_date']) === '') {
                $payload['film_details']['release_date'] = null;
            }
            if (is_string($payload['film_details']['promotional_start_date'] ?? null) && trim($payload['film_details']['promotional_start_date']) === '') {
                $payload['film_details']['promotional_start_date'] = null;
            }
        }

        $validator = Validator::make($payload, [
            'enquiry_type' => ['required', Rule::enum(EnquiryType::class)],
            'full_name' => ['required', 'string', 'min:2', 'max:255', 'regex:/^[^\r\n]+$/u'],
            'email' => ['nullable', 'email:rfc', 'max:255', 'regex:/^[^\r\n]+$/u'],
            'phone' => ['nullable', 'string', 'max:40', 'regex:/^[0-9+\-\s()]+$/'],
            'company_name' => ['nullable', 'string', 'max:255'],
            'designation' => ['nullable', 'string', 'max:255'],
            'website_url' => ['nullable', 'string', 'max:2048'],
            'city' => ['nullable', 'string', 'max:120'],
            'service_id' => ['nullable', 'integer'],
            'service_ids' => ['nullable', 'array', 'max:12'],
            'service_ids.*' => ['integer'],
            'industry_id' => ['nullable', 'integer'],
            'industry_fallback' => ['nullable', 'string', Rule::in(EnquiryFormSchema::optionValues(EnquiryFormSchema::industryFallbacks()))],
            'subject' => ['nullable', 'string', 'max:255'],
            'project_name' => ['nullable', 'string', 'max:255'],
            'collaboration_type' => ['nullable', 'string', Rule::in(EnquiryFormSchema::optionValues(EnquiryFormSchema::collaborationTypes()))],
            'message' => ['required', 'string', 'min:10', 'max:10000'],
            'budget_min' => ['nullable', 'numeric', 'min:0'],
            'budget_max' => ['nullable', 'numeric', 'min:0', 'gte:budget_min'],
            'budget_range_key' => ['nullable', 'string', 'max:80'],
            'currency' => ['nullable', 'string', 'size:3'],
            'preferred_contact_method' => ['nullable', Rule::enum(ContactMethod::class)],
            'expected_start_date' => ['nullable', 'date'],
            'project_timeline' => ['nullable', 'string', Rule::in(EnquiryFormSchema::optionValues(EnquiryFormSchema::projectTimelines()))],
            'project_objectives' => ['nullable', 'array', 'max:10'],
            'project_objectives.*' => ['string', Rule::in(EnquiryFormSchema::optionValues(EnquiryFormSchema::projectObjectives()))],
            'source_page' => ['nullable', 'string', 'max:2048'],
            'source_channel' => ['nullable', 'string', 'max:80'],
            'utm_source' => ['nullable', 'string', 'max:255'],
            'utm_medium' => ['nullable', 'string', 'max:255'],
            'utm_campaign' => ['nullable', 'string', 'max:255'],
            'utm_term' => ['nullable', 'string', 'max:255'],
            'utm_content' => ['nullable', 'string', 'max:255'],
            'context_service' => ['nullable', 'string', 'max:120'],
            'context_industry' => ['nullable', 'string', 'max:120'],
            'context_project' => ['nullable', 'string', 'max:120'],
            'context_campaign' => ['nullable', 'string', 'max:120'],
            'privacy_consent' => ['required', 'accepted'],
            'consent_version' => ['required', 'string', 'max:60'],
            'privacy_policy_available' => ['nullable', 'boolean'],
            'idempotency_key' => ['nullable', 'string', 'max:128'],
            'session_hash' => ['nullable', 'string', 'size:64'],
            'elapsed_seconds' => ['nullable', 'integer', 'min:0'],
            'film_details' => ['nullable', 'array'],
            'film_details.film_title' => ['nullable', 'string', 'max:255'],
            'film_details.production_house' => ['nullable', 'string', 'max:255'],
            'film_details.language' => ['nullable', 'string', Rule::in(EnquiryFormSchema::optionValues(EnquiryFormSchema::filmLanguages()))],
            'film_details.genre' => ['nullable', 'string', Rule::in(EnquiryFormSchema::optionValues(EnquiryFormSchema::filmGenres()))],
            'film_details.film_status' => ['nullable', 'string', Rule::in(EnquiryFormSchema::optionValues(EnquiryFormSchema::filmStatuses()))],
            'film_details.release_type' => ['nullable', 'string', Rule::in(EnquiryFormSchema::optionValues(EnquiryFormSchema::filmReleaseTypes()))],
            'film_details.release_date' => ['nullable', 'date'],
            'film_details.promotional_start_date' => ['nullable', 'date'],
            'film_details.target_audience' => ['nullable', 'string', 'max:255'],
            'film_details.current_campaign_stage' => ['nullable', Rule::enum(CampaignStage::class)],
            'film_details.selected_stages' => ['nullable', 'array', 'max:5'],
            'film_details.selected_stages.*' => ['string', Rule::in(EnquiryFormSchema::optionValues(EnquiryFormSchema::filmStages()))],
            'film_details.selected_requirements' => ['nullable', 'array', 'max:35'],
            'film_details.selected_requirements.*' => ['string', Rule::in(EnquiryFormSchema::allFilmRequirementKeys())],
            'film_details.promotional_requirements' => ['nullable', 'string', 'max:5000'],
            'honeypot' => ['nullable', 'max:0'],
            'website_hp' => ['nullable', 'max:0'],
        ]);

        $validator->after(static function (\Illuminate\Validation\Validator $v) use ($payload): void {
            $email = $payload['email'] ?? null;
            $phone = $payload['phone'] ?? null;

            if ($phone !== null) {
                $digits = preg_replace('/\D+/', '', (string) $phone) ?? '';
                if (strlen($digits) < 7 || strlen($digits) > 15) {
                    $v->errors()->add('phone', 'Please enter a valid telephone number (7 to 15 digits).');
                }
            }

            if ($email === null && $phone === null) {
                $v->errors()->add('email', 'Please provide an email address or a telephone number so we can contact you.');
                $v->errors()->add('phone', 'Please provide an email address or a telephone number so we can contact you.');
            }

            $preferredMethod = isset($payload['preferred_contact_method']) ? ContactMethod::tryFrom((string) $payload['preferred_contact_method']) : null;
            if ($preferredMethod === ContactMethod::Email && $email === null) {
                $v->errors()->add('email', 'An email address is required when Email is your preferred contact method.');
            }
            if (in_array($preferredMethod, [ContactMethod::Phone, ContactMethod::Whatsapp], true) && $phone === null) {
                $v->errors()->add('phone', 'A valid phone number is required for your selected contact method.');
            }

            if (! empty($payload['website_url']) && ! SafeDestination::external((string) $payload['website_url'])) {
                $v->errors()->add('website_url', 'Website URL must use HTTPS.');
            }

            if (! empty($payload['source_page']) && ! SafeDestination::internal((string) $payload['source_page'])) {
                $v->errors()->add('source_page', 'Source page must be a safe internal path.');
            }
        });

        if ($validator->fails()) {
            throw new ValidationException($validator);
        }

        /** @var array<string, mixed> $data */
        $data = $validator->validated();

        $email = $data['email'] ?? null;
        $phone = $data['phone'] ?? null;
        $preferredMethod = isset($data['preferred_contact_method']) ? ContactMethod::tryFrom((string) $data['preferred_contact_method']) : null;

        // Validate submitted budget range key conditionally by enquiry type.
        $budgetRangeKey = is_string($data['budget_range_key'] ?? null) && trim($data['budget_range_key']) !== ''
            ? trim($data['budget_range_key'])
            : null;
        $budgetMin = $data['budget_min'] ?? null;
        $budgetMax = $data['budget_max'] ?? null;
        $currency = strtoupper((string) ($data['currency'] ?? 'INR'));

        if ($budgetRangeKey !== null && in_array($normalizedType, [EnquiryType::Service, EnquiryType::FilmPromotion], true)) {
            $bounds = EnquiryFormSchema::resolveBudgetBounds($normalizedType, $budgetRangeKey);
            if ($bounds === null) {
                throw ValidationException::withMessages(['budget_range_key' => 'Please select a valid budget range option.']);
            }
            $budgetMin = $bounds['min'];
            $budgetMax = $bounds['max'];
            $currency = $bounds['currency'];
        } else {
            $budgetRangeKey = null;
        }

        // Validate published services (primary + multi-service selections).
        $requestedServiceIds = [];
        if (is_array($data['service_ids'] ?? null)) {
            foreach ($data['service_ids'] as $sid) {
                $idInt = (int) $sid;
                if ($idInt > 0 && ! in_array($idInt, $requestedServiceIds, true)) {
                    $requestedServiceIds[] = $idInt;
                }
            }
        }
        if (! empty($data['service_id'])) {
            $primaryCandidate = (int) $data['service_id'];
            $requestedServiceIds = array_values(array_unique(array_merge([$primaryCandidate], $requestedServiceIds)));
        }

        if ($requestedServiceIds !== []) {
            $publishedCount = Service::query()->published()->whereKey($requestedServiceIds)->count();
            if ($publishedCount !== count($requestedServiceIds)) {
                throw ValidationException::withMessages(['service_ids' => 'One or more selected services are not currently publicly available.']);
            }
        }

        if ($normalizedType === EnquiryType::FilmPromotion && $requestedServiceIds === []) {
            $filmServiceId = Service::query()->published()->where('slug', 'film-entertainment-promotions')->value('id');
            if ($filmServiceId !== null) {
                $requestedServiceIds = [(int) $filmServiceId];
            }
        }

        $primaryServiceId = $requestedServiceIds[0] ?? null;

        // Validate published industry selection.
        $industryId = ! empty($data['industry_id']) ? (int) $data['industry_id'] : null;
        if ($industryId !== null && ! Industry::query()->published()->whereKey($industryId)->exists()) {
            throw ValidationException::withMessages(['industry_id' => 'Selected industry is not currently publicly available.']);
        }

        // Resolve optional validated context (never fail submission or leak existence for private/unknown context slugs).
        $portfolioProject = ! empty($data['context_project'])
            ? PortfolioProject::query()->published()->where('slug', trim((string) $data['context_project']))->first(['id', 'slug'])
            : null;
        $filmCampaign = ! empty($data['context_campaign'])
            ? FilmCampaign::query()->published()->where('slug', trim((string) $data['context_campaign']))->first(['id', 'slug'])
            : null;

        $initialContext = array_filter([
            'context_service' => $this->resolvePublishedSlug(Service::class, $data['context_service'] ?? null),
            'context_industry' => $this->resolvePublishedSlug(Industry::class, $data['context_industry'] ?? null),
            'context_project' => $portfolioProject?->slug,
            'context_campaign' => $filmCampaign?->slug,
            'industry_fallback' => $industryId === null ? ($data['industry_fallback'] ?? null) : null,
        ], static fn (mixed $v): bool => $v !== null && $v !== '');

        // Strip irrelevant conditional fields based on enquiry_type so hidden stale values cannot leak into CRM records.
        $message = $this->sanitizePlainText((string) $data['message']);
        $fullName = $this->sanitizePlainText((string) $data['full_name']);
        $subject = null;
        $projectName = null;
        $collaborationType = null;
        $projectTimeline = null;
        $expectedStartDate = null;
        $projectObjectives = null;
        $websiteUrl = null;
        $filmDetailsPayload = null;

        if ($normalizedType === EnquiryType::General) {
            $subject = isset($data['subject']) ? $this->resolveGeneralSubjectLabel($data['subject']) : null;
            $budgetMin = null;
            $budgetMax = null;
            $budgetRangeKey = null;
        } elseif ($normalizedType === EnquiryType::Service) {
            $projectName = isset($data['project_name']) ? $this->sanitizePlainText((string) $data['project_name']) : null;
            $subject = $projectName ?: (isset($data['subject']) ? $this->sanitizePlainText((string) $data['subject']) : null);
            $projectTimeline = $data['project_timeline'] ?? null;
            $expectedStartDate = $data['expected_start_date'] ?? null;
            $projectObjectives = ! empty($data['project_objectives']) && is_array($data['project_objectives'])
                ? array_values(array_unique($data['project_objectives']))
                : null;
        } elseif ($normalizedType === EnquiryType::FilmPromotion) {
            $rawFilm = is_array($data['film_details'] ?? null) ? $data['film_details'] : [];
            $selectedStages = ! empty($rawFilm['selected_stages']) && is_array($rawFilm['selected_stages'])
                ? array_values(array_unique($rawFilm['selected_stages']))
                : [];
            $legacyStage = is_string($rawFilm['current_campaign_stage'] ?? null)
                ? CampaignStage::tryFrom($rawFilm['current_campaign_stage'])
                : null;

            $singleEnumStage = $legacyStage;
            if ($singleEnumStage === null && count($selectedStages) === 1) {
                $singleEnumStage = CampaignStage::tryFrom((string) $selectedStages[0]);
            }

            $selectedRequirements = ! empty($rawFilm['selected_requirements']) && is_array($rawFilm['selected_requirements'])
                ? array_values(array_unique($rawFilm['selected_requirements']))
                : [];

            $promoRequirementsText = isset($rawFilm['promotional_requirements']) && trim((string) $rawFilm['promotional_requirements']) !== ''
                ? $this->sanitizePlainText((string) $rawFilm['promotional_requirements'])
                : ($selectedRequirements !== [] ? implode(', ', $selectedRequirements) : null);

            $filmDetailsPayload = [
                'film_title' => isset($rawFilm['film_title']) ? $this->sanitizePlainText((string) $rawFilm['film_title']) : null,
                'production_house' => isset($rawFilm['production_house']) ? $this->sanitizePlainText((string) $rawFilm['production_house']) : null,
                'language' => $rawFilm['language'] ?? null,
                'genre' => $rawFilm['genre'] ?? null,
                'film_status' => $rawFilm['film_status'] ?? null,
                'release_type' => $rawFilm['release_type'] ?? null,
                'release_date' => $rawFilm['release_date'] ?? null,
                'promotional_start_date' => $rawFilm['promotional_start_date'] ?? null,
                'target_audience' => isset($rawFilm['target_audience']) ? $this->sanitizePlainText((string) $rawFilm['target_audience']) : null,
                'current_campaign_stage' => $singleEnumStage?->value,
                'selected_stages' => $selectedStages !== [] ? $selectedStages : null,
                'selected_requirements' => $selectedRequirements !== [] ? $selectedRequirements : null,
                'promotional_requirements' => $promoRequirementsText,
            ];

            $subject = $filmDetailsPayload['film_title']
                ? 'Film Promotion: '.$filmDetailsPayload['film_title']
                : ($data['subject'] ?? 'Film Promotion Enquiry');
        } elseif ($normalizedType === EnquiryType::BusinessPartnership) {
            $collaborationType = $data['collaboration_type'] ?? null;
            $websiteUrl = $data['website_url'] ?? null;
            $budgetMin = null;
            $budgetMax = null;
            $budgetRangeKey = null;
            $subject = $collaborationType !== null
                ? 'Partnership: '.$this->resolveCollaborationLabel($collaborationType)
                : ($data['subject'] ?? null);
        }

        // Compute deterministic idempotency hash when an idempotency_key is provided.
        $idempotencyKeyHash = null;
        $idempotencyPayloadHash = null;
        if (! empty($data['idempotency_key'])) {
            $sessionScope = is_string($data['session_hash'] ?? null) ? $data['session_hash'] : 'direct';
            $idempotencyKeyHash = hash('sha256', $sessionScope.'|'.trim((string) $data['idempotency_key']));
            $idempotencyPayloadHash = hash('sha256', (string) json_encode([
                'type' => $normalizedType->value,
                'full_name' => $fullName,
                'email' => $email,
                'phone' => $phone,
                'message' => $message,
                'service_ids' => $requestedServiceIds,
                'industry_id' => $industryId,
                'budget_range_key' => $budgetRangeKey,
                'collaboration_type' => $collaborationType,
                'film_title' => $filmDetailsPayload['film_title'] ?? null,
            ], JSON_THROW_ON_ERROR));

            $existing = Enquiry::withTrashed()
                ->where('idempotency_key_hash', $idempotencyKeyHash)
                ->first();

            if ($existing !== null) {
                if ($existing->idempotency_payload_hash !== null && hash_equals($existing->idempotency_payload_hash, $idempotencyPayloadHash)) {
                    return $this->formatReceipt($existing, true);
                }

                throw ValidationException::withMessages([
                    'submission_token' => 'This form submission token has already been used for another enquiry. Please refresh and submit again.',
                ]);
            }
        } else {
            // Preserve Phase 09E.1 duplicate protection within 10-minute window when no idempotency token is supplied.
            $duplicateQuery = Enquiry::query()->where('created_at', '>=', now()->subMinutes(10));
            if ($email !== null) {
                $duplicateQuery->where('email', $email);
            } else {
                $duplicateQuery->where('phone', $phone);
            }

            $recentDuplicate = $duplicateQuery
                ->get(['id', 'message'])
                ->first(fn (Enquiry $e): bool => hash_equals(hash('sha256', trim((string) $e->message)), hash('sha256', $message)));

            if ($recentDuplicate !== null) {
                throw ValidationException::withMessages(['message' => 'A matching enquiry was already submitted recently. Please wait before submitting again.']);
            }
        }

        $defaultAssigneeId = $this->resolveConfiguredAssigneeId($normalizedType);
        $adminRecipients = $this->resolveAdminEmailRecipients();

        $publishedPolicy = Page::query()->published()->where('slug', 'privacy-policy')->with('publishedRevision')->first();
        $requirePolicyInProd = (bool) (Setting::query()->where('group', 'privacy')->where('key', 'require_published_privacy_policy_in_production')->value('value') ?? true);
        if (app()->isProduction() && $requirePolicyInProd && $publishedPolicy === null) {
            throw ValidationException::withMessages([
                'privacy_consent' => 'Public enquiry submissions require an approved Privacy Policy notice before live activation. Please contact info@visualvibemedia.in directly.',
            ]);
        }

        $formConfig = Setting::query()->where('group', 'enquiries')->where('key', 'public_form_configuration')->value('value');
        if (is_array($formConfig)) {
            if (array_key_exists('enabled', $formConfig) && ! $formConfig['enabled']) {
                throw ValidationException::withMessages([
                    'enquiry_type' => 'Public form submissions are temporarily paused. Please contact info@visualvibemedia.in directly.',
                ]);
            }
            $allowedTypes = is_array($formConfig['visible_enquiry_types'] ?? null)
                ? $formConfig['visible_enquiry_types']
                : ($formConfig['enabled_types'] ?? null);
            if (is_array($allowedTypes) && $allowedTypes !== [] && ! in_array($normalizedType->value, $allowedTypes, true)) {
                throw ValidationException::withMessages([
                    'enquiry_type' => 'The selected enquiry category is not currently accepting public submissions.',
                ]);
            }
        }

        $customerAckEnabled = (bool) (Setting::query()->where('group', 'enquiries')->where('key', 'customer_acknowledgement_enabled')->value('value') ?? true);
        $adminAlertEnabled = (bool) (Setting::query()->where('group', 'enquiries')->where('key', 'admin_alert_enabled')->value('value') ?? true);
        $defaultPriorityRaw = Setting::query()->where('group', 'enquiries')->where('key', 'default_priority')->value('value');
        $initialPriority = is_string($defaultPriorityRaw) ? (Priority::tryFrom($defaultPriorityRaw) ?? Priority::Normal) : Priority::Normal;

        $policyRevNum = $publishedPolicy?->publishedRevision !== null ? $publishedPolicy->publishedRevision->version_number : 1;
        $resolvedConsentVersion = $publishedPolicy !== null
            ? "privacy-policy:v{$policyRevNum}"
            : trim((string) $data['consent_version']);

        $privacyEvidence = [
            'acknowledged' => true,
            'policy_available' => $publishedPolicy !== null || (bool) ($data['privacy_policy_available'] ?? false),
            'privacy_policy_page_id' => $publishedPolicy?->id,
            'privacy_policy_revision_id' => $publishedPolicy?->published_revision_id,
            'privacy_policy_version' => $resolvedConsentVersion,
            'privacy_policy_published_at' => $publishedPolicy?->published_at?->utc()->toIso8601String(),
            'source_page' => $data['source_page'] ?? null,
            'recorded_at_utc' => now()->utc()->toIso8601String(),
            'elapsed_seconds' => $data['elapsed_seconds'] ?? null,
        ];

        try {
            $enquiry = DB::transaction(function () use (
                $data,
                $normalizedType,
                $fullName,
                $email,
                $phone,
                $primaryServiceId,
                $requestedServiceIds,
                $industryId,
                $portfolioProject,
                $filmCampaign,
                $subject,
                $projectName,
                $collaborationType,
                $message,
                $budgetMin,
                $budgetMax,
                $budgetRangeKey,
                $currency,
                $preferredMethod,
                $expectedStartDate,
                $projectTimeline,
                $projectObjectives,
                $websiteUrl,
                $initialContext,
                $resolvedConsentVersion,
                $privacyEvidence,
                $initialPriority,
                $customerAckEnabled,
                $adminAlertEnabled,
                $idempotencyKeyHash,
                $idempotencyPayloadHash,
                $filmDetailsPayload,
                $defaultAssigneeId,
                $adminRecipients,
            ): Enquiry {
                $reference = $this->generateUniqueReference();

                $enquiry = Enquiry::create([
                    'enquiry_reference' => $reference,
                    'enquiry_type' => $normalizedType,
                    'full_name' => $fullName,
                    'email' => $email,
                    'phone' => $phone,
                    'company_name' => isset($data['company_name']) ? $this->sanitizePlainText((string) $data['company_name']) : null,
                    'designation' => isset($data['designation']) ? $this->sanitizePlainText((string) $data['designation']) : null,
                    'website_url' => $websiteUrl,
                    'city' => isset($data['city']) ? $this->sanitizePlainText((string) $data['city']) : null,
                    'service_id' => $primaryServiceId,
                    'industry_id' => $industryId,
                    'portfolio_project_id' => $portfolioProject?->id,
                    'film_campaign_id' => $filmCampaign?->id,
                    'subject' => $subject,
                    'project_name' => $projectName,
                    'collaboration_type' => $collaborationType,
                    'message' => $message,
                    'budget_min' => $budgetMin,
                    'budget_max' => $budgetMax,
                    'budget_range_key' => $budgetRangeKey,
                    'currency' => $currency,
                    'preferred_contact_method' => $preferredMethod?->value,
                    'expected_start_date' => $expectedStartDate,
                    'project_timeline' => $projectTimeline,
                    'project_objectives' => $projectObjectives,
                    // Server-controlled initial state — cannot be overridden by public payload!
                    'status' => LeadStatus::New,
                    'priority' => $initialPriority,
                    'assigned_admin_id' => $defaultAssigneeId,
                    'source_page' => $data['source_page'] ?? null,
                    'source_channel' => $data['source_channel'] ?? 'website',
                    'utm_source' => isset($data['utm_source']) ? $this->sanitizePlainText((string) $data['utm_source']) : null,
                    'utm_medium' => isset($data['utm_medium']) ? $this->sanitizePlainText((string) $data['utm_medium']) : null,
                    'utm_campaign' => isset($data['utm_campaign']) ? $this->sanitizePlainText((string) $data['utm_campaign']) : null,
                    'utm_term' => isset($data['utm_term']) ? $this->sanitizePlainText((string) $data['utm_term']) : null,
                    'utm_content' => isset($data['utm_content']) ? $this->sanitizePlainText((string) $data['utm_content']) : null,
                    'initial_context' => $initialContext !== [] ? $initialContext : null,
                    'privacy_consent_at' => now(),
                    'consent_version' => $resolvedConsentVersion,
                    'privacy_evidence' => $privacyEvidence,
                    'idempotency_key_hash' => $idempotencyKeyHash,
                    'idempotency_payload_hash' => $idempotencyPayloadHash,
                    'last_activity_at' => now(),
                ]);

                if ($requestedServiceIds !== []) {
                    $pivot = [];
                    foreach ($requestedServiceIds as $idx => $serviceId) {
                        $pivot[$serviceId] = [
                            'is_primary' => $idx === 0,
                            'sort_order' => $idx + 1,
                        ];
                    }
                    $enquiry->services()->sync($pivot);
                }

                if ($enquiry->enquiry_type === EnquiryType::FilmPromotion) {
                    $enquiry->filmDetails()->create($filmDetailsPayload ?? []);
                }

                $enquiry->statusHistory()->create([
                    'previous_status' => null,
                    'new_status' => LeadStatus::New,
                    'changed_by_admin_id' => null,
                    'remarks' => 'Submitted through public enquiry service',
                ]);

                if ($defaultAssigneeId !== null) {
                    $enquiry->assignmentHistory()->create([
                        'previous_admin_id' => null,
                        'assigned_admin_id' => $defaultAssigneeId,
                        'assigned_by_admin_id' => null,
                        'reason' => 'Auto-assigned from configured default lead routing',
                    ]);
                }

                Audit::recordModel(
                    AuditEvent::RecordCreated,
                    'enquiries',
                    null,
                    $enquiry,
                    "Created enquiry {$enquiry->enquiry_reference}",
                    null,
                    ['status' => LeadStatus::New->value, 'enquiry_type' => $enquiry->enquiry_type->value]
                );

                // Durable email outbox intent rows inside the exact same transaction!
                $shouldAck = $email !== null && $customerAckEnabled;
                $customerNotification = EnquiryNotification::create([
                    'enquiry_id' => $enquiry->id,
                    'notification_type' => EnquiryNotification::TYPE_CUSTOMER_ACKNOWLEDGEMENT,
                    'recipient_email' => $email ?? '',
                    'recipient_admin_id' => null,
                    'status' => $shouldAck ? EnquiryNotification::STATUS_QUEUED : EnquiryNotification::STATUS_SKIPPED,
                    'dedupe_key' => "enq-ack-{$enquiry->id}",
                    'queued_at' => $shouldAck ? now() : null,
                ]);

                /** @var list<EnquiryNotification> $adminNotifications */
                $adminNotifications = [];
                foreach ($adminRecipients as $idx => $recipient) {
                    $adminNotifications[] = EnquiryNotification::create([
                        'enquiry_id' => $enquiry->id,
                        'notification_type' => EnquiryNotification::TYPE_ADMIN_ALERT,
                        'recipient_email' => $recipient['email'],
                        'recipient_admin_id' => $recipient['admin_id'],
                        'status' => $adminAlertEnabled ? EnquiryNotification::STATUS_QUEUED : EnquiryNotification::STATUS_SKIPPED,
                        'dedupe_key' => "enq-admin-{$enquiry->id}-{$idx}",
                        'queued_at' => $adminAlertEnabled ? now() : null,
                    ]);
                }

                DB::afterCommit(function () use ($enquiry, $customerNotification, $adminNotifications, $adminAlertEnabled): void {
                    $isFilm = $enquiry->enquiry_type === EnquiryType::FilmPromotion;
                    $this->notifications->notifyByPermission(
                        'enquiries.view',
                        NotificationCategory::Enquiry,
                        $isFilm ? 'enquiry.film_received' : 'enquiry.received',
                        $isFilm
                            ? "New film enquiry {$enquiry->enquiry_reference}"
                            : "New enquiry {$enquiry->enquiry_reference}",
                        "A new {$enquiry->enquiry_type->value} enquiry has arrived.",
                        "/admin/enquiries/{$enquiry->id}",
                        $enquiry,
                        "enq-new-{$enquiry->id}"
                    );

                    if ($customerNotification->status === EnquiryNotification::STATUS_QUEUED) {
                        SendEnquiryCustomerAcknowledgementJob::dispatch($customerNotification->id);
                    }

                    if ($adminAlertEnabled) {
                        foreach ($adminNotifications as $adminNote) {
                            if ($adminNote->status === EnquiryNotification::STATUS_QUEUED) {
                                SendEnquiryAdminNotificationJob::dispatch($adminNote->id);
                            }
                        }
                    }
                });

                return $enquiry;
            }, 3);
        } catch (UniqueConstraintViolationException $e) {
            if ($idempotencyKeyHash !== null) {
                $existing = Enquiry::withTrashed()->where('idempotency_key_hash', $idempotencyKeyHash)->first();
                if ($existing !== null && $existing->idempotency_payload_hash !== null && hash_equals($existing->idempotency_payload_hash, $idempotencyPayloadHash)) {
                    return $this->formatReceipt($existing, true);
                }
            }

            throw $e;
        }

        return $this->formatReceipt($enquiry, false);
    }

    public function generateUniqueReference(): string
    {
        $prefix = 'VVM-'.now()->utc()->format('Ymd').'-';

        for ($attempt = 0; $attempt < 15; $attempt++) {
            $candidate = $prefix.strtoupper(Str::random(6));
            if (! Enquiry::withTrashed()->where('enquiry_reference', $candidate)->exists()) {
                return $candidate;
            }
        }

        return $prefix.strtoupper(Str::ulid()->toBase32());
    }

    /**
     * @return array{
     *   enquiry_reference: string,
     *   enquiry_type: string,
     *   status: string,
     *   submitted_at: string,
     *   email_acknowledgement_status: 'queued'|'not_applicable',
     *   duplicate_replayed: bool
     * }
     */
    private function formatReceipt(Enquiry $enquiry, bool $replayed): array
    {
        return [
            'enquiry_reference' => $enquiry->enquiry_reference,
            'enquiry_type' => $enquiry->enquiry_type->value,
            'status' => $enquiry->status->value,
            'submitted_at' => $enquiry->created_at?->toIso8601String() ?? now()->toIso8601String(),
            'email_acknowledgement_status' => trim((string) ($enquiry->email ?? '')) !== '' ? 'queued' : 'not_applicable',
            'duplicate_replayed' => $replayed,
        ];
    }

    private function sanitizePlainText(string $value): string
    {
        return trim(str_replace(["\0", "\r\n", "\r"], ['', "\n", "\n"], $value));
    }

    /** @param class-string<Service|Industry> $modelClass */
    private function resolvePublishedSlug(string $modelClass, mixed $rawSlug): ?string
    {
        if (! is_string($rawSlug) || trim($rawSlug) === '') {
            return null;
        }

        $slug = strtolower(trim($rawSlug));
        if (preg_match('/^[a-z0-9-]+$/', $slug) !== 1) {
            return null;
        }

        return $modelClass::query()->published()->where('slug', $slug)->exists() ? $slug : null;
    }

    private function resolveGeneralSubjectLabel(string $raw): string
    {
        $clean = $this->sanitizePlainText($raw);
        foreach (EnquiryFormSchema::generalSubjects() as $opt) {
            if ($opt['value'] === $clean) {
                return $opt['label'];
            }
        }

        return $clean;
    }

    private function resolveCollaborationLabel(string $key): string
    {
        foreach (EnquiryFormSchema::collaborationTypes() as $opt) {
            if ($opt['value'] === $key) {
                return $opt['label'];
            }
        }

        return $key;
    }

    private function resolveConfiguredAssigneeId(EnquiryType $type): ?int
    {
        $prefs = Setting::query()
            ->where('group', 'enquiries')
            ->where('key', 'notification_preferences')
            ->value('value');

        if (! is_array($prefs)) {
            return null;
        }

        $candidateId = $type === EnquiryType::FilmPromotion
            ? ($prefs['film_assignee_admin_id'] ?? $prefs['default_assignee_admin_id'] ?? null)
            : ($prefs['default_assignee_admin_id'] ?? null);

        if (! is_numeric($candidateId)) {
            return null;
        }

        $assignee = Admin::query()->active()->find((int) $candidateId);

        return ($assignee !== null && $assignee->hasPermission('enquiries.view')) ? $assignee->id : null;
    }

    /** @return list<array{email: string, admin_id: ?int}> */
    private function resolveAdminEmailRecipients(): array
    {
        $recipients = [];
        $seen = [];

        $push = static function (string $email, ?int $adminId = null) use (&$recipients, &$seen): void {
            $normalized = Str::lower(trim($email));
            if ($normalized === '' || ! filter_var($normalized, FILTER_VALIDATE_EMAIL) || isset($seen[$normalized])) {
                return;
            }
            $seen[$normalized] = true;
            $recipients[] = ['email' => $normalized, 'admin_id' => $adminId];
        };

        $configuredRecipient = Setting::query()
            ->where('group', 'enquiries')
            ->where('key', 'recipient_email')
            ->value('value');

        if (is_string($configuredRecipient)) {
            $push($configuredRecipient);
        }

        $prefs = Setting::query()
            ->where('group', 'enquiries')
            ->where('key', 'notification_preferences')
            ->value('value');

        if (is_array($prefs) && is_array($prefs['admin_emails'] ?? null)) {
            foreach ($prefs['admin_emails'] as $email) {
                if (is_string($email)) {
                    $push($email);
                }
            }
        }

        $eligibleAdmins = Admin::query()
            ->active()
            ->whereHas('roles.permissions', fn ($q) => $q->where('key', 'enquiries.view'))
            ->get(['id', 'email', 'status', 'two_factor_confirmed_at']);

        foreach ($eligibleAdmins as $admin) {
            if ($admin->securityEligible()) {
                $push((string) $admin->email, $admin->id);
            }
        }

        if ($recipients === []) {
            $fallback = config()->string('site.email', 'info@visualvibemedia.in');
            $push($fallback);
        }

        return $recipients;
    }
}
