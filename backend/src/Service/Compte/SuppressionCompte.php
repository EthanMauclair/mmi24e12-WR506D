<?php

namespace App\Service\Compte;

use App\Entity\PhotoArticle;
use App\Entity\Utilisateur;
use App\Service\Logement\Departs;
use App\Service\Photo\TraitementPhoto;
use Doctrine\ORM\EntityManagerInterface;

/**
 * Suppression d'un compte (par lui-même ou par l'administrateur).
 * Partent avec lui : profil, abonnés et abonnements, articles et photos, looks, annonces, prêts,
 * notifications, et les logements dont il est le dernier adulte (ON DELETE CASCADE en base).
 */
final class SuppressionCompte
{
    public function __construct(
        private readonly EntityManagerInterface $em,
        private readonly Departs $departs,
        private readonly TraitementPhoto $photos,
    ) {
    }

    public function supprimer(Utilisateur $utilisateur): void
    {
        // Fichiers des photos de ses articles et de son avatar
        $chemins = $this->em->createQueryBuilder()
            ->select('p.chemin')->from(PhotoArticle::class, 'p')->join('p.article', 'a')
            ->andWhere('a.proprietaire = :u')->setParameter('u', $utilisateur)
            ->getQuery()->getSingleColumnResult();

        $this->departs->avantSuppressionCompte($utilisateur);
        $this->em->remove($utilisateur);
        $this->em->flush();

        foreach ([...$chemins, $utilisateur->getAvatar()] as $chemin) {
            $this->photos->supprimer($chemin);
        }
    }
}
