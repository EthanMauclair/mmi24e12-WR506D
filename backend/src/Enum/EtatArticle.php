<?php

namespace App\Enum;

enum EtatArticle: string
{
    case NEUF = 'NEUF';
    case TRES_BON_ETAT = 'TRES_BON_ETAT';
    case BON_ETAT = 'BON_ETAT';
    case USE = 'USE';

    /**
     * Libellé français, qui sert de clé de traduction (translations/referentiels.*.yaml).
     */
    public function label(): string
    {
        return match ($this) {
            self::NEUF          => 'Neuf',
            self::TRES_BON_ETAT => 'Très bon état',
            self::BON_ETAT      => 'Bon état',
            self::USE           => 'Usé',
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
