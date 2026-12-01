<?php

namespace App\Repository;

use App\Entity\ReinitialisationMotDePasse;
use Doctrine\Bundle\DoctrineBundle\Repository\ServiceEntityRepository;
use Doctrine\Persistence\ManagerRegistry;

/**
 * @extends ServiceEntityRepository<ReinitialisationMotDePasse>
 */
class ReinitialisationMotDePasseRepository extends ServiceEntityRepository
{
    public function __construct(ManagerRegistry $registry)
    {
        parent::__construct($registry, ReinitialisationMotDePasse::class);
    }
}
