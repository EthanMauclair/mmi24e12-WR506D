<?php

namespace App\Repository;

use App\Entity\Categorie;
use App\Enum\FamilleCategorie;
use Doctrine\Bundle\DoctrineBundle\Repository\ServiceEntityRepository;
use Doctrine\Persistence\ManagerRegistry;

/**
 * @extends ServiceEntityRepository<Categorie>
 */
class CategorieRepository extends ServiceEntityRepository
{
    public function __construct(ManagerRegistry $registry)
    {
        parent::__construct($registry, Categorie::class);
    }

    /**
     * Catégories proposées à l'IA pour un vêtement ou un accessoire.
     *
     * @return list<Categorie>
     */
    public function portables(): array
    {
        return $this->findBy(['famille' => [FamilleCategorie::VETEMENT, FamilleCategorie::ACCESSOIRE]], ['nom' => 'ASC']);
    }

    /**
     * Catégorie d'un livre ou d'un vinyle trouvé par code-barres : celle du nom donné, sinon la première de la famille.
     */
    public function pourFamille(FamilleCategorie $famille, ?string $nomPrefere = null): ?Categorie
    {
        if (null !== $nomPrefere) {
            $categorie = $this->findOneBy(['nom' => $nomPrefere, 'famille' => $famille]);
            if (null !== $categorie) {
                return $categorie;
            }
        }

        return $this->findOneBy(['famille' => $famille], ['id' => 'ASC']);
    }

    /**
     * Nombre d'articles par catégorie (back office).
     *
     * @return array<int, int>
     */
    public function compterArticles(): array
    {
        $resultat = [];
        foreach ($this->getEntityManager()->getConnection()->fetchAllAssociative('SELECT categorie_id, COUNT(*) AS n FROM article GROUP BY categorie_id') as $ligne) {
            $resultat[(int) $ligne['categorie_id']] = (int) $ligne['n'];
        }

        return $resultat;
    }
}
