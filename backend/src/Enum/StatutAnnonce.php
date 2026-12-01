<?php

namespace App\Enum;

enum StatutAnnonce: string
{
    case EN_VENTE = 'EN_VENTE';
    case RESERVEE = 'RESERVEE';
    case VENDUE = 'VENDUE';
    case RETIREE = 'RETIREE';

    /**
     * Libellé français, qui sert de clé de traduction (translations/referentiels.*.yaml).
     */
    public function label(): string
    {
        return match ($this) {
            self::EN_VENTE => 'En vente',
            self::RESERVEE => 'Réservée',
            self::VENDUE   => 'Vendue',
            self::RETIREE  => 'Retirée',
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
