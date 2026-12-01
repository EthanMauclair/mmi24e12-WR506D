<?php

namespace App\Enum;

enum MotifSignalement: string
{
    case CONTENU_INAPPROPRIE = 'CONTENU_INAPPROPRIE';
    case HARCELEMENT = 'HARCELEMENT';
    case ARNAQUE = 'ARNAQUE';
    case SPAM = 'SPAM';
    case AUTRE = 'AUTRE';

    /**
     * Libellé français, qui sert de clé de traduction (translations/referentiels.*.yaml).
     */
    public function label(): string
    {
        return match ($this) {
            self::CONTENU_INAPPROPRIE => 'Contenu inapproprié',
            self::HARCELEMENT         => 'Harcèlement',
            self::ARNAQUE             => 'Arnaque',
            self::SPAM                => 'Spam',
            self::AUTRE               => 'Autre',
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
