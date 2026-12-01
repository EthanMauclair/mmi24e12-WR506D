<?php

namespace App\Repository;

use App\Entity\Article;
use App\Entity\Pret;
use App\Entity\Utilisateur;
use Doctrine\Bundle\DoctrineBundle\Repository\ServiceEntityRepository;
use Doctrine\ORM\QueryBuilder;
use Doctrine\Persistence\ManagerRegistry;

/**
 * @extends ServiceEntityRepository<Pret>
 */
class PretRepository extends ServiceEntityRepository
{
    public function __construct(ManagerRegistry $registry)
    {
        parent::__construct($registry, Pret::class);
    }

    /**
     * Indique si l'article du prêt a déjà un autre prêt en cours.
     */
    public function existeAutrePretEnCours(Pret $pret): bool
    {
        $qb = $this->createQueryBuilder('p')
            ->select('COUNT(p.id)')
            ->andWhere('p.article = :article')
            ->andWhere('p.dateRetourReelle IS NULL')
            ->setParameter('article', $pret->getArticle());

        if (null !== $pret->getId()) {
            $qb->andWhere('p.id != :id')->setParameter('id', $pret->getId());
        }

        return (int) $qb->getQuery()->getSingleScalarResult() > 0;
    }

    public function findEnCours(Article $article): ?Pret
    {
        return $this->findOneBy(['article' => $article, 'dateRetourReelle' => null]);
    }

    /**
     * Prêts en cours (du plus ancien au plus récent, comme la maquette 22a) ou rendus (les plus récents d'abord).
     */
    public function requeteDuPreteur(Utilisateur $preteur, bool $historique): QueryBuilder
    {
        $requete = $this->createQueryBuilder('p')
            ->join('p.article', 'a')->addSelect('a')
            ->leftJoin('p.emprunteur', 'e')->addSelect('e')
            ->andWhere('p.preteur = :preteur')
            ->setParameter('preteur', $preteur);

        return $historique
            ? $requete->andWhere('p.dateRetourReelle IS NOT NULL')->orderBy('p.dateRetourReelle', 'DESC')->addOrderBy('p.id', 'DESC')
            : $requete->andWhere('p.dateRetourReelle IS NULL')->orderBy('p.datePret', 'ASC')->addOrderBy('p.id', 'ASC');
    }

    public function compterEnRetard(Utilisateur $preteur): int
    {
        return (int) $this->createQueryBuilder('p')
            ->select('COUNT(p.id)')
            ->andWhere('p.preteur = :preteur')
            ->andWhere('p.dateRetourReelle IS NULL')
            ->andWhere('p.dateRetourPrevue < :aujourdhui')
            ->setParameter('preteur', $preteur)
            ->setParameter('aujourdhui', new \DateTimeImmutable('today'))
            ->getQuery()
            ->getSingleScalarResult();
    }
}
