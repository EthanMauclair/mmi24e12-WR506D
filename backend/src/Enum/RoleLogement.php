<?php

namespace App\Enum;

enum RoleLogement: string
{
    case ADULTE = 'ADULTE';
    case MINEUR = 'MINEUR';

    /**
     * Libellé français, qui sert de clé de traduction (translations/referentiels.*.yaml).
     */
    public function label(): string
    {
        return match ($this) {
            self::ADULTE => 'Adulte',
            self::MINEUR => 'Mineur',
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
