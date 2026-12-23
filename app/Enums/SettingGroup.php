<?php

namespace App\Enums;

enum SettingGroup: string
{
    case Company = 'company';
    case Branding = 'branding';
    case SocialMedia = 'social_media';
    case Website = 'website';
    case Seo = 'seo';
    case Enquiries = 'enquiries';
    case Analytics = 'analytics';
    case Privacy = 'privacy';
    case System = 'system';
}
