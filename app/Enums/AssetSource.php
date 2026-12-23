<?php

namespace App\Enums;

enum AssetSource: string
{
    case Generated = 'generated';
    case ClientSupplied = 'client_supplied';
    case LicensedStock = 'licensed_stock';
    case OriginalProduction = 'original_production';
    case Other = 'other';
}
