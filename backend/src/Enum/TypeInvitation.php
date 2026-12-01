<?php

namespace App\Enum;

enum TypeInvitation: string
{
    case INVITATION = 'INVITATION';
    case DEMANDE = 'DEMANDE';

    /**
     * Libellé français, qui sert de clé de traduction (translations/referentiels.*.yaml).
     */
    public function label(): string
    {
        return match ($this) {
            self::INVITATION => 'Invitation',
            self::DEMANDE    => 'Demande',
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
