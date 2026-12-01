<?php

namespace App\Service\Logement;

use App\Entity\Logement;
use App\Entity\Utilisateur;
use App\Repository\ArticleRepository;
use App\Service\Look\CoherenceLooks;
use Doctrine\ORM\EntityManagerInterface;

/**
 * Départ d'un membre (il quitte le logement, ou son compte est supprimé) :
 * ses articles du logement partent ; si c'était le dernier adulte, le logement part avec
 * ses articles et ses membres mineurs (leurs comptes restent, sans ce logement).
 */
final class Departs
{
    public function __construct(
        private readonly EntityManagerInterface $em,
        private readonly ArticleRepository $articles,
        private readonly CoherenceLooks $coherenceLooks,
    ) {
    }

    /**
     * @return bool true si le logement a été supprimé
     */
    public function quitter(Utilisateur $membre, Logement $logement): bool
    {
        $appartenance = $logement->membreDe($membre);
        if (null === $appartenance) {
            return false;
        }

        $dernierAdulte = $logement->estAdulte($membre) && 1 === \count($logement->getAdultes());
        if ($dernierAdulte) {
            $this->supprimerLogement($logement);

            return true;
        }

        foreach ($this->articles->findBy(['logement' => $logement, 'proprietaire' => $membre]) as $article) {
            $this->coherenceLooks->articleSupprime($article);
            $this->em->remove($article);
        }
        $logement->retirerMembre($appartenance);
        $this->em->remove($appartenance);

        return false;
    }

    public function supprimerLogement(Logement $logement): void
    {
        foreach ($this->articles->findBy(['logement' => $logement]) as $article) {
            $this->coherenceLooks->articleSupprime($article);
        }
        foreach ($logement->getMembres()->toArray() as $appartenance) {
            $logement->retirerMembre($appartenance);
        }
        // Les articles, pièces, stockages, invitations et appartenances partent en cascade (ON DELETE CASCADE)
        $this->em->remove($logement);
    }

    /**
     * Avant la suppression d'un compte : supprime les logements dont il est le dernier adulte.
     */
    public function avantSuppressionCompte(Utilisateur $membre): void
    {
        foreach ($membre->getLogements() as $logement) {
            if ($logement->estAdulte($membre) && 1 === \count($logement->getAdultes())) {
                $this->supprimerLogement($logement);
            }
        }
    }
}
