<?php

namespace App\Service\Traduction;

use Symfony\Contracts\Translation\TranslatorInterface;

/**
 * Traduit les données de référence (catégories, types de pièces et de stockages, libellés d'enums, météo)
 * dans la langue de la requête.
 *
 * Elles sont enregistrées en français, la langue principale, qui sert de clé dans translations/referentiels.*.yaml.
 * Une valeur ajoutée par l'administrateur sans traduction reste affichée en français.
 * Les textes saisis par les membres (noms d'articles, notes, noms de pièces…) ne sont jamais traduits.
 */
final class Referentiels
{
    private const DOMAINE = 'referentiels';

    public function __construct(private readonly TranslatorInterface $traducteur)
    {
    }

    public function nom(?string $nom): ?string
    {
        return null === $nom ? null : $this->traducteur->trans($nom, [], self::DOMAINE);
    }

    /**
     * @param array<string, string|int> $parametres
     */
    public function libelle(string $libelle, array $parametres = []): string
    {
        return $this->traducteur->trans($libelle, $parametres, self::DOMAINE);
    }

    /**
     * Libellé traduit d'un cas d'enum (méthode label()).
     */
    public function enum(?\BackedEnum $cas): ?string
    {
        return null === $cas || !method_exists($cas, 'label') ? null : $this->nom($cas->label());
    }
}
