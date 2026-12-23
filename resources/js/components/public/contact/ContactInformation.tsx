import { usePage } from '@inertiajs/react';
import {
    Clock,
    ExternalLink,
    Globe,
    Mail,
    MapPin,
    MessageCircle,
    Phone,
} from 'lucide-react';
import type { PublicSectionDto, PublicSiteData } from '@/types/public';

export function ContactInformation({
    section,
    isDark = false,
}: {
    section?: PublicSectionDto | null;
    isDark?: boolean;
}) {
    void isDark;
    const { publicSite } = usePage<{ publicSite?: PublicSiteData }>().props;

    const email = publicSite?.contact?.email || 'info@visualvibemedia.in';
    const websiteUrl =
        publicSite?.brand?.website_url || 'https://visualvibemedia.in/';
    const phone = publicSite?.contact?.phone || null;
    const whatsapp = publicSite?.contact?.whatsapp || null;
    const address = publicSite?.contact?.address || null;
    const businessHours = publicSite?.contact?.business_hours || null;
    const socialLinks = publicSite?.social ?? [];

    return (
        <aside
            id={section?.section_key ?? 'contact-information'}
            className="vvm-spotlight-card space-y-6 border border-gold/28 bg-[#0c0b09] p-7 text-ivory shadow-[0_24px_70px_rgba(0,0,0,0.55)] sm:p-8"
        >
            <div className="space-y-2 border-b border-white/12 pb-5">
                <p className="font-display text-xs font-semibold tracking-[0.2em] text-gold uppercase">
                    {section?.eyebrow ?? 'DIRECT CONTACT'}
                </p>
                <h2 className="font-display text-2xl font-semibold text-ivory">
                    {section?.heading ?? 'Direct Studio'}{' '}
                    <span className="text-gold">
                        {section?.config?.highlighted_phrase ?? 'Channels.'}
                    </span>
                </h2>
                <p className="text-sm leading-relaxed text-[#d8d3c8]">
                    {section?.description ??
                        'Prefer to reach out directly? Connect with Visual Vibe Media via our verified studio channels below.'}
                </p>
            </div>

            <dl className="space-y-4 text-sm">
                <div className="flex items-start gap-3">
                    <Mail
                        className="mt-0.5 h-4 w-4 shrink-0 text-gold"
                        aria-hidden="true"
                    />
                    <div>
                        <dt className="text-xs font-medium tracking-wider text-silver uppercase">
                            Email
                        </dt>
                        <dd className="mt-0.5">
                            <a
                                href={`mailto:${email}`}
                                className="font-medium text-ivory underline decoration-gold/40 underline-offset-4 transition-colors hover:text-gold"
                            >
                                {email}
                            </a>
                        </dd>
                    </div>
                </div>

                <div className="flex items-start gap-3">
                    <Globe
                        className="mt-0.5 h-4 w-4 shrink-0 text-gold"
                        aria-hidden="true"
                    />
                    <div>
                        <dt className="text-xs font-medium tracking-wider text-silver uppercase">
                            Official Website
                        </dt>
                        <dd className="mt-0.5">
                            <a
                                href={websiteUrl}
                                target="_blank"
                                rel="noopener noreferrer"
                                className="inline-flex items-center gap-1.5 font-medium text-ivory underline decoration-gold/40 underline-offset-4 transition-colors hover:text-gold"
                            >
                                <span>{websiteUrl.replace(/\/$/, '')}</span>
                                <ExternalLink
                                    className="h-3.5 w-3.5"
                                    aria-hidden="true"
                                />
                            </a>
                        </dd>
                    </div>
                </div>

                {phone ? (
                    <div className="flex items-start gap-3">
                        <Phone
                            className="mt-0.5 h-4 w-4 shrink-0 text-gold"
                            aria-hidden="true"
                        />
                        <div>
                            <dt className="text-xs font-medium tracking-wider text-silver uppercase">
                                Telephone
                            </dt>
                            <dd className="mt-0.5">
                                <a
                                    href={`tel:${phone.replace(/[^\d+]/g, '')}`}
                                    className="font-medium text-ivory hover:text-gold"
                                >
                                    {phone}
                                </a>
                            </dd>
                        </div>
                    </div>
                ) : null}

                {whatsapp ? (
                    <div className="flex items-start gap-3">
                        <MessageCircle
                            className="mt-0.5 h-4 w-4 shrink-0 text-gold"
                            aria-hidden="true"
                        />
                        <div>
                            <dt className="text-xs font-medium tracking-wider text-silver uppercase">
                                WhatsApp Business
                            </dt>
                            <dd className="mt-0.5 font-medium text-ivory">
                                {whatsapp}
                            </dd>
                        </div>
                    </div>
                ) : null}

                {address ? (
                    <div className="flex items-start gap-3">
                        <MapPin
                            className="mt-0.5 h-4 w-4 shrink-0 text-gold"
                            aria-hidden="true"
                        />
                        <div>
                            <dt className="text-xs font-medium tracking-wider text-silver uppercase">
                                Studio Address
                            </dt>
                            <dd className="mt-0.5 leading-relaxed text-[#d8d3c8]">
                                {address}
                            </dd>
                        </div>
                    </div>
                ) : null}

                {businessHours ? (
                    <div className="flex items-start gap-3">
                        <Clock
                            className="mt-0.5 h-4 w-4 shrink-0 text-gold"
                            aria-hidden="true"
                        />
                        <div>
                            <dt className="text-xs font-medium tracking-wider text-silver uppercase">
                                Business Hours
                            </dt>
                            <dd className="mt-0.5 text-[#d8d3c8]">
                                {businessHours}
                            </dd>
                        </div>
                    </div>
                ) : null}
            </dl>

            {socialLinks.length > 0 ? (
                <div className="space-y-3 border-t border-white/12 pt-5">
                    <p className="text-xs font-semibold tracking-wider text-silver uppercase">
                        Official Channels
                    </p>
                    <div className="flex flex-wrap gap-2">
                        {socialLinks.map((social) => (
                            <a
                                key={social.platform}
                                href={social.href}
                                target="_blank"
                                rel="noopener noreferrer"
                                className="inline-flex items-center gap-1.5 rounded-[2px] border border-gold/28 bg-[#141310] px-3 py-1.5 text-xs font-medium text-ivory transition-colors hover:border-gold hover:bg-gold hover:text-obsidian"
                            >
                                <span>{social.label}</span>
                                <ExternalLink
                                    className="h-3 w-3"
                                    aria-hidden="true"
                                />
                            </a>
                        ))}
                    </div>
                </div>
            ) : null}
        </aside>
    );
}
