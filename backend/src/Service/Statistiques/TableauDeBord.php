<?php

namespace App\Service\Statistiques;

use App\Entity\Utilisateur;
use App\Service\Traduction\Referentiels;
use Doctrine\DBAL\Connection;

/**
 * Tableau de bord personnel (maquette 29) : calculé à partir des seules données du membre.
 */
final class TableauDeBord
{
    /** Catégories affichées une à une ; les suivantes sont regroupées dans « Autres » */
    private const CATEGORIES_AFFICHEES = 4;

    public function __construct(
        private readonly Connection $connexion,
        private readonly Referentiels $referentiels,
    ) {
    }

    /**
     * @return array<string, mixed>
     */
    public function pour(Utilisateur $membre): array
    {
        $id = $membre->getId();
        $debutMois = (new \DateTimeImmutable('first day of this month midnight'))->format('Y-m-d H:i:s');

        $abonnes = $this->connexion->fetchAssociative(
            "SELECT COUNT(*) AS total, SUM(accepte_at >= :debut) AS mois FROM abonnement WHERE suivi_id = :id AND statut = 'ACCEPTE'",
            ['id' => $id, 'debut' => $debutMois],
        );
        $looks = $this->connexion->fetchAssociative(
            "SELECT COUNT(*) AS total, SUM(statut = 'PUBLIE') AS publies FROM look WHERE createur_id = :id",
            ['id' => $id],
        );
        $collection = (int) $this->connexion->fetchOne(
            "SELECT COUNT(*) FROM article WHERE proprietaire_id = :id AND statut = 'RANGE' AND est_prive = 0",
            ['id' => $id],
        );
        $ventes = (int) $this->connexion->fetchOne(
            "SELECT COUNT(*) FROM annonce an JOIN article a ON a.id = an.article_id WHERE a.proprietaire_id = :id AND an.statut = 'VENDUE'",
            ['id' => $id],
        );
        $parCategorie = $this->connexion->fetchAllAssociative(
            "SELECT c.nom, COUNT(*) AS n FROM article a JOIN categorie c ON c.id = a.categorie_id
             WHERE a.proprietaire_id = :id AND a.statut <> 'VENDU' GROUP BY c.id, c.nom ORDER BY n DESC, c.nom ASC",
            ['id' => $id],
        );

        $categories = array_map(fn (array $l) => ['nom' => $this->referentiels->nom($l['nom']), 'nombre' => (int) $l['n']], \array_slice($parCategorie, 0, self::CATEGORIES_AFFICHEES));
        $autres = array_sum(array_map(static fn (array $l) => (int) $l['n'], \array_slice($parCategorie, self::CATEGORIES_AFFICHEES)));
        if ($autres > 0) {
            $categories[] = ['nom' => $this->referentiels->libelle('Autres'), 'nombre' => $autres];
        }

        return [
            'abonnes' => ['total' => (int) ($abonnes['total'] ?? 0), 'ceMois' => (int) ($abonnes['mois'] ?? 0)],
            'articles' => $collection,
            'ventes' => $ventes,
            'looks' => ['publies' => (int) ($looks['publies'] ?? 0), 'total' => (int) ($looks['total'] ?? 0)],
            'parCategorie' => $categories,
        ];
    }
}
