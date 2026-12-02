<?php

namespace App\Enums;

enum FieldType: string
{
    case ShortText = 'short_text';
    case LongText = 'long_text';
    case Url = 'url';
    case Email = 'email';
    case Image = 'image';
    case SocialProfile = 'social_profile';
}
