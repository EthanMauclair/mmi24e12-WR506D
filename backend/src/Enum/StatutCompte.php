<?php

namespace App\Enum;

enum StatutCompte: string
{
    case ACTIF = 'ACTIF';
    case BLOQUE = 'BLOQUE';
    case BANNI = 'BANNI';

    /**
     * Libellé français, qui sert de clé de traduction (translations/referentiels.*.yaml).
     */
    public function label(): string
    {
        return match ($this) {
            self::ACTIF  => 'Actif',
            self::BLOQUE => 'Bloqué',
            self::BANNI  => 'Banni',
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
