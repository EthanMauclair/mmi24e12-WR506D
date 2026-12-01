<?php

namespace App\Repository;

use App\Entity\Notification;
use App\Entity\Utilisateur;
use Doctrine\Bundle\DoctrineBundle\Repository\ServiceEntityRepository;
use Doctrine\ORM\QueryBuilder;
use Doctrine\Persistence\ManagerRegistry;

/**
 * @extends ServiceEntityRepository<Notification>
 */
class NotificationRepository extends ServiceEntityRepository
{
    public function __construct(ManagerRegistry $registry)
    {
        parent::__construct($registry, Notification::class);
    }

    public function requeteDe(Utilisateur $destinataire): QueryBuilder
    {
        return $this->createQueryBuilder('n')
            ->leftJoin('n.acteur', 'a')->addSelect('a')
            ->andWhere('n.destinataire = :moi')
            ->setParameter('moi', $destinataire)
            ->orderBy('n.createdAt', 'DESC')
            ->addOrderBy('n.id', 'DESC');
    }

    public function compterNonLues(Utilisateur $destinataire): int
    {
        return $this->count(['destinataire' => $destinataire, 'lueAt' => null]);
    }

    public function marquerLues(Utilisateur $destinataire): void
    {
        $this->createQueryBuilder('n')
            ->update()
            ->set('n.lueAt', ':maintenant')
            ->andWhere('n.destinataire = :moi')
            ->andWhere('n.lueAt IS NULL')
            ->setParameter('maintenant', new \DateTimeImmutable())
            ->setParameter('moi', $destinataire)
            ->getQuery()
            ->execute();
    }

    /**
     * Supprime les notifications d'action devenues sans objet (ex. demande d'abonnement traitée).
     *
     * @param array<string, mixed> $donnees
     */
    public function retirer(Utilisateur $destinataire, string $type, array $donnees): void
    {
        foreach ($this->findBy(['destinataire' => $destinataire, 'type' => $type]) as $notification) {
            if (array_intersect_assoc($donnees, $notification->getDonnees()) === $donnees) {
                $this->getEntityManager()->remove($notification);
            }
        }
    }
}
