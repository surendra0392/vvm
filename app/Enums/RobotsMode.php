<?php

namespace App\Enums;

enum RobotsMode: string
{
    case Inherit = 'inherit';
    case Index = 'index';
    case Noindex = 'noindex';
}
