<?php

namespace App\Enums;

enum CommunicationDirection: string
{
    case Inbound = 'inbound';
    case Outbound = 'outbound';
}
