<?php

namespace App\Enums;

enum PageType: string
{
    case Home = 'home';
    case About = 'about';
    case Services = 'services';
    case Industries = 'industries';
    case Portfolio = 'portfolio';
    case FilmPromotions = 'film-promotions';
    case Contact = 'contact';
    case Legal = 'legal';
    case Custom = 'custom';
}
