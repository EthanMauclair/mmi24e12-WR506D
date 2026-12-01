<?php

namespace App\Enum;

enum FamilleCategorie: string
{
    case VETEMENT = 'VETEMENT';
    case ACCESSOIRE = 'ACCESSOIRE';
    case LIVRE = 'LIVRE';
    case VINYLE = 'VINYLE';
    case AUTRE = 'AUTRE';

    /**
     * Libellé français, qui sert de clé de traduction (translations/referentiels.*.yaml).
     */
    public function label(): string
    {
        return match ($this) {
            self::VETEMENT   => 'Vêtement',
            self::ACCESSOIRE => 'Accessoire',
            self::LIVRE      => 'Livre',
            self::VINYLE     => 'Vinyle',
            self::AUTRE      => 'Autre',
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
