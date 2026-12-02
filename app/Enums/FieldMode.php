<?php

namespace App\Enums;

enum FieldMode: string
{
    case Off = 'off';
    case Optional = 'optional';
    case Required = 'required';
}
