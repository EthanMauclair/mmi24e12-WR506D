<?php

namespace App\Controller;

use App\Api\Pagination;
use App\Api\Presentateur;
use App\Entity\Abonnement;
use App\Entity\Evaluation;
use App\Entity\Utilisateur;
use App\Enum\StatutAbonnement;
use App\Enum\StatutLook;
use App\Enum\TypeNotification;
use App\Enum\TypeVue;
use App\Repository\AbonnementRepository;
use App\Repository\AnnonceRepository;
use App\Repository\ArticleRepository;
use App\Repository\EvaluationRepository;
use App\Repository\LookRepository;
use App\Repository\NotificationRepository;
use App\Repository\UtilisateurRepository;
use App\Service\Acces;
use App\Service\Notifieur;
use App\Service\Statistiques\CompteurVues;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\Routing\Attribute\Route;

/**
 * Section 7 du contrat : profils, rubriques (En vente, Collection, Looks), abonnements, abonnés et fil.
 */
#[Route('/api')]
final class ProfilController extends ApiController
{
    private const PSEUDO = '[a-z0-9._-]{1,30}';

    public function __construct(
        private readonly Presentateur $presentateur,
        private readonly EntityManagerInterface $em,
        private readonly UtilisateurRepository $utilisateurs,
        private readonly AbonnementRepository $abonnements,
        private readonly Acces $acces,
        private readonly Notifieur $notifieur,
        private readonly NotificationRepository $notifications,
    ) {
    }

    /**
     * Recherche par nom d'utilisateur : un compte privé ne renvoie que son nom (et sa photo).
     */
    #[Route('/profils', name: 'api_profils', methods: ['GET'])]
    public function rechercher(Request $request): JsonResponse
    {
        $visiteur = $this->moiOuVisiteur();
        $texte = trim((string) $request->query->get('q', ''));
        if ('' === $texte) {
            return $this->json(['elements' => [], 'total' => 0, 'page' => 1, 'pages' => 1]);
        }

        return $this->json(Pagination::paginer(
            $this->utilisateurs->requeteRecherche($texte),
            self::page($request),
            fn (array $membres) => array_map(fn (Utilisateur $m) => $this->presentateur->membre($m) + [
                'relation' => $this->presentateur->relation($visiteur, $m),
            ], $membres),
        ));
    }

    #[Route('/profils/{pseudo}', name: 'api_profil', requirements: ['pseudo' => self::PSEUDO], methods: ['GET'])]
    public function voir(string $pseudo, EvaluationRepository $evaluations, CompteurVues $vues): JsonResponse
    {
        $visiteur = $this->moiOuVisiteur();
        $membre = $this->profil($pseudo, $visiteur);
        $voitContenu = $this->acces->voitContenu($visiteur, $membre);
        $compteurs = $this->abonnements->compter($membre);
        $vues->enregistrer($visiteur, $membre, TypeVue::PROFIL, $membre->getId());

        return $this->json($this->presentateur->membre($membre) + [
            'bio' => $voitContenu ? $membre->getBio() : null,
            'relation' => $this->presentateur->relation($visiteur, $membre),
            'estMoi' => $visiteur === $membre,
            'voitContenu' => $voitContenu,
            'nbAbonnes' => $compteurs['abonnes'],
            'nbAbonnements' => $compteurs['abonnements'],
            'evaluations' => $evaluations->resume($membre),
            'peutSignaler' => null !== $visiteur && $visiteur !== $membre,
        ]);
    }

    #[Route('/profils/{pseudo}/en-vente', name: 'api_profil_en_vente', requirements: ['pseudo' => self::PSEUDO], methods: ['GET'])]
    public function enVente(string $pseudo, Request $request, AnnonceRepository $annonces): JsonResponse
    {
        $visiteur = $this->moiOuVisiteur();
        $membre = $this->contenuVisible($pseudo, $visiteur);

        return $this->json(Pagination::paginer(
            $annonces->requeteEnVente($membre, self::entier($request->query->get('categorie'))),
            self::page($request),
            fn (array $liste) => $this->presentateur->annonces($liste, $visiteur),
        ));
    }

    #[Route('/profils/{pseudo}/collection', name: 'api_profil_collection', requirements: ['pseudo' => self::PSEUDO], methods: ['GET'])]
    public function collection(string $pseudo, Request $request, ArticleRepository $articles): JsonResponse
    {
        $visiteur = $this->moiOuVisiteur();
        $membre = $this->contenuVisible($pseudo, $visiteur);

        return $this->json(Pagination::paginer(
            $articles->requeteCollection($membre, self::entier($request->query->get('categorie'))),
            self::page($request),
            fn (array $liste) => $this->presentateur->articles($liste, $visiteur),
        ));
    }

    #[Route('/profils/{pseudo}/looks', name: 'api_profil_looks', requirements: ['pseudo' => self::PSEUDO], methods: ['GET'])]
    public function looks(string $pseudo, Request $request, LookRepository $looks): JsonResponse
    {
        $visiteur = $this->moiOuVisiteur();
        $membre = $this->contenuVisible($pseudo, $visiteur);

        return $this->json(Pagination::paginer(
            $looks->requeteDuMembre($membre, StatutLook::PUBLIE),
            self::page($request),
            fn (array $liste) => $this->presentateur->looks($liste, $visiteur, $looks->compteurs($liste, $visiteur)),
        ));
    }

    /**
     * Évaluations laissées par ses acheteurs. Visibles même sur un compte privé, dont les annonces sont sur le marché.
     */
    #[Route('/profils/{pseudo}/evaluations', name: 'api_profil_evaluations', requirements: ['pseudo' => self::PSEUDO], methods: ['GET'])]
    public function evaluations(string $pseudo, Request $request, EvaluationRepository $evaluations): JsonResponse
    {
        $visiteur = $this->moiOuVisiteur();
        $membre = $this->profil($pseudo, $visiteur);

        return $this->json(Pagination::paginer(
            $evaluations->requeteRecues($membre),
            self::page($request),
            fn (array $liste) => array_map(fn (Evaluation $e) => $this->presentateur->evaluation($e, $visiteur), $liste),
        ) + $evaluations->resume($membre));
    }

    // ---------------------------------------------------------------- Abonnements

    #[Route('/profils/{pseudo}/abonnement', name: 'api_profil_abonner', requirements: ['pseudo' => self::PSEUDO], methods: ['POST'])]
    public function abonner(string $pseudo): JsonResponse
    {
        $moi = $this->moi();
        $membre = $this->profil($pseudo, $moi);
        if ($membre === $moi) {
            throw $this->regle('Tu ne peux pas t\'abonner à toi-même.');
        }
        if (null !== $this->abonnements->entre($moi, $membre)) {
            throw $this->regle('Tu es déjà abonné à ce profil, ou ta demande est en attente.');
        }
        $abonnement = (new Abonnement())->setAbonne($moi)->setSuivi($membre);
        $this->valider($abonnement);
        $this->em->persist($abonnement);
        $this->em->flush();
        $this->notifieur->notifier(
            $membre,
            StatutAbonnement::EN_ATTENTE === $abonnement->getStatut() ? TypeNotification::DEMANDE_ABONNEMENT : TypeNotification::ABONNEMENT_ACCEPTE,
            $moi,
            ['abonnementId' => $abonnement->getId()],
        );
        $this->em->flush();
        $this->acces->oublier();

        return $this->cree(['relation' => $this->presentateur->relation($moi, $membre), 'statut' => $abonnement->getStatut()->value]);
    }

    #[Route('/profils/{pseudo}/abonnement', name: 'api_profil_desabonner', requirements: ['pseudo' => self::PSEUDO], methods: ['DELETE'])]
    public function desabonner(string $pseudo): JsonResponse
    {
        $moi = $this->moi();
        $abonnement = $this->abonnements->entre($moi, $this->profil($pseudo, $moi));
        if (null === $abonnement) {
            throw $this->introuvable('Tu n\'es pas abonné à ce profil.');
        }
        $this->notifications->retirer($abonnement->getSuivi(), TypeNotification::DEMANDE_ABONNEMENT->value, ['abonnementId' => $abonnement->getId()]);
        $this->em->remove($abonnement);
        $this->em->flush();

        return $this->vide();
    }

    /**
     * Mes abonnés : les amis d'abord.
     */
    #[Route('/moi/abonnes', name: 'api_moi_abonnes', methods: ['GET'])]
    public function mesAbonnes(Request $request): JsonResponse
    {
        $moi = $this->moi();
        $compteurs = $this->abonnements->compter($moi);

        return $this->json(Pagination::liste(
            $this->abonnements->findAbonnes($moi),
            self::page($request),
            fn (array $liste) => array_map(fn (Abonnement $a) => $this->presentateur->membre($a->getAbonne()) + ['estAmi' => $a->isEstAmi()], $liste),
        ) + ['nbDemandes' => $compteurs['demandes']]);
    }

    #[Route('/moi/demandes', name: 'api_moi_demandes', methods: ['GET'])]
    public function mesDemandes(Request $request): JsonResponse
    {
        $moi = $this->moi();

        return $this->json(Pagination::liste(
            $this->abonnements->findDemandesRecues($moi),
            self::page($request),
            fn (array $liste) => array_map(fn (Abonnement $a) => [
                'id' => $a->getId(),
                'membre' => $this->presentateur->membre($a->getAbonne()),
                'createdAt' => $a->getCreatedAt()->format(\DATE_ATOM),
            ], $liste),
        ));
    }

    #[Route('/moi/demandes/{id}/acceptation', name: 'api_moi_demande_accepter', requirements: ['id' => '\d+'], methods: ['POST'])]
    public function accepterDemande(int $id): JsonResponse
    {
        $moi = $this->moi();
        $demande = $this->maDemande($id, $moi);
        $demande->accepter();
        $this->notifications->retirer($moi, TypeNotification::DEMANDE_ABONNEMENT->value, ['abonnementId' => $demande->getId()]);
        $this->notifieur->notifier($demande->getAbonne(), TypeNotification::ABONNEMENT_ACCEPTE, $moi, ['accepte' => true]);
        $this->em->flush();

        return $this->json($this->presentateur->membre($demande->getAbonne()) + ['estAmi' => false]);
    }

    #[Route('/moi/demandes/{id}', name: 'api_moi_demande_refuser', requirements: ['id' => '\d+'], methods: ['DELETE'])]
    public function refuserDemande(int $id): JsonResponse
    {
        $moi = $this->moi();
        $demande = $this->maDemande($id, $moi);
        $this->notifications->retirer($moi, TypeNotification::DEMANDE_ABONNEMENT->value, ['abonnementId' => $demande->getId()]);
        $this->em->remove($demande);
        $this->em->flush();

        return $this->vide();
    }

    #[Route('/moi/abonnes/{pseudo}/ami', name: 'api_moi_ami_ajouter', requirements: ['pseudo' => self::PSEUDO], methods: ['PUT'])]
    public function promouvoir(string $pseudo): JsonResponse
    {
        $abonnement = $this->monAbonne($pseudo);
        $abonnement->setEstAmi(true);
        $this->em->flush();

        return $this->json($this->presentateur->membre($abonnement->getAbonne()) + ['estAmi' => true]);
    }

    #[Route('/moi/abonnes/{pseudo}/ami', name: 'api_moi_ami_retirer', requirements: ['pseudo' => self::PSEUDO], methods: ['DELETE'])]
    public function retirerAmi(string $pseudo): JsonResponse
    {
        $abonnement = $this->monAbonne($pseudo);
        $abonnement->setEstAmi(false);
        $this->em->flush();

        return $this->json($this->presentateur->membre($abonnement->getAbonne()) + ['estAmi' => false]);
    }

    #[Route('/moi/abonnes/{pseudo}', name: 'api_moi_abonne_supprimer', requirements: ['pseudo' => self::PSEUDO], methods: ['DELETE'])]
    public function supprimerAbonne(string $pseudo): JsonResponse
    {
        $this->em->remove($this->monAbonne($pseudo));
        $this->em->flush();

        return $this->vide();
    }

    // ---------------------------------------------------------------- Fil

    /**
     * Fil des comptes que je suis : looks publiés ou nouveaux articles, du plus récent au plus ancien.
     */
    #[Route('/fil', name: 'api_fil', methods: ['GET'])]
    public function fil(Request $request, LookRepository $looks, ArticleRepository $articles): JsonResponse
    {
        $moi = $this->moi();
        $suitQuelquUn = $this->abonnements->compter($moi)['abonnements'] > 0;

        $page = 'articles' === $request->query->get('rubrique')
            ? Pagination::paginer($articles->requeteFil($moi), self::page($request), fn (array $l) => $this->presentateur->articles($l, $moi))
            : Pagination::paginer($looks->requeteFil($moi), self::page($request), fn (array $l) => $this->presentateur->looks($l, $moi, $looks->compteurs($l, $moi)));

        return $this->json($page + ['suitQuelquUn' => $suitQuelquUn]);
    }

    // ---------------------------------------------------------------- Outils

    private function profil(string $pseudo, ?Utilisateur $visiteur): Utilisateur
    {
        $membre = $this->utilisateurs->parPseudo($pseudo);
        if (null === $membre || !$this->acces->voitProfil($visiteur, $membre)) {
            throw $this->introuvable('Ce profil est introuvable.');
        }

        return $membre;
    }

    private function contenuVisible(string $pseudo, ?Utilisateur $visiteur): Utilisateur
    {
        $membre = $this->profil($pseudo, $visiteur);
        if (!$this->acces->voitContenu($visiteur, $membre)) {
            throw $this->introuvable('Ce compte est privé.');
        }

        return $membre;
    }

    private function maDemande(int $id, Utilisateur $moi): Abonnement
    {
        $demande = $this->abonnements->find($id);
        if (null === $demande || $demande->getSuivi() !== $moi || StatutAbonnement::EN_ATTENTE !== $demande->getStatut()) {
            throw $this->introuvable('Cette demande est introuvable.');
        }

        return $demande;
    }

    private function monAbonne(string $pseudo): Abonnement
    {
        $moi = $this->moi();
        $abonne = $this->utilisateurs->parPseudo($pseudo);
        $abonnement = null === $abonne ? null : $this->abonnements->entre($abonne, $moi);
        if (null === $abonnement || StatutAbonnement::ACCEPTE !== $abonnement->getStatut()) {
            throw $this->introuvable('Ce membre n\'est pas ton abonné.');
        }

        return $abonnement;
    }
}
