<?php

namespace App\MessageHandler;

use App\Enum\StatutScan;
use App\Message\AnalyserScan;
use App\Repository\CategorieRepository;
use App\Repository\TacheScanRepository;
use App\Service\Ia\ReconnaissanceVetement;
use App\Service\Photo\TraitementPhoto;
use Doctrine\ORM\EntityManagerInterface;
use Psr\Log\LoggerInterface;
use Symfony\Component\Messenger\Attribute\AsMessageHandler;

/**
 * Analyse d'une photo par l'IA, dans le worker. Quoi qu'il arrive, la tâche se termine (TERMINE ou ECHEC) :
 * l'écran qui la suit ne reste jamais bloqué sur « Analyse en cours ».
 */
#[AsMessageHandler]
final class AnalyserScanHandler
{
    public function __construct(
        private readonly TacheScanRepository $taches,
        private readonly CategorieRepository $categories,
        private readonly ReconnaissanceVetement $reconnaissance,
        private readonly TraitementPhoto $photos,
        private readonly EntityManagerInterface $em,
        private readonly LoggerInterface $logger,
    ) {
    }

    public function __invoke(AnalyserScan $message): void
    {
        $tache = $this->taches->find($message->tacheId);
        // Abandonnée entre-temps, ou déjà traitée
        if (null === $tache || StatutScan::EN_COURS !== $tache->getStatut()) {
            return;
        }

        try {
            $resultat = $this->photos->existe($tache->getCheminImage())
                ? $this->reconnaissance->reconnaitre($this->photos->enBase64($tache->getCheminImage()), $this->categories->portables(), $message->langue)
                : null;
        } catch (\Throwable $e) {
            $this->logger->error('Analyse du scan {id} impossible : {erreur}', ['id' => $tache->getId(), 'erreur' => $e->getMessage()]);
            $resultat = null;
        }

        // La tâche a pu être abandonnée (supprimée) pendant l'analyse
        try {
            $this->em->refresh($tache);
        } catch (\Throwable) {
            return;
        }
        if (StatutScan::EN_COURS !== $tache->getStatut()) {
            return;
        }
        if (null === $resultat) {
            $tache->echouer();
        } else {
            $tache->terminer([
                'categorieId' => $resultat['categorie']?->getId(),
                'titre' => $resultat['titre'],
                'marque' => $resultat['marque'],
                'couleur' => $resultat['couleur'],
                'matiere' => $resultat['matiere'],
            ]);
        }
        $this->em->flush();
    }
}
