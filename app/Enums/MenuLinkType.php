<?php

namespace App\Enums;

enum MenuLinkType: string
{
    case InternalPage = 'internal_page';
    case Service = 'service';
    case Industry = 'industry';
    case PortfolioProject = 'portfolio_project';
    case InternalUrl = 'internal_url';
    case ExternalUrl = 'external_url';
}
