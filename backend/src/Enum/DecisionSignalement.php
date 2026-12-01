<?php

namespace App\Enum;

enum DecisionSignalement: string
{
    case CLASSE_SANS_SUITE = 'CLASSE_SANS_SUITE';
    case CONTENU_SUPPRIME = 'CONTENU_SUPPRIME';
    case CONTENU_SUPPRIME_AUTEUR_BLOQUE = 'CONTENU_SUPPRIME_AUTEUR_BLOQUE';
    case CONTENU_SUPPRIME_AUTEUR_BANNI = 'CONTENU_SUPPRIME_AUTEUR_BANNI';
    case COMPTE_BLOQUE = 'COMPTE_BLOQUE';
    case COMPTE_BANNI = 'COMPTE_BANNI';
    case COMPTE_SUPPRIME = 'COMPTE_SUPPRIME';

    /**
     * Libellé français, qui sert de clé de traduction (translations/referentiels.*.yaml).
     */
    public function label(): string
    {
        return match ($this) {
            self::CLASSE_SANS_SUITE              => 'Classé sans suite',
            self::CONTENU_SUPPRIME               => 'Contenu supprimé',
            self::CONTENU_SUPPRIME_AUTEUR_BLOQUE => 'Contenu supprimé, auteur bloqué',
            self::CONTENU_SUPPRIME_AUTEUR_BANNI  => 'Contenu supprimé, auteur banni',
            self::COMPTE_BLOQUE                  => 'Compte bloqué',
            self::COMPTE_BANNI                   => 'Compte banni',
            self::COMPTE_SUPPRIME                => 'Compte supprimé',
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
