<?php

namespace App\Controller\Admin;

use App\Api\Pagination;
use App\Controller\ApiController;
use App\Entity\JournalAdmin;
use App\Enum\DomaineJournal;
use App\Repository\JournalAdminRepository;
use App\Repository\SignalementRepository;
use Doctrine\DBAL\Connection;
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
     * Comptes, articles, ventes et looks, avec leur progression sur 7 jours, et les signalements ouverts.
     */
    #[Route('/tableau-de-bord', name: 'api_admin_tableau_de_bord', methods: ['GET'])]
    public function tableauDeBord(Connection $connexion, SignalementRepository $signalements): JsonResponse
    {
        $semaine = (new \DateTimeImmutable('-7 days'))->format('Y-m-d H:i:s');
        $indicateur = static function (string $sql) use ($connexion, $semaine): array {
            $ligne = $connexion->fetchAssociative($sql, ['semaine' => $semaine]);

            return ['total' => (int) ($ligne['total'] ?? 0), 'semaine' => (int) ($ligne['semaine'] ?? 0)];
        };

        return $this->json([
            'comptes' => $indicateur('SELECT COUNT(*) AS total, SUM(created_at >= :semaine) AS semaine FROM utilisateur'),
            'articles' => $indicateur("SELECT COUNT(*) AS total, SUM(created_at >= :semaine) AS semaine FROM article WHERE statut <> 'VENDU'"),
            'ventes' => $indicateur("SELECT COUNT(*) AS total, SUM(vendue_at >= :semaine) AS semaine FROM annonce WHERE statut = 'VENDUE'"),
            'looks' => $indicateur('SELECT COUNT(*) AS total, SUM(created_at >= :semaine) AS semaine FROM look'),
            'signalementsOuverts' => $signalements->compterOuverts(),
        ]);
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
