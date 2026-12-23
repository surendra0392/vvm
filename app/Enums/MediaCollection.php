<?php

namespace App\Enums;

enum MediaCollection: string
{
    case Hero = 'hero';
    case MobileHero = 'mobile_hero';
    case Card = 'card';
    case Featured = 'featured';
    case Logo = 'logo';
    case Video = 'video';
    case Poster = 'poster';
    case Thumbnail = 'thumbnail';
    case Avatar = 'avatar';
    case Gallery = 'gallery';
    case Document = 'document';
    case Artwork = 'artwork';
    case Press = 'press';
}
