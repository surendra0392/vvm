<?php

namespace App\Enums;

enum SettingType: string
{
    case String = 'string';
    case Integer = 'integer';
    case Boolean = 'boolean';
    case Object = 'object';
    case Array = 'array';
    case MediaAsset = 'media_asset';
}
