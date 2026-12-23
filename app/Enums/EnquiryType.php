<?php

namespace App\Enums;

enum EnquiryType: string
{
    case General = 'general';
    case Service = 'service';
    case FilmPromotion = 'film_promotion';
    case BusinessPartnership = 'business_partnership';
    case Other = 'other';
}
