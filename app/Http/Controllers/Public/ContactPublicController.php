<?php

namespace App\Http\Controllers\Public;

use App\Services\PublicContent\PublicContactResolver;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;
use Symfony\Component\HttpFoundation\Response as HttpResponse;

class ContactPublicController
{
    public function show(Request $request, PublicContactResolver $contactResolver): Response
    {
        $data = $contactResolver->resolvePublic($request);

        return Inertia::render('public/contact/index', [
            'contactPage' => $data,
            'seo' => $data['seo'],
            'headerVariant' => ($data['is_published'] && $data['has_hero']) ? 'transparent' : 'solid',
        ]);
    }

    public function thankYou(Request $request): RedirectResponse|HttpResponse
    {
        $receipt = $request->session()->get('public_enquiry_receipt');

        if (! is_array($receipt) || empty($receipt['enquiry_reference'])) {
            return redirect()->route('public.contact.show');
        }

        $seo = [
            'title' => 'Enquiry Received | '.config()->string('app.name', 'Visual Vibe Media'),
            'description' => 'Your enquiry reference confirmation from Visual Vibe Media.',
            'canonical' => rtrim(config()->string('site.canonical_url'), '/').'/contact',
            'og_title' => 'Enquiry Received | '.config()->string('app.name', 'Visual Vibe Media'),
            'og_description' => 'Your enquiry has been received successfully by Visual Vibe Media.',
            'og_image' => null,
            'robots_index' => false,
            'robots_follow' => false,
        ];

        $response = Inertia::render('public/contact/thank-you', [
            'receipt' => [
                'enquiry_reference' => (string) $receipt['enquiry_reference'],
                'enquiry_type' => (string) ($receipt['enquiry_type'] ?? 'general'),
                'submitted_at' => (string) ($receipt['submitted_at'] ?? ''),
                'email_acknowledgement_status' => (string) ($receipt['email_acknowledgement_status'] ?? 'not_applicable'),
                'duplicate_replayed' => (bool) ($receipt['duplicate_replayed'] ?? false),
            ],
            'seo' => $seo,
            'headerVariant' => 'solid',
        ])->toResponse($request);

        $response->headers->set('X-Robots-Tag', 'noindex, nofollow');
        $response->headers->set('Cache-Control', 'no-store, private');

        return $response;
    }
}
