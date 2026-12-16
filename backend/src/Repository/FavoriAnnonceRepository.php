<?php

namespace App\Repository;

use App\Entity\Annonce;
use App\Entity\FavoriAnnonce;
use App\Entity\Utilisateur;
use Doctrine\Bundle\DoctrineBundle\Repository\ServiceEntityRepository;
use Doctrine\Persistence\ManagerRegistry;

/**
 * @extends ServiceEntityRepository<FavoriAnnonce>
 */
class FavoriAnnonceRepository extends ServiceEntityRepository
{
    public function __construct(ManagerRegistry $registry)
    {
        parent::__construct($registry, FavoriAnnonce::class);
    }

    /**
     * Nombre de favoris, et si le visiteur en fait partie, pour chaque annonce.
     *
     * @param list<Annonce> $annonces
     *
     * @return array<int, array{nombre: int, favori: bool}>
     */
    public function compteurs(array $annonces, ?Utilisateur $visiteur): array
    {
        $ids = array_map(static fn (Annonce $a) => $a->getId(), $annonces);
        if ([] === $ids) {
            return [];
        }
        $resultat = array_fill_keys($ids, ['nombre' => 0, 'favori' => false]);
        $lignes = $this->createQueryBuilder('f')
            ->select('IDENTITY(f.annonce) AS id, COUNT(f.id) AS n, SUM(CASE WHEN f.utilisateur = :moi THEN 1 ELSE 0 END) AS moi')
            ->andWhere('f.annonce IN (:ids)')
            ->setParameter('ids', $ids)
            ->setParameter('moi', $visiteur?->getId() ?? 0)
            ->groupBy('f.annonce')
            ->getQuery()
            ->getArrayResult();
        foreach ($lignes as $ligne) {
            $resultat[(int) $ligne['id']] = ['nombre' => (int) $ligne['n'], 'favori' => (int) $ligne['moi'] > 0];
        }

        return $resultat;
    }
}
