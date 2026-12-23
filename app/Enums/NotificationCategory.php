<?php

namespace App\Enums;

enum NotificationCategory: string
{
    case Enquiry = 'enquiry';
    case LeadAssignment = 'lead_assignment';
    case FollowUp = 'follow_up';
    case Review = 'review';
    case Publication = 'publication';
    case Media = 'media';
}
