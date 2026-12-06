<?php

declare(strict_types=1);

namespace App\Enums;

enum AiTask: string
{
    case Format = 'format';
    case Tags = 'tags';
    case Company = 'company';
    case Contacts = 'contacts';
    case CoverLetter = 'cover_letter';

    public function requiresWebSearch(): bool
    {
        return match ($this) {
            self::Company, self::Contacts => true,
            self::Format, self::Tags, self::CoverLetter => false,
        };
    }
}
