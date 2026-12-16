<?php

namespace App\Service\Statistiques;

use App\Entity\Utilisateur;
use App\Enum\TypeVue;
use Doctrine\DBAL\Connection;

/**
 * Enregistre les vues des profils, des looks et des annonces : une par membre, par contenu et par jour.
 * Ne comptent pas : ses propres visites, celles des visiteurs sans compte et celles de l'administrateur.
 */
final class CompteurVues
{
    public function __construct(private readonly Connection $connexion)
    {
    }

    public function enregistrer(?Utilisateur $visiteur, Utilisateur $proprietaire, TypeVue $type, int $cibleId): void
    {
        if (null === $visiteur || $visiteur === $proprietaire || $visiteur->estAdmin()) {
            return;
        }
        // Une deuxième visite le même jour ne change rien (contrainte uniq_vue)
        $this->connexion->executeStatement(
            'INSERT INTO vue (visiteur_id, proprietaire_id, type, cible_id, jour) VALUES (:visiteur, :proprietaire, :type, :cible, :jour)
             ON DUPLICATE KEY UPDATE jour = jour',
            [
                'visiteur' => $visiteur->getId(),
                'proprietaire' => $proprietaire->getId(),
                'type' => $type->value,
                'cible' => $cibleId,
                'jour' => (new \DateTimeImmutable())->format('Y-m-d'),
            ],
        );
    }

    public function deLAnnonce(int $annonceId): int
    {
        return (int) $this->connexion->fetchOne(
            "SELECT COUNT(*) FROM vue WHERE type = 'ANNONCE' AND cible_id = :id",
            ['id' => $annonceId],
        );
    }
}
