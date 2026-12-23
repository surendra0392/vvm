<?php

namespace App\Enums;

enum AssetStatus: string
{
    case PendingImport = 'pending_import';
    case Active = 'active';
    case Archived = 'archived';
}
