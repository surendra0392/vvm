<?php

namespace App\Enums;

enum CampaignStage: string
{
    case PreRelease = 'pre_release';
    case TheatricalRelease = 'theatrical_release';
    case PostRelease = 'post_release';
}
