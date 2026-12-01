<?php

namespace App\Controller\Admin;

use App\Api\Pagination;
use App\Api\Presentateur;
use App\Controller\ApiController;
use App\Entity\Signalement;
use App\Enum\ActionJournal;
use App\Enum\DecisionSignalement;
use App\Enum\DomaineJournal;
use App\Enum\StatutSignalement;
use App\Enum\TypeCible;
use App\Repository\SignalementRepository;
use App\Service\Admin\Moderation;
use App\Service\Admin\Sanctions;
use App\Service\Journal;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\Routing\Attribute\Route;

/**
 * Onglet Signalements du back office : les contenus signalés, regroupés par cible, attendent la décision
 * d'un administrateur. Un profil signalé renvoie vers l'inspection du compte.
 */
#[Route('/api/admin/signalements')]
final class SignalementsController extends ApiController
{
    /** Décisions possibles selon le type de cible */
    private const DECISIONS = [
        'CONTENU' => [
            DecisionSignalement::CLASSE_SANS_SUITE,
            DecisionSignalement::CONTENU_SUPPRIME,
            DecisionSignalement::CONTENU_SUPPRIME_AUTEUR_BLOQUE,
            DecisionSignalement::CONTENU_SUPPRIME_AUTEUR_BANNI,
        ],
        'PROFIL' => [
            DecisionSignalement::CLASSE_SANS_SUITE,
            DecisionSignalement::COMPTE_BLOQUE,
            DecisionSignalement::COMPTE_BANNI,
            DecisionSignalement::COMPTE_SUPPRIME,
        ],
    ];

    public function __construct(
        private readonly Presentateur $presentateur,
        private readonly EntityManagerInterface $em,
        private readonly SignalementRepository $signalements,
    ) {
    }

    #[Route('', name: 'api_admin_signalements', methods: ['GET'])]
    public function lister(Request $request): JsonResponse
    {
        $statut = 'traites' === $request->query->get('statut') ? StatutSignalement::TRAITE : StatutSignalement::OUVERT;
        $type = TypeCible::tryFrom(strtoupper((string) $request->query->get('type', '')));

        return $this->json(Pagination::liste(
            $this->signalements->groupesParCible($statut, $type),
            self::page($request),
            fn (array $groupes) => array_map($this->groupe(...), $groupes),
        ));
    }

    #[Route('/{id}', name: 'api_admin_signalement', requirements: ['id' => '\d+'], methods: ['GET'])]
    public function voir(int $id): JsonResponse
    {
        $signalement = $this->signalements->find($id) ?? throw $this->introuvable('Ce signalement est introuvable.');
        $groupe = $signalement->estOuvert()
            ? $this->signalements->ouvertsSur($signalement->getCibleType(), $signalement->getCibleId())
            : [$signalement];

        return $this->json($this->groupe($groupe) + [
            'decisionsPossibles' => array_map(
                static fn (DecisionSignalement $d) => $d->value,
                self::DECISIONS[TypeCible::PROFIL === $signalement->getCibleType() ? 'PROFIL' : 'CONTENU'],
            ),
        ]);
    }

    /**
     * Applique la décision et ferme tous les signalements ouverts sur la même cible.
     */
    #[Route('/{id}/decision', name: 'api_admin_signalement_decider', requirements: ['id' => '\d+'], methods: ['POST'])]
    public function decider(int $id, Request $request, Moderation $moderation, Sanctions $sanctions, Journal $journal): JsonResponse
    {
        $admin = $this->moi();
        $signalement = $this->signalements->find($id) ?? throw $this->introuvable('Ce signalement est introuvable.');
        if (!$signalement->estOuvert()) {
            throw $this->regle('Ce signalement est déjà traité.');
        }
        $type = $signalement->getCibleType();
        $decision = DecisionSignalement::tryFrom((string) ($this->lireJson($request)['decision'] ?? ''));
        if (null === $decision || !\in_array($decision, self::DECISIONS[TypeCible::PROFIL === $type ? 'PROFIL' : 'CONTENU'], true)) {
            throw $this->regle('Choisis une décision.', 'decision');
        }
        $membre = $signalement->getMembreSignale();
        $groupe = $this->signalements->ouvertsSur($type, $signalement->getCibleId());

        // Les signalements sont fermés avant une éventuelle suppression du compte (ils lui survivent)
        foreach ($groupe as $s) {
            $s->traiter($decision, $admin);
        }
        $journal->ecrire($admin, DomaineJournal::SIGNALEMENTS, ActionJournal::CLASSE, 'Signalement : '.$signalement->getExtrait().' ('.$decision->label().')');

        if (\in_array($decision, [DecisionSignalement::CONTENU_SUPPRIME, DecisionSignalement::CONTENU_SUPPRIME_AUTEUR_BLOQUE, DecisionSignalement::CONTENU_SUPPRIME_AUTEUR_BANNI], true)) {
            $moderation->supprimerContenu($admin, $type, $signalement->getCibleId());
        }
        if (null !== $membre) {
            match ($decision) {
                DecisionSignalement::CONTENU_SUPPRIME_AUTEUR_BLOQUE, DecisionSignalement::COMPTE_BLOQUE => $sanctions->bloquer($admin, $membre),
                DecisionSignalement::CONTENU_SUPPRIME_AUTEUR_BANNI, DecisionSignalement::COMPTE_BANNI => $sanctions->bannir($admin, $membre),
                default => null,
            };
        }
        $this->em->flush();
        if (DecisionSignalement::COMPTE_SUPPRIME === $decision && null !== $membre) {
            $sanctions->supprimer($admin, $membre);
        }

        return $this->json($this->groupe($groupe));
    }

    /**
     * Une cible et ses signalements : motifs, signaleurs, extrait.
     *
     * @param non-empty-list<Signalement> $groupe
     *
     * @return array<string, mixed>
     */
    private function groupe(array $groupe): array
    {
        $premier = $groupe[0];
        $membre = $premier->getMembreSignale();

        return [
            'id' => $premier->getId(),
            'cibleType' => $premier->getCibleType()->value,
            'cibleId' => $premier->getCibleId(),
            'extrait' => $premier->getExtrait(),
            'membreSignale' => null === $membre ? null : $this->presentateur->membre($membre) + ['statut' => $membre->getStatut()->value],
            'nombre' => \count($groupe),
            'statut' => $premier->getStatut()->value,
            'decision' => $premier->getDecision()?->value,
            'traitePar' => $premier->getTraitePar()?->getPseudo(),
            'traiteAt' => $premier->getTraiteAt()?->format(\DATE_ATOM),
            'createdAt' => $premier->getCreatedAt()->format(\DATE_ATOM),
            'signalements' => array_map(fn (Signalement $s) => [
                'id' => $s->getId(),
                'motif' => $s->getMotif()?->value,
                'precision' => $s->getPrecision(),
                'signaleur' => null === $s->getSignaleur() ? null : $this->presentateur->membre($s->getSignaleur()),
                'createdAt' => $s->getCreatedAt()->format(\DATE_ATOM),
            ], $groupe),
        ];
    }
}
