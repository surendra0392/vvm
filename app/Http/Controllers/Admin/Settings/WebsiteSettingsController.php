<?php

namespace App\Http\Controllers\Admin\Settings;

use App\Enums\AssetStatus;
use App\Enums\AuditEvent;
use App\Enums\SettingGroup;
use App\Enums\Visibility;
use App\Mail\AuthorizedSystemTestMail;
use App\Models\Admin;
use App\Models\EnquiryNotification;
use App\Models\MediaAsset;
use App\Models\Page;
use App\Services\Settings\SettingsService;
use App\Support\Admin\Audit;
use App\Support\Crm\EnquiryFormSchema;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Mail;
use Inertia\Inertia;
use Inertia\Response;

final class WebsiteSettingsController
{
    public function __construct(
        private readonly SettingsService $settings,
    ) {}

    public function company(): Response
    {
        return Inertia::render('admin/settings/company', [
            'company' => $this->settings->groupForAdmin(SettingGroup::Company->value),
            'branding' => $this->settings->groupForAdmin(SettingGroup::Branding->value),
            'social' => $this->settings->groupForAdmin(SettingGroup::SocialMedia->value),
            'website' => $this->settings->groupForAdmin(SettingGroup::Website->value),
            'pickerAssets' => $this->publicAssets(),
        ]);
    }

    public function updateCompany(Request $request): RedirectResponse
    {
        $admin = $request->user('admin');
        abort_unless($admin instanceof Admin, 401);

        $section = (string) $request->input('section', 'company');

        if ($section === 'branding') {
            abort_unless($admin->hasPermission('settings.branding.update'), 403);
            $payload = $request->only([
                'primary_logo', 'alternate_logo', 'dark_logo', 'horizontal_logo',
                'brand_symbol', 'footer_logo', 'email_logo', 'favicon', 'default_social_image',
            ]);
            $this->settings->updateGroup(SettingGroup::Branding->value, $payload, $admin);

            return back()->with('admin_status', 'Branding & visual asset configuration updated.');
        }

        if ($section === 'social') {
            abort_unless($admin->hasPermission('settings.update'), 403);
            $payload = $request->only(['instagram', 'facebook', 'linkedin', 'youtube', 'x']);
            $this->settings->updateGroup(SettingGroup::SocialMedia->value, $payload, $admin);

            return back()->with('admin_status', 'Verified social media profiles updated.');
        }

        if ($section === 'footer') {
            abort_unless($admin->hasPermission('settings.update'), 403);
            $payload = $request->only([
                'footer_brand_statement', 'footer_copyright', 'footer_cta_label',
                'footer_cta_url', 'footer_section_order',
            ]);
            $this->settings->updateGroup(SettingGroup::Website->value, $payload, $admin);

            return back()->with('admin_status', 'Website footer settings updated.');
        }

        abort_unless($admin->hasPermission('settings.update'), 403);
        $payload = $request->only([
            'name', 'legal_name', 'tagline', 'description', 'website_url',
            'primary_email', 'phone_number', 'whatsapp_number', 'whatsapp_default_message',
            'office_address', 'country', 'state', 'city', 'postal_code', 'business_hours', 'map_url',
        ]);
        $this->settings->updateGroup(SettingGroup::Company->value, $payload, $admin);

        return back()->with('admin_status', 'Company identity & contact settings updated.');
    }

    public function email(): Response
    {
        $failedCount = EnquiryNotification::query()->where('status', EnquiryNotification::STATUS_FAILED)->count();
        $sentCount = EnquiryNotification::query()->where('status', EnquiryNotification::STATUS_SENT)->count();

        return Inertia::render('admin/settings/email', [
            'enquiries' => $this->settings->groupForAdmin(SettingGroup::Enquiries->value),
            'infrastructure' => $this->settings->mailInfrastructureStatus(),
            'notificationStats' => [
                'sent' => $sentCount,
                'failed' => $failedCount,
            ],
        ]);
    }

    public function updateEmail(Request $request): RedirectResponse
    {
        $admin = $request->user('admin');
        abort_unless($admin instanceof Admin && $admin->hasPermission('settings.notifications.update'), 403);

        $payload = $request->only([
            'sender_name',
            'sender_email',
            'reply_to_email',
            'recipient_email',
            'customer_acknowledgement_enabled',
            'admin_alert_enabled',
            'notification_preferences',
        ]);

        $this->settings->updateGroup(SettingGroup::Enquiries->value, $payload, $admin);

        return back()->with('admin_status', 'Email identity and notification routing updated.');
    }

    public function sendTestMail(Request $request): RedirectResponse
    {
        $admin = $request->user('admin');
        abort_unless($admin instanceof Admin && $admin->hasPermission('settings.notifications.update'), 403);

        $data = $request->validate([
            'test_recipient' => ['required', 'email:rfc', 'max:255'],
        ]);

        $recipient = trim((string) $data['test_recipient']);
        $mailer = (string) config('mail.default', 'log');
        $ist = now('Asia/Kolkata')->format('d M Y, h:i A \I\S\T');

        Mail::to($recipient)->send(new AuthorizedSystemTestMail($admin->name, $ist, $mailer));

        Audit::recordModel(
            AuditEvent::SettingsUpdated,
            'email',
            $admin,
            null,
            "Triggered authorized test email verification via '{$mailer}' transport",
            null,
            ['mailer' => $mailer, 'recipient_domain' => substr(strrchr($recipient, '@') ?: '', 1)],
        );

        $note = $mailer === 'log'
            ? "Local test mail written to application mail log ({$mailer} driver). External SMTP delivery requires production SMTP credentials."
            : "Test verification email dispatched via {$mailer} driver.";

        return back()->with('admin_status', $note);
    }

    public function enquiries(): Response
    {
        return Inertia::render('admin/settings/enquiries', [
            'enquiries' => $this->settings->groupForAdmin(SettingGroup::Enquiries->value),
            'system' => $this->settings->groupForAdmin(SettingGroup::System->value),
            'defaultFormConfig' => EnquiryFormSchema::defaultStoredConfiguration(),
            'visitorTypes' => EnquiryFormSchema::VISITOR_TYPE_KEYS,
            'eligibleAdmins' => Admin::query()->active()->orderBy('name')->get(['id', 'name', 'email']),
        ]);
    }

    public function updateEnquiries(Request $request): RedirectResponse
    {
        $admin = $request->user('admin');
        abort_unless($admin instanceof Admin && $admin->hasPermission('settings.update'), 403);

        $payload = $request->only([
            'default_priority',
            'public_form_configuration',
            'notification_preferences',
        ]);

        $this->settings->updateGroup(SettingGroup::Enquiries->value, $payload, $admin);

        return back()->with('admin_status', 'Public enquiry form & lead routing configuration saved.');
    }

    public function analytics(): Response
    {
        return Inertia::render('admin/settings/analytics', [
            'analytics' => $this->settings->groupForAdmin(SettingGroup::Analytics->value),
            'allowedEvents' => SettingsService::ALLOWED_ANALYTICS_EVENTS,
            'environment' => app()->environment(),
        ]);
    }

    public function updateAnalytics(Request $request): RedirectResponse
    {
        $admin = $request->user('admin');
        abort_unless($admin instanceof Admin && $admin->hasPermission('settings.analytics.update'), 403);

        $payload = $request->only([
            'enabled',
            'require_consent',
            'google_analytics_measurement_id',
            'google_tag_manager_container_id',
            'meta_pixel_id',
            'allowed_events',
        ]);

        $this->settings->updateGroup(SettingGroup::Analytics->value, $payload, $admin);

        return back()->with('admin_status', 'Analytics configuration updated cleanly.');
    }

    public function privacy(): Response
    {
        $legalPages = Page::query()
            ->whereIn('slug', ['privacy-policy', 'terms-and-conditions'])
            ->with('publishedRevision')
            ->get()
            ->map(fn (Page $p): array => [
                'id' => $p->id,
                'title' => $p->title,
                'slug' => $p->slug,
                'status' => $p->status->value,
                'published_at' => $p->published_at?->toIso8601String(),
                'published_version' => $p->publishedRevision ? "v{$p->publishedRevision->version_number}" : null,
                'edit_url' => "/admin/pages/{$p->id}",
                'preview_url' => "/admin/pages/{$p->id}/preview",
            ])
            ->values()
            ->all();

        return Inertia::render('admin/settings/privacy', [
            'privacy' => $this->settings->groupForAdmin(SettingGroup::Privacy->value),
            'enquiriesConsentVersion' => $this->settings->groupForAdmin(SettingGroup::Enquiries->value)['consent_version'] ?? null,
            'legalPages' => $legalPages,
        ]);
    }

    public function updatePrivacy(Request $request): RedirectResponse
    {
        $admin = $request->user('admin');
        abort_unless($admin instanceof Admin && $admin->hasPermission('settings.privacy.update'), 403);

        $payload = $request->only([
            'consent_banner_enabled',
            'consent_version',
            'require_published_privacy_policy_in_production',
            'banner_heading',
            'banner_description',
            'categories',
        ]);

        $this->settings->updateGroup(SettingGroup::Privacy->value, $payload, $admin);

        if ($request->filled('consent_version')) {
            $this->settings->updateGroup(SettingGroup::Enquiries->value, [
                'consent_version' => $request->input('consent_version'),
            ], $admin);
        }

        return back()->with('admin_status', 'Privacy preferences and notice configuration saved.');
    }

    /** @return list<array<string, mixed>> */
    private function publicAssets(): array
    {
        return array_map(
            static fn (MediaAsset $a): array => [
                'id' => $a->id,
                'title' => $a->title,
                'url' => $a->publicUrl('card') ?? $a->publicUrl(),
                'alt' => $a->alt_text ?? $a->title,
            ],
            array_values(MediaAsset::query()
                ->where('visibility', Visibility::Public)
                ->where('asset_status', AssetStatus::Active)
                ->with('media')
                ->orderBy('title')
                ->get()
                ->all()),
        );
    }
}
