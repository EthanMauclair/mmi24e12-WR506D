<?php

namespace App\Controller\Admin;

use App\Api\Pagination;
use App\Controller\ApiController;
use App\Entity\JournalAdmin;
use App\Enum\DomaineJournal;
use App\Repository\JournalAdminRepository;
use App\Service\Statistiques\Periode;
use App\Service\Statistiques\TableauDeBordAdmin;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\Routing\Attribute\Route;

/**
 * Section 8 du contrat : tableau de bord global et journal des actions de l'administrateur.
 */
#[Route('/api/admin')]
final class AccueilController extends ApiController
{
    /**
     * Inscriptions, membres, contenus, marché et modération, sur 7, 30 ou 90 jours.
     */
    #[Route('/tableau-de-bord', name: 'api_admin_tableau_de_bord', methods: ['GET'])]
    public function tableauDeBord(Request $request, TableauDeBordAdmin $tableau): JsonResponse
    {
        return $this->json($tableau->pour(Periode::depuis($request->query->get('jours'))));
    }

    #[Route('/journal', name: 'api_admin_journal', methods: ['GET'])]
    public function journal(Request $request, JournalAdminRepository $journal): JsonResponse
    {
        $domaine = DomaineJournal::tryFrom(strtoupper((string) $request->query->get('domaine', '')));

        return $this->json(Pagination::paginer(
            $journal->requete($domaine),
            self::page($request),
            static fn (array $lignes) => array_map(static fn (JournalAdmin $j) => [
                'id' => $j->getId(),
                'administrateur' => $j->getAdministrateurPseudo(),
                'domaine' => $j->getDomaine()->value,
                'action' => $j->getAction()->value,
                'cible' => $j->getCible(),
                'createdAt' => $j->getCreatedAt()->format(\DATE_ATOM),
            ], $lignes),
        ));
    }
}
