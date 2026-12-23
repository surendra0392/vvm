<?php

namespace App\Enums;

enum ContactMethod: string
{
    case Email = 'email';
    case Phone = 'phone';
    case Whatsapp = 'whatsapp';
    case Other = 'other';
}
