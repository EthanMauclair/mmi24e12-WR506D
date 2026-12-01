<?php

namespace App\Repository;

use App\Entity\Article;
use App\Entity\LikeLook;
use App\Entity\Commentaire;
use App\Entity\Look;
use App\Entity\Utilisateur;
use App\Enum\StatutAbonnement;
use App\Enum\StatutLook;
use App\Enum\StatutCompte;
use App\Entity\Abonnement;
use Doctrine\Bundle\DoctrineBundle\Repository\ServiceEntityRepository;
use Doctrine\ORM\QueryBuilder;
use Doctrine\Persistence\ManagerRegistry;

/**
 * @extends ServiceEntityRepository<Look>
 */
class LookRepository extends ServiceEntityRepository
{
    public function __construct(ManagerRegistry $registry)
    {
        parent::__construct($registry, Look::class);
    }

    /**
     * @return list<Look>
     */
    public function contenant(Article $article): array
    {
        if (null === $article->getId()) {
            return [];
        }

        return $this->createQueryBuilder('l')
            ->join('l.articles', 'a')
            ->andWhere('a = :article')
            ->setParameter('article', $article)
            ->getQuery()
            ->getResult();
    }

    /**
     * Looks d'un membre, du plus récent au plus ancien.
     */
    public function requeteDuMembre(Utilisateur $createur, StatutLook $statut): QueryBuilder
    {
        return $this->createQueryBuilder('l')
            ->andWhere('l.createur = :createur')
            ->andWhere('l.statut = :statut')
            ->setParameter('createur', $createur)
            ->setParameter('statut', $statut)
            ->orderBy(StatutLook::PUBLIE === $statut ? 'l.publieAt' : 'l.createdAt', 'DESC')
            ->addOrderBy('l.id', 'DESC');
    }

    /**
     * Looks publiés des comptes que le membre suit, du plus récent au plus ancien.
     */
    public function requeteFil(Utilisateur $membre): QueryBuilder
    {
        return $this->createQueryBuilder('l')
            ->join('l.createur', 'c')
            ->join(Abonnement::class, 'ab', 'WITH', 'ab.suivi = c AND ab.abonne = :membre AND ab.statut = :accepte')
            ->andWhere('l.statut = :publie')
            ->andWhere('c.statut = :actif')
            ->setParameter('membre', $membre)
            ->setParameter('accepte', StatutAbonnement::ACCEPTE)
            ->setParameter('publie', StatutLook::PUBLIE)
            ->setParameter('actif', StatutCompte::ACTIF)
            ->orderBy('l.publieAt', 'DESC')
            ->addOrderBy('l.id', 'DESC');
    }

    /**
     * Nombre de j'aime et de commentaires, et si le visiteur aime, pour chaque look.
     *
     * @param list<Look> $looks
     *
     * @return array<int, array{likes: int, aime: bool, commentaires: int}>
     */
    public function compteurs(array $looks, ?Utilisateur $visiteur): array
    {
        $ids = array_map(static fn (Look $l) => $l->getId(), $looks);
        if ([] === $ids) {
            return [];
        }
        $resultat = array_fill_keys($ids, ['likes' => 0, 'aime' => false, 'commentaires' => 0]);
        $em = $this->getEntityManager();

        foreach ($em->createQueryBuilder()->select('IDENTITY(lk.look) AS id, COUNT(lk.id) AS n')->from(LikeLook::class, 'lk')
            ->andWhere('lk.look IN (:ids)')->setParameter('ids', $ids)->groupBy('lk.look')->getQuery()->getArrayResult() as $ligne) {
            $resultat[(int) $ligne['id']]['likes'] = (int) $ligne['n'];
        }
        foreach ($em->createQueryBuilder()->select('IDENTITY(c.look) AS id, COUNT(c.id) AS n')->from(Commentaire::class, 'c')
            ->andWhere('c.look IN (:ids)')->setParameter('ids', $ids)->groupBy('c.look')->getQuery()->getArrayResult() as $ligne) {
            $resultat[(int) $ligne['id']]['commentaires'] = (int) $ligne['n'];
        }
        if (null !== $visiteur) {
            foreach ($em->createQueryBuilder()->select('IDENTITY(lk.look) AS id')->from(LikeLook::class, 'lk')
                ->andWhere('lk.look IN (:ids)')->andWhere('lk.utilisateur = :moi')
                ->setParameter('ids', $ids)->setParameter('moi', $visiteur)->getQuery()->getArrayResult() as $ligne) {
                $resultat[(int) $ligne['id']]['aime'] = true;
            }
        }

        return $resultat;
    }
}
