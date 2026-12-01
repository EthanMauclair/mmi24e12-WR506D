<?php

namespace App\Enum;

enum StatutArticle: string
{
    case RANGE = 'RANGE';
    case PRETE = 'PRETE';
    case EN_VENTE = 'EN_VENTE';
    case VENDU = 'VENDU';

    /**
     * Libellé français, qui sert de clé de traduction (translations/referentiels.*.yaml).
     */
    public function label(): string
    {
        return match ($this) {
            self::RANGE    => 'Rangé',
            self::PRETE    => 'Prêté',
            self::EN_VENTE => 'En vente',
            self::VENDU    => 'Vendu',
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
