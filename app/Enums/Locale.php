<?php

namespace App\Enums;

enum Locale: string
{
    case En = 'en';
    case Kn = 'kn';
    case Hi = 'hi';

    public function label(): string
    {
        return match ($this) {
            self::En => 'English',
            self::Kn => 'ಕನ್ನಡ',
            self::Hi => 'हिंदी',
        };
    }

    public function shortLabel(): string
    {
        return match ($this) {
            self::En => 'EN',
            self::Kn => 'ಕನ್ನಡ',
            self::Hi => 'हिंदी',
        };
    }
}
