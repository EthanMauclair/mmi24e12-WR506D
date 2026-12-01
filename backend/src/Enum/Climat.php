<?php

namespace App\Enum;

enum Climat: string
{
    case TOUS = 'TOUS';
    case CHAUD = 'CHAUD';
    case FROID = 'FROID';
    case PLUIE = 'PLUIE';

    /**
     * Libellé français, qui sert de clé de traduction (translations/referentiels.*.yaml).
     */
    public function label(): string
    {
        return match ($this) {
            self::TOUS  => 'Tous temps',
            self::CHAUD => 'Temps chaud',
            self::FROID => 'Temps froid',
            self::PLUIE => 'Pluie',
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
