<?php

namespace App\Repository;

use App\Entity\Article;
use App\Entity\Commentaire;
use App\Entity\Look;
use App\Entity\Utilisateur;
use Doctrine\Bundle\DoctrineBundle\Repository\ServiceEntityRepository;
use Doctrine\ORM\QueryBuilder;
use Doctrine\Persistence\ManagerRegistry;

/**
 * @extends ServiceEntityRepository<Commentaire>
 */
class CommentaireRepository extends ServiceEntityRepository
{
    public function __construct(ManagerRegistry $registry)
    {
        parent::__construct($registry, Commentaire::class);
    }

    /**
     * Commentaires d'un look ou d'un article, du plus ancien au plus récent.
     */
    public function requeteDe(Article|Look $cible): QueryBuilder
    {
        return $this->createQueryBuilder('c')
            ->join('c.auteur', 'a')->addSelect('a')
            ->andWhere($cible instanceof Article ? 'c.article = :cible' : 'c.look = :cible')
            ->setParameter('cible', $cible)
            ->orderBy('c.createdAt', 'ASC')
            ->addOrderBy('c.id', 'ASC');
    }

    /**
     * Commentaires écrits par un membre (inspection d'un compte par l'administrateur).
     *
     * @return list<Commentaire>
     */
    public function ecritsPar(Utilisateur $auteur, int $limite = 50): array
    {
        return $this->createQueryBuilder('c')
            ->leftJoin('c.article', 'ar')->addSelect('ar')
            ->leftJoin('c.look', 'l')->addSelect('l')
            ->andWhere('c.auteur = :auteur')
            ->setParameter('auteur', $auteur)
            ->orderBy('c.createdAt', 'DESC')
            ->setMaxResults($limite)
            ->getQuery()
            ->getResult();
    }
}
