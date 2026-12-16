<?php

namespace App\Repository;

use App\Entity\Annonce;
use App\Entity\Evaluation;
use App\Entity\Utilisateur;
use Doctrine\Bundle\DoctrineBundle\Repository\ServiceEntityRepository;
use Doctrine\ORM\QueryBuilder;
use Doctrine\Persistence\ManagerRegistry;

/**
 * @extends ServiceEntityRepository<Evaluation>
 */
class EvaluationRepository extends ServiceEntityRepository
{
    public function __construct(ManagerRegistry $registry)
    {
        parent::__construct($registry, Evaluation::class);
    }

    /**
     * Évaluations reçues par un vendeur, les plus récentes d'abord.
     */
    public function requeteRecues(Utilisateur $vendeur): QueryBuilder
    {
        return $this->createQueryBuilder('e')
            ->join('e.auteur', 'a')->addSelect('a')
            ->andWhere('e.vendeur = :vendeur')
            ->setParameter('vendeur', $vendeur)
            ->orderBy('e.createdAt', 'DESC')
            ->addOrderBy('e.id', 'DESC');
    }

    /**
     * Note moyenne (une décimale, null sans évaluation) et nombre d'évaluations d'un vendeur.
     *
     * @return array{moyenne: ?float, nombre: int}
     */
    public function resume(Utilisateur $vendeur): array
    {
        $ligne = $this->createQueryBuilder('e')
            ->select('AVG(e.note) AS moyenne, COUNT(e.id) AS nombre')
            ->andWhere('e.vendeur = :vendeur')
            ->setParameter('vendeur', $vendeur)
            ->getQuery()
            ->getSingleResult();

        return ['moyenne' => null === $ligne['moyenne'] ? null : round((float) $ligne['moyenne'], 1), 'nombre' => (int) $ligne['nombre']];
    }

    /**
     * @param list<Annonce> $annonces
     *
     * @return array<int, Evaluation> par identifiant d'annonce
     */
    public function parAnnonce(array $annonces): array
    {
        $resultat = [];
        foreach ([] === $annonces ? [] : $this->findBy(['annonce' => $annonces]) as $evaluation) {
            $resultat[$evaluation->getAnnonce()->getId()] = $evaluation;
        }

        return $resultat;
    }
}
