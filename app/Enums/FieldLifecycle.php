<?php

namespace App\Enums;

enum FieldLifecycle: string
{
    case Active = 'active';
    case Retired = 'retired';
}
