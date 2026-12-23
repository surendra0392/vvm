<?php

namespace App\Enums;

enum Confidentiality: string
{
    case Public = 'public';
    case Private = 'private';
    case Confidential = 'confidential';
}
