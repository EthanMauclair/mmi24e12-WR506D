<?php

namespace App\Enum;

enum StatutSignalement: string
{
    case OUVERT = 'OUVERT';
    case TRAITE = 'TRAITE';

    /**
     * Libellé français, qui sert de clé de traduction (translations/referentiels.*.yaml).
     */
    public function label(): string
    {
        return match ($this) {
            self::OUVERT => 'Ouvert',
            self::TRAITE => 'Traité',
        };
    }

    /**
     * @return list<string>
     */
    public static function valeurs(): array
    {
        return array_map(static fn (self $cas) => $cas->value, self::cases());
    }
}
