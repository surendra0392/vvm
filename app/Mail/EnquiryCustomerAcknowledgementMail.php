<?php

namespace App\Mail;

use App\Models\Enquiry;
use Illuminate\Bus\Queueable;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Address;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;
use Illuminate\Queue\SerializesModels;

/**
 * Customer-facing enquiry receipt confirmation email.
 * Security rule: NEVER include raw visitor messages or confidential film briefs.
 */
class EnquiryCustomerAcknowledgementMail extends Mailable
{
    use Queueable, SerializesModels;

    public function __construct(
        public readonly Enquiry $enquiry,
    ) {}

    public function envelope(): Envelope
    {
        return new Envelope(
            from: new Address(
                config()->string('mail.from.address', 'info@visualvibemedia.in'),
                config()->string('mail.from.name', 'Visual Vibe Media'),
            ),
            subject: "We've Received Your Enquiry | Visual Vibe Media",
        );
    }

    public function content(): Content
    {
        return new Content(
            view: 'emails.enquiry-customer-acknowledgement',
            text: 'emails.enquiry-customer-acknowledgement-text',
            with: [
                'recipientName' => $this->enquiry->full_name,
                'reference' => $this->enquiry->enquiry_reference,
                'companyEmail' => config()->string('site.email', 'info@visualvibemedia.in'),
                'tagline' => config()->string('site.tagline', 'We Create. We Connect. We Make Brands Visible.'),
                'websiteUrl' => rtrim(config()->string('site.canonical_url', 'https://visualvibemedia.in'), '/').'/',
            ],
        );
    }
}
