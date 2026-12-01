<?php

namespace App\Enum;

enum TypeCible: string
{
    case PROFIL = 'PROFIL';
    case LOOK = 'LOOK';
    case ANNONCE = 'ANNONCE';
    case COMMENTAIRE = 'COMMENTAIRE';

    /**
     * Libellé français, qui sert de clé de traduction (translations/referentiels.*.yaml).
     */
    public function label(): string
    {
        return match ($this) {
            self::PROFIL      => 'Profil',
            self::LOOK        => 'Look',
            self::ANNONCE     => 'Annonce',
            self::COMMENTAIRE => 'Commentaire',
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
