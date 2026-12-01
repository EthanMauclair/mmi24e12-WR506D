<?php

namespace App\Enum;

enum ActionJournal: string
{
    case AJOUTE = 'AJOUTE';
    case MODIFIE = 'MODIFIE';
    case SUPPRIME = 'SUPPRIME';
    case REFUSE = 'REFUSE';
    case BLOQUE = 'BLOQUE';
    case DEBLOQUE = 'DEBLOQUE';
    case BANNI = 'BANNI';
    case CONSULTE = 'CONSULTE';
    case CLASSE = 'CLASSE';

    /**
     * Libellé français, qui sert de clé de traduction (translations/referentiels.*.yaml).
     */
    public function label(): string
    {
        return match ($this) {
            self::AJOUTE   => 'Ajouté',
            self::MODIFIE  => 'Modifié',
            self::SUPPRIME => 'Supprimé',
            self::REFUSE   => 'Refusé',
            self::BLOQUE   => 'Bloqué',
            self::DEBLOQUE => 'Débloqué',
            self::BANNI    => 'Banni',
            self::CONSULTE => 'Consulté',
            self::CLASSE   => 'Classé',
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
