<?php

namespace App\Enum;

enum DomaineJournal: string
{
    case COMPTES = 'COMPTES';
    case LISTES = 'LISTES';
    case SIGNALEMENTS = 'SIGNALEMENTS';

    /**
     * Libellé français, qui sert de clé de traduction (translations/referentiels.*.yaml).
     */
    public function label(): string
    {
        return match ($this) {
            self::COMPTES      => 'Comptes',
            self::LISTES       => 'Listes',
            self::SIGNALEMENTS => 'Signalements',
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
