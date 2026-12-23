export type NavItem = {
    label: string;
    href: string;
    permission?: string;
    matchPrefix?: string;
};

export type NavGroup = {
    label: string;
    items: NavItem[];
};

export const ADMIN_NAVIGATION: NavGroup[] = [
    {
        label: 'Workspace',
        items: [
            {
                label: 'Dashboard',
                href: '/admin/dashboard',
                permission: 'dashboard.view',
            },
        ],
    },
    {
        label: 'Website Content',
        items: [
            {
                label: 'Pages CMS',
                href: '/admin/pages',
                permission: 'pages.view',
                matchPrefix: '/admin/pages',
            },
            {
                label: 'Reusable Blocks',
                href: '/admin/reusable-blocks',
                permission: 'reusable-blocks.view',
            },
            {
                label: 'Services',
                href: '/admin/services',
                permission: 'services.view',
                matchPrefix: '/admin/services',
            },
            {
                label: 'Industries',
                href: '/admin/industries',
                permission: 'industries.view',
                matchPrefix: '/admin/industries',
            },
            { label: 'FAQs', href: '/admin/faqs', permission: 'faqs.view' },
            {
                label: 'FAQ Categories',
                href: '/admin/faq-categories',
                permission: 'faqs.view',
            },
            {
                label: 'Content Reviews',
                href: '/admin/reviews',
                permission: 'content-reviews.view',
                matchPrefix: '/admin/reviews',
            },
            {
                label: 'Publication Schedule',
                href: '/admin/publication-schedule',
                permission: 'content-reviews.view',
            },
        ],
    },
    {
        label: 'Portfolio & Campaigns',
        items: [
            {
                label: 'Portfolio Projects',
                href: '/admin/portfolio',
                permission: 'portfolio.view',
                matchPrefix: '/admin/portfolio',
            },
            {
                label: 'Project Metrics',
                href: '/admin/metrics',
                permission: 'portfolio.view',
            },
            {
                label: 'Film Campaigns',
                href: '/admin/film-campaigns',
                permission: 'film-campaigns.view',
                matchPrefix: '/admin/film-campaigns',
            },
        ],
    },
    {
        label: 'Media',
        items: [
            {
                label: 'Media Library',
                href: '/admin/media',
                permission: 'media.view',
            },
            {
                label: 'Asset Inventory',
                href: '/admin/media?view=inventory',
                permission: 'media.view',
            },
            {
                label: 'Media Folders',
                href: '/admin/media/folders',
                permission: 'media.view',
            },
            {
                label: 'Processing & Integrity',
                href: '/admin/media?view=integrity',
                permission: 'media.view',
            },
            {
                label: 'Upload Media',
                href: '/admin/media/upload',
                permission: 'media.upload',
            },
        ],
    },
    {
        label: 'Business / CRM',
        items: [
            {
                label: 'CRM Overview',
                href: '/admin/crm',
                permission: 'enquiries.view',
            },
            {
                label: 'Enquiry Inbox',
                href: '/admin/enquiries',
                permission: 'enquiries.view',
                matchPrefix: '/admin/enquiries',
            },
            {
                label: 'Lead Pipeline',
                href: '/admin/pipeline',
                permission: 'enquiries.view',
            },
            {
                label: 'Follow-ups',
                href: '/admin/follow-ups',
                permission: 'enquiries.view',
            },
            {
                label: 'Proposals',
                href: '/admin/proposals',
                permission: 'enquiries.view',
            },
            {
                label: 'Conversions',
                href: '/admin/conversions',
                permission: 'enquiries.view',
            },
            {
                label: 'Clients',
                href: '/admin/clients',
                permission: 'clients.view',
                matchPrefix: '/admin/clients',
            },
            {
                label: 'Partners',
                href: '/admin/partners',
                permission: 'partners.view',
            },
            {
                label: 'Testimonials',
                href: '/admin/testimonials',
                permission: 'testimonials.view',
                matchPrefix: '/admin/testimonials',
            },
            { label: 'Notifications', href: '/admin/notifications' },
        ],
    },
    {
        label: 'SEO Management',
        items: [
            {
                label: 'SEO Overview',
                href: '/admin/seo',
                permission: 'seo.view',
            },
            {
                label: 'SEO Inventory',
                href: '/admin/seo/inventory',
                permission: 'seo.view',
                matchPrefix: '/admin/seo/metadata',
            },
            {
                label: 'Global SEO & Social',
                href: '/admin/seo/defaults',
                permission: 'seo.view',
            },
            {
                label: 'Structured Data',
                href: '/admin/seo/structured-data',
                permission: 'seo.view',
            },
            {
                label: 'Sitemap & Robots',
                href: '/admin/seo/sitemap-robots',
                permission: 'seo.view',
            },
            {
                label: 'URL Redirects',
                href: '/admin/seo/redirects',
                permission: 'redirects.view',
            },
            {
                label: 'SEO Issues',
                href: '/admin/seo/issues',
                permission: 'seo.view',
            },
        ],
    },
    {
        label: 'Website Settings',
        items: [
            {
                label: 'Company & Branding',
                href: '/admin/settings/company',
                permission: 'settings.view',
            },
            {
                label: 'Navigation Menus',
                href: '/admin/settings/navigation',
                permission: 'navigation.view',
            },
            {
                label: 'Email & Notifications',
                href: '/admin/settings/email',
                permission: 'settings.view',
            },
            {
                label: 'Enquiry Settings',
                href: '/admin/settings/enquiries',
                permission: 'settings.view',
            },
            {
                label: 'Analytics',
                href: '/admin/settings/analytics',
                permission: 'settings.view',
            },
            {
                label: 'Privacy & Legal',
                href: '/admin/settings/privacy',
                permission: 'settings.view',
            },
        ],
    },
    {
        label: 'Administration',
        items: [
            {
                label: 'Administrators',
                href: '/admin/administrators',
                permission: 'administrators.view',
            },
            {
                label: 'Roles & Permissions',
                href: '/admin/roles',
                permission: 'roles.view',
                matchPrefix: '/admin/roles',
            },
            {
                label: 'Activity & Audit Logs',
                href: '/admin/audit-logs',
                permission: 'audit-logs.view',
            },
        ],
    },
    {
        label: 'My Account',
        items: [
            { label: 'My Profile', href: '/admin/profile' },
            { label: 'Security Settings', href: '/admin/security' },
        ],
    },
];
