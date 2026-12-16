<?php

namespace App\Enum;

/**
 * Contenu dont les vues sont comptées.
 */
enum TypeVue: string
{
    case PROFIL = 'PROFIL';
    case LOOK = 'LOOK';
    case ANNONCE = 'ANNONCE';

    /**
     * @return list<string>
     */
    public static function valeurs(): array
    {
        return array_map(static fn (self $cas) => $cas->value, self::cases());
    }
}
