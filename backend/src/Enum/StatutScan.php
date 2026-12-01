<?php

namespace App\Enum;

enum StatutScan: string
{
    case EN_COURS = 'EN_COURS';
    case TERMINE = 'TERMINE';
    case ECHEC = 'ECHEC';

    /**
     * Libellé français, qui sert de clé de traduction (translations/referentiels.*.yaml).
     */
    public function label(): string
    {
        return match ($this) {
            self::EN_COURS => 'En cours',
            self::TERMINE  => 'Terminé',
            self::ECHEC    => 'Échec',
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
