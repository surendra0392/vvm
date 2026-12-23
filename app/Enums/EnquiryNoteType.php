<?php

namespace App\Enums;

enum EnquiryNoteType: string
{
    case Internal = 'internal';
    case Sales = 'sales';
    case FollowUp = 'follow_up';
}
