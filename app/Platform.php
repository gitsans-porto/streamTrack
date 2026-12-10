<?php

namespace App;

enum Platform: string
{
    case Saweria = 'saweria';
    case SociaBuzz = 'sociabuzz';

    public function label(): string
    {
        return match ($this) {
            self::Saweria => 'Saweria',
            self::SociaBuzz => 'SociaBuzz',
        };
    }

    /**
     * @return list<string>
     */
    public static function values(): array
    {
        return array_map(static fn (self $platform): string => $platform->value, self::cases());
    }
}
