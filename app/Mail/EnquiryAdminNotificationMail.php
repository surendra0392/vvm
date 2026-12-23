<?php

namespace App\Mail;

use App\Enums\EnquiryType;
use App\Models\Enquiry;
use Illuminate\Bus\Queueable;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Address;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;
use Illuminate\Queue\SerializesModels;

/**
 * Internal administrator notification email.
 * Security rule: Uses minimal non-confidential classification and links authorized staff into CRM.
 */
class EnquiryAdminNotificationMail extends Mailable
{
    use Queueable, SerializesModels;

    public function __construct(
        public readonly Enquiry $enquiry,
    ) {}

    public function envelope(): Envelope
    {
        $prefix = match ($this->enquiry->enquiry_type) {
            EnquiryType::FilmPromotion => 'New Film Promotion Enquiry',
            EnquiryType::Service => 'New Project Enquiry',
            EnquiryType::BusinessPartnership => 'New Partnership Enquiry',
            default => 'New Enquiry',
        };

        return new Envelope(
            from: new Address(
                config()->string('mail.from.address', 'info@visualvibemedia.in'),
                config()->string('mail.from.name', 'Visual Vibe Media'),
            ),
            subject: "{$prefix} — {$this->enquiry->enquiry_reference}",
        );
    }

    public function content(): Content
    {
        $this->enquiry->loadMissing(['service:id,name', 'industry:id,name']);

        $typeLabel = match ($this->enquiry->enquiry_type) {
            EnquiryType::FilmPromotion => 'Film Promotion Enquiry',
            EnquiryType::Service => 'Project / Service Enquiry',
            EnquiryType::BusinessPartnership => 'Business / Partnership Enquiry',
            default => 'General Enquiry',
        };

        $submittedAtIst = $this->enquiry->created_at
            ?->setTimezone(config()->string('site.presentation_timezone', 'Asia/Kolkata'))
            ->format('d M Y, h:i A \I\S\T') ?? '';

        return new Content(
            view: 'emails.enquiry-admin-notification',
            text: 'emails.enquiry-admin-notification-text',
            with: [
                'reference' => $this->enquiry->enquiry_reference,
                'typeLabel' => $typeLabel,
                'serviceName' => $this->enquiry->service?->name,
                'industryName' => $this->enquiry->industry?->name,
                'submittedAtIst' => $submittedAtIst,
                'adminUrl' => rtrim(config()->string('app.url'), '/')."/admin/enquiries/{$this->enquiry->id}",
            ],
        );
    }
}
