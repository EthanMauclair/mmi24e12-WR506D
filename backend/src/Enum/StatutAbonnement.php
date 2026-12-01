<?php

namespace App\Enum;

enum StatutAbonnement: string
{
    case EN_ATTENTE = 'EN_ATTENTE';
    case ACCEPTE = 'ACCEPTE';

    /**
     * Libellé français, qui sert de clé de traduction (translations/referentiels.*.yaml).
     */
    public function label(): string
    {
        return match ($this) {
            self::EN_ATTENTE => 'En attente',
            self::ACCEPTE    => 'Accepté',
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
