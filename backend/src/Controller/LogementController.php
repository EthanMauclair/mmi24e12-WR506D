<?php

namespace App\Controller;

use App\Api\Presentateur;
use App\Entity\InvitationLogement;
use App\Entity\Logement;
use App\Entity\Piece;
use App\Entity\Utilisateur;
use App\Enum\StatutDemande;
use App\Enum\TypeInvitation;
use App\Enum\TypeNotification;
use App\Repository\ArticleRepository;
use App\Repository\InvitationLogementRepository;
use App\Repository\LogementRepository;
use App\Repository\RattachementRepository;
use App\Repository\TypePieceRepository;
use App\Repository\UtilisateurRepository;
use App\Service\Acces;
use App\Service\Logement\Departs;
use App\Service\Notifieur;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Component\DependencyInjection\Attribute\Autowire;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\Routing\Attribute\Route;

/**
 * Section 2 du contrat : logements, membres et invitations, création des pièces.
 */
#[Route('/api')]
final class LogementController extends ApiController
{
    public function __construct(
        private readonly Presentateur $presentateur,
        private readonly EntityManagerInterface $em,
        private readonly LogementRepository $logements,
        private readonly Acces $acces,
        private readonly Notifieur $notifieur,
    ) {
    }

    #[Route('/logements', name: 'api_logements', methods: ['GET'])]
    public function lister(): JsonResponse
    {
        $moi = $this->moi();

        return $this->json(array_map(fn (Logement $l) => $this->presentateur->logementResume($l, $moi), $moi->getLogements()));
    }

    #[Route('/logements', name: 'api_logement_creer', methods: ['POST'])]
    public function creer(Request $request, RattachementRepository $rattachements): JsonResponse
    {
        $moi = $this->moi();
        if ($moi->estMineur()) {
            throw $this->interdit('Un compte de moins de 18 ans ne peut pas créer de logement.');
        }
        $logement = (new Logement())->setNom((string) self::texte($this->lireJson($request)['nom'] ?? null));
        $this->valider($logement);
        $this->ajouterAvecMineurs($logement, $moi, $rattachements);
        $this->em->persist($logement);
        $this->em->flush();

        return $this->cree($this->presentateur->logementDetail($logement, $moi, ['pieces' => [], 'stockages' => []]));
    }

    #[Route('/logements/{id}', name: 'api_logement', requirements: ['id' => '\d+'], methods: ['GET'])]
    public function detail(int $id, Request $request, ArticleRepository $articles): JsonResponse
    {
        $moi = $this->moi();
        $logement = $this->monLogement($id, $moi);
        $compteurs = $articles->compteurs($logement, self::entier($request->query->get('categorie')));

        return $this->json($this->presentateur->logementDetail($logement, $moi, $compteurs));
    }

    #[Route('/logements/{id}', name: 'api_logement_modifier', requirements: ['id' => '\d+'], methods: ['PATCH'])]
    public function renommer(int $id, Request $request, ArticleRepository $articles): JsonResponse
    {
        $moi = $this->moi();
        $logement = $this->monLogement($id, $moi, adulte: true);
        $logement->setNom((string) self::texte($this->lireJson($request)['nom'] ?? null));
        $this->valider($logement);
        $this->em->flush();

        return $this->json($this->presentateur->logementDetail($logement, $moi, $articles->compteurs($logement)));
    }

    #[Route('/logements/{id}/recherche', name: 'api_logement_recherche', requirements: ['id' => '\d+'], methods: ['GET'])]
    public function rechercher(int $id, Request $request, ArticleRepository $articles): JsonResponse
    {
        $moi = $this->moi();
        $logement = $this->monLogement($id, $moi);
        $texte = trim((string) $request->query->get('q', ''));
        if (mb_strlen($texte) < 2) {
            return $this->json([]);
        }

        return $this->json($this->presentateur->articles($articles->rechercher($logement, $texte), $moi, avecEmplacement: true));
    }

    // ---------------------------------------------------------------- Pièces

    #[Route('/logements/{id}/pieces', name: 'api_logement_piece_creer', requirements: ['id' => '\d+'], methods: ['POST'])]
    public function creerPiece(int $id, Request $request, TypePieceRepository $types): JsonResponse
    {
        $moi = $this->moi();
        $logement = $this->monLogement($id, $moi, adulte: true);
        $donnees = $this->lireJson($request);
        $type = null === ($typeId = self::entier($donnees['typeId'] ?? null)) ? null : $types->find($typeId);
        if (null === $type) {
            throw $this->regle('Choisis un type de pièce.', 'typeId');
        }
        $piece = (new Piece())->setType($type)->setNom(self::texte($donnees['nom'] ?? null));
        $logement->addPiece($piece);
        $this->valider($piece);
        $this->em->persist($piece);
        $this->em->flush();

        return $this->cree($this->presentateur->piece($piece));
    }

    // ---------------------------------------------------------------- Membres et invitations

    #[Route('/logements/{id}/invitations', name: 'api_logement_inviter', requirements: ['id' => '\d+'], methods: ['POST'])]
    public function inviter(int $id, Request $request, UtilisateurRepository $utilisateurs, InvitationLogementRepository $invitations): JsonResponse
    {
        $moi = $this->moi();
        $logement = $this->monLogement($id, $moi, adulte: true);
        $invite = $utilisateurs->parPseudo(self::texte($this->lireJson($request)['pseudo'] ?? null));
        if (null === $invite || !$invite->estActif()) {
            throw $this->introuvable('Aucun membre ne correspond à ce nom d\'utilisateur.');
        }
        if ($logement->estMembre($invite)) {
            throw $this->regle('Ce membre fait déjà partie du logement.', 'pseudo');
        }
        // Un mineur ne rejoint un logement que par l'adulte qui l'a rattaché
        if ($invite->estMineur() && $invite->getAdulteReferent() !== $moi) {
            throw $this->regle('Tu ne peux inviter un mineur que s\'il t\'est rattaché.', 'pseudo');
        }
        if (null !== $invitations->findOneBy(['logement' => $logement, 'utilisateur' => $invite])) {
            throw $this->regle('Une invitation est déjà en attente pour ce membre.', 'pseudo');
        }

        $invitation = new InvitationLogement($logement, $invite, TypeInvitation::INVITATION, $moi);
        $this->em->persist($invitation);
        $this->em->flush();
        $this->notifieur->notifier($invite, TypeNotification::INVITATION_LOGEMENT, $moi, [
            'invitationId' => $invitation->getId(),
            'logementId' => $logement->getId(),
            'logement' => $logement->getNom(),
        ]);
        $this->em->flush();

        return $this->cree($this->invitation($invitation));
    }

    #[Route('/logements/{id}/lien-invitation', name: 'api_logement_lien_invitation', requirements: ['id' => '\d+'], methods: ['GET'])]
    public function lienInvitation(int $id, #[Autowire(env: 'FRONTEND_URL')] string $urlFront): JsonResponse
    {
        $logement = $this->monLogement($id, $this->moi(), adulte: true);

        return $this->json([
            'code' => $logement->getCodeInvitation(),
            'lien' => rtrim($urlFront, '/').'/invitation/'.$logement->getCodeInvitation(),
        ]);
    }

    /**
     * Demande à rejoindre un logement par son lien d'invitation : un adulte du logement accepte ou refuse.
     */
    #[Route('/invitations/lien/{code}', name: 'api_invitation_lien', requirements: ['code' => '[a-f0-9]{32}'], methods: ['POST'])]
    public function demanderParLien(string $code, InvitationLogementRepository $invitations): JsonResponse
    {
        $moi = $this->moi();
        $logement = $this->logements->findOneBy(['codeInvitation' => $code]);
        if (null === $logement) {
            throw $this->introuvable('Ce lien d\'invitation n\'est pas valide.');
        }
        if ($moi->estMineur()) {
            throw $this->interdit('Un compte de moins de 18 ans rejoint un logement par l\'adulte qui l\'a rattaché.');
        }
        if ($logement->estMembre($moi)) {
            throw $this->regle('Tu fais déjà partie de ce logement.');
        }
        $invitation = $invitations->findOneBy(['logement' => $logement, 'utilisateur' => $moi]);
        if (null !== $invitation) {
            return $this->json($this->invitation($invitation));
        }

        $invitation = new InvitationLogement($logement, $moi, TypeInvitation::DEMANDE);
        $this->em->persist($invitation);
        $this->em->flush();
        foreach ($logement->getAdultes() as $adulte) {
            $this->notifieur->notifier($adulte, TypeNotification::DEMANDE_LOGEMENT, $moi, [
                'invitationId' => $invitation->getId(),
                'logementId' => $logement->getId(),
                'logement' => $logement->getNom(),
            ]);
        }
        $this->em->flush();

        return $this->cree($this->invitation($invitation));
    }

    /**
     * Invitations reçues, et demandes à rejoindre les logements dont je suis adulte.
     */
    #[Route('/moi/invitations', name: 'api_moi_invitations', methods: ['GET'])]
    public function mesInvitations(InvitationLogementRepository $invitations): JsonResponse
    {
        $moi = $this->moi();
        $recues = $invitations->findBy(['utilisateur' => $moi, 'type' => TypeInvitation::INVITATION], ['createdAt' => 'DESC']);
        $demandes = [];
        foreach ($moi->getLogements() as $logement) {
            if ($logement->estAdulte($moi)) {
                array_push($demandes, ...$invitations->findBy(['logement' => $logement, 'type' => TypeInvitation::DEMANDE], ['createdAt' => 'DESC']));
            }
        }

        return $this->json([
            'recues' => array_map($this->invitation(...), $recues),
            'demandes' => array_map($this->invitation(...), $demandes),
        ]);
    }

    #[Route('/invitations/{id}', name: 'api_invitation', requirements: ['id' => '\d+'], methods: ['GET'])]
    public function voirInvitation(int $id, InvitationLogementRepository $invitations): JsonResponse
    {
        return $this->json($this->invitation($this->invitationQuiMeConcerne($id, $invitations)));
    }

    #[Route('/invitations/{id}/acceptation', name: 'api_invitation_accepter', requirements: ['id' => '\d+'], methods: ['POST'])]
    public function accepter(int $id, InvitationLogementRepository $invitations, RattachementRepository $rattachements, ArticleRepository $articles): JsonResponse
    {
        $moi = $this->moi();
        $invitation = $this->invitationQuiMeConcerne($id, $invitations);
        $logement = $invitation->getLogement();
        $nouveau = $invitation->getUtilisateur();

        $this->ajouterAvecMineurs($logement, $nouveau, $rattachements);
        $this->retirerNotifications($invitation);
        if (TypeInvitation::DEMANDE === $invitation->getType()) {
            $this->notifieur->notifier($nouveau, TypeNotification::INVITATION_LOGEMENT, $moi, [
                'logementId' => $logement->getId(),
                'logement' => $logement->getNom(),
                'acceptee' => true,
            ]);
        }
        $logement->getInvitations()->removeElement($invitation);
        $this->em->remove($invitation);
        $this->em->flush();

        return $this->json($nouveau === $moi
            ? $this->presentateur->logementDetail($logement, $moi, $articles->compteurs($logement))
            : $this->presentateur->logementResume($logement, $moi));
    }

    #[Route('/invitations/{id}', name: 'api_invitation_refuser', requirements: ['id' => '\d+'], methods: ['DELETE'])]
    public function refuser(int $id, InvitationLogementRepository $invitations): JsonResponse
    {
        $invitation = $this->invitationQuiMeConcerne($id, $invitations);
        $this->retirerNotifications($invitation);
        $invitation->getLogement()->getInvitations()->removeElement($invitation);
        $this->em->remove($invitation);
        $this->em->flush();

        return $this->vide();
    }

    /**
     * Quitter un logement : mes articles de ce logement partent ; si j'étais le dernier adulte,
     * le logement part avec ses articles et ses mineurs. Seule façon de supprimer un logement.
     */
    #[Route('/logements/{id}/membres/moi', name: 'api_logement_quitter', requirements: ['id' => '\d+'], methods: ['DELETE'])]
    public function quitter(int $id, Request $request, Departs $departs): JsonResponse
    {
        $moi = $this->moi();
        $logement = $this->monLogement($id, $moi);
        if (true !== ($this->lireJson($request)['confirmation'] ?? false)) {
            throw $this->regle('Confirme que tu as compris que tes articles seront supprimés.', 'confirmation');
        }
        $departs->quitter($moi, $logement);
        $this->em->flush();

        return $this->vide();
    }

    // ---------------------------------------------------------------- Outils

    /**
     * Logement dont je suis membre (404 sinon), et dont je suis adulte si demandé (403 sinon).
     */
    private function monLogement(int $id, Utilisateur $moi, bool $adulte = false): Logement
    {
        $logement = $this->logements->find($id);
        if (null === $logement || !$this->acces->estMembre($moi, $logement)) {
            throw $this->introuvable('Ce logement est introuvable.');
        }
        if ($adulte && !$logement->estAdulte($moi)) {
            throw $this->interdit('Seul un membre adulte du logement peut faire cela.');
        }

        return $logement;
    }

    /**
     * Ajoute un adulte au logement, avec les mineurs dont il a accepté le rattachement.
     */
    private function ajouterAvecMineurs(Logement $logement, Utilisateur $membre, RattachementRepository $rattachements): void
    {
        $logement->ajouterMembre($membre);
        foreach ($rattachements->findBy(['adulte' => $membre, 'statut' => StatutDemande::ACCEPTEE]) as $rattachement) {
            $logement->ajouterMembre($rattachement->getMineur());
        }
    }

    /**
     * Une invitation me concerne si elle m'est adressée (INVITATION) ou si je suis adulte du logement (DEMANDE).
     */
    private function invitationQuiMeConcerne(int $id, InvitationLogementRepository $invitations): InvitationLogement
    {
        $moi = $this->moi();
        $invitation = $invitations->find($id);
        $concerne = null !== $invitation && match ($invitation->getType()) {
            TypeInvitation::INVITATION => $invitation->getUtilisateur() === $moi,
            TypeInvitation::DEMANDE => $invitation->getLogement()->estAdulte($moi),
        };
        if (!$concerne) {
            throw $this->introuvable('Cette invitation est introuvable.');
        }

        return $invitation;
    }

    private function retirerNotifications(InvitationLogement $invitation): void
    {
        $notifications = $this->em->getRepository(\App\Entity\Notification::class);
        foreach ($notifications->findBy(['type' => [TypeNotification::INVITATION_LOGEMENT, TypeNotification::DEMANDE_LOGEMENT]]) as $notification) {
            if (($notification->getDonnees()['invitationId'] ?? null) === $invitation->getId()) {
                $this->em->remove($notification);
            }
        }
    }

    /**
     * @return array<string, mixed>
     */
    private function invitation(InvitationLogement $invitation): array
    {
        $logement = $invitation->getLogement();

        return [
            'id' => $invitation->getId(),
            'type' => $invitation->getType()->value,
            'logement' => ['id' => $logement->getId(), 'nom' => $logement->getNom()],
            'membre' => $this->presentateur->membre($invitation->getUtilisateur()),
            'auteur' => null === $invitation->getAuteur() ? null : $this->presentateur->membre($invitation->getAuteur()),
            'createdAt' => $invitation->getCreatedAt()->format(\DATE_ATOM),
        ];
    }
}
