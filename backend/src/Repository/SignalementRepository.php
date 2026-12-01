<?php

namespace App\Repository;

use App\Entity\Signalement;
use App\Entity\Utilisateur;
use App\Enum\StatutSignalement;
use App\Enum\TypeCible;
use Doctrine\Bundle\DoctrineBundle\Repository\ServiceEntityRepository;
use Doctrine\Persistence\ManagerRegistry;

/**
 * @extends ServiceEntityRepository<Signalement>
 */
class SignalementRepository extends ServiceEntityRepository
{
    public function __construct(ManagerRegistry $registry)
    {
        parent::__construct($registry, Signalement::class);
    }

    public function existeOuvert(Utilisateur $signaleur, TypeCible $type, int $cibleId): bool
    {
        return $this->count(['signaleur' => $signaleur, 'cibleType' => $type, 'cibleId' => $cibleId, 'statut' => StatutSignalement::OUVERT]) > 0;
    }

    /**
     * Signalements d'un statut, regroupés par cible (le plus récent d'abord).
     *
     * @return list<list<Signalement>> un groupe de signalements par cible
     */
    public function groupesParCible(StatutSignalement $statut, ?TypeCible $type): array
    {
        $criteres = ['statut' => $statut];
        if (null !== $type) {
            $criteres['cibleType'] = $type;
        }
        $groupes = [];
        foreach ($this->findBy($criteres, ['createdAt' => 'DESC', 'id' => 'DESC']) as $signalement) {
            $cle = $signalement->getCibleType()->value.'-'.$signalement->getCibleId().(StatutSignalement::TRAITE === $statut ? '-'.$signalement->getTraiteAt()?->format('U') : '');
            $groupes[$cle][] = $signalement;
        }

        return array_values($groupes);
    }

    /**
     * Signalements ouverts sur la même cible.
     *
     * @return list<Signalement>
     */
    public function ouvertsSur(TypeCible $type, int $cibleId): array
    {
        return $this->findBy(['cibleType' => $type, 'cibleId' => $cibleId, 'statut' => StatutSignalement::OUVERT]);
    }

    /**
     * Signalements visant un membre (ses contenus ou son profil), pour l'inspection de son compte.
     *
     * @return list<Signalement>
     */
    public function visant(Utilisateur $membre): array
    {
        return $this->findBy(['membreSignale' => $membre], ['createdAt' => 'DESC'], 50);
    }

    public function compterOuverts(): int
    {
        return (int) $this->createQueryBuilder('s')
            ->select('COUNT(DISTINCT CONCAT(s.cibleType, \'-\', s.cibleId))')
            ->andWhere('s.statut = :ouvert')
            ->setParameter('ouvert', StatutSignalement::OUVERT)
            ->getQuery()
            ->getSingleScalarResult();
    }
}
