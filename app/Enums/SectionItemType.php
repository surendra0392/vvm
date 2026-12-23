<?php

namespace App\Enums;

enum SectionItemType: string
{
    case Text = 'text';
    case Slide = 'slide';
    case Feature = 'feature';
    case Statistic = 'statistic';
    case Step = 'step';
    case Value = 'value';
    case Mission = 'mission';
    case Vision = 'vision';
    case Cta = 'cta';
    case Link = 'link';
    case Media = 'media';
}
