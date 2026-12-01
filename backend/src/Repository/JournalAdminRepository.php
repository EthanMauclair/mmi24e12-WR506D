<?php

namespace App\Repository;

use App\Entity\JournalAdmin;
use App\Entity\Utilisateur;
use App\Enum\ActionJournal;
use App\Enum\DomaineJournal;
use App\Service\Journal;
use Doctrine\Bundle\DoctrineBundle\Repository\ServiceEntityRepository;
use Doctrine\ORM\QueryBuilder;
use Doctrine\Persistence\ManagerRegistry;

/**
 * @extends ServiceEntityRepository<JournalAdmin>
 */
class JournalAdminRepository extends ServiceEntityRepository
{
    public function __construct(ManagerRegistry $registry)
    {
        parent::__construct($registry, JournalAdmin::class);
    }

    public function requete(?DomaineJournal $domaine): QueryBuilder
    {
        $requete = $this->createQueryBuilder('j')->orderBy('j.createdAt', 'DESC')->addOrderBy('j.id', 'DESC');
        if (null !== $domaine) {
            $requete->andWhere('j.domaine = :domaine')->setParameter('domaine', $domaine);
        }

        return $requete;
    }

    /**
     * Sanctions reçues par un compte (blocages, déblocages, bannissement).
     *
     * @return list<JournalAdmin>
     */
    public function sanctionsDe(Utilisateur $membre): array
    {
        return $this->findBy(
            ['cible' => Journal::compte($membre), 'action' => [ActionJournal::BLOQUE, ActionJournal::DEBLOQUE, ActionJournal::BANNI]],
            ['createdAt' => 'DESC'],
        );
    }
}
