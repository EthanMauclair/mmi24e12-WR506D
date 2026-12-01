<?php

namespace App\Controller\Admin;

use App\Api\Pagination;
use App\Api\Presentateur;
use App\Controller\ApiController;
use App\Entity\Commentaire;
use App\Entity\Conversation;
use App\Entity\JournalAdmin;
use App\Entity\Message;
use App\Entity\Signalement;
use App\Entity\Utilisateur;
use App\Enum\ActionJournal;
use App\Enum\DomaineJournal;
use App\Enum\StatutLook;
use App\Enum\TypeNotification;
use App\Repository\AbonnementRepository;
use App\Repository\AnnonceRepository;
use App\Repository\ArticleRepository;
use App\Repository\CommentaireRepository;
use App\Repository\ConversationRepository;
use App\Repository\JournalAdminRepository;
use App\Repository\LookRepository;
use App\Repository\NotificationRepository;
use App\Repository\SignalementRepository;
use App\Repository\UtilisateurRepository;
use App\Service\Admin\Moderation;
use App\Service\Admin\Sanctions;
use App\Service\Journal;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\Routing\Attribute\Route;

/**
 * Section 8 du contrat : comptes (liste, inspection, sanctions). Chaque écriture, et chaque lecture
 * de conversation, est inscrite au journal de l'administrateur.
 */
#[Route('/api/admin')]
final class ComptesController extends ApiController
{
    public function __construct(
        private readonly Presentateur $presentateur,
        private readonly EntityManagerInterface $em,
        private readonly UtilisateurRepository $utilisateurs,
        private readonly Journal $journal,
    ) {
    }

    #[Route('/comptes', name: 'api_admin_comptes', methods: ['GET'])]
    public function lister(Request $request): JsonResponse
    {
        return $this->json(Pagination::paginer(
            $this->utilisateurs->requeteAdmin((string) $request->query->get('q', '')),
            self::page($request),
            fn (array $membres) => array_map($this->compte(...), $membres),
        ));
    }

    /**
     * Inspection d'un compte : profil et contenus publics, commentaires écrits, annonces, abonnements,
     * signalements passés, sanctions, réservations annulées. Les conversations sont lues à part.
     */
    #[Route('/comptes/{id}', name: 'api_admin_compte', requirements: ['id' => '\d+'], methods: ['GET'])]
    public function inspecter(
        int $id,
        AbonnementRepository $abonnements,
        ArticleRepository $articles,
        LookRepository $looks,
        AnnonceRepository $annonces,
        CommentaireRepository $commentaires,
        SignalementRepository $signalements,
        JournalAdminRepository $journal,
        NotificationRepository $notifications,
        ConversationRepository $conversations,
    ): JsonResponse {
        $moi = $this->moi();
        $membre = $this->compteExistant($id);
        $compteurs = $abonnements->compter($membre);
        $listeLooks = $looks->requeteDuMembre($membre, StatutLook::PUBLIE)->setMaxResults(20)->getQuery()->getResult();
        $listeAnnonces = $annonces->createQueryBuilder('an')->join('an.article', 'a')->addSelect('a')
            ->andWhere('a.proprietaire = :m')->setParameter('m', $membre)->orderBy('an.createdAt', 'DESC')->setMaxResults(30)->getQuery()->getResult();

        return $this->json($this->compte($membre) + [
            'bio' => $membre->getBio(),
            'estPrive' => $membre->isEstPrive(),
            'estMineur' => $membre->estMineur(),
            'derniereConnexionAt' => $membre->getDerniereConnexionAt()?->format(\DATE_ATOM),
            'nbAbonnes' => $compteurs['abonnes'],
            'nbAbonnements' => $compteurs['abonnements'],
            'looks' => $this->presentateur->looks($listeLooks, $moi, $looks->compteurs($listeLooks, $moi)),
            'collection' => $this->presentateur->articles($articles->requeteCollection($membre)->setMaxResults(30)->getQuery()->getResult(), $moi),
            'annonces' => $this->presentateur->annonces($listeAnnonces, $moi),
            'commentaires' => array_map(fn (Commentaire $c) => $this->presentateur->commentaire($c, $moi) + [
                'cible' => null !== $c->getLook()
                    ? ['type' => 'LOOK', 'id' => $c->getLook()->getId(), 'titre' => $c->getLook()->getTitre()]
                    : ['type' => 'ARTICLE', 'id' => $c->getArticle()->getId(), 'titre' => $c->getArticle()->getTitre()],
            ], $commentaires->ecritsPar($membre)),
            'signalements' => array_map($this->signalement(...), $signalements->visant($membre)),
            'sanctions' => array_map(static fn (JournalAdmin $j) => [
                'action' => $j->getAction()->value,
                'administrateur' => $j->getAdministrateurPseudo(),
                'createdAt' => $j->getCreatedAt()->format(\DATE_ATOM),
            ], $journal->sanctionsDe($membre)),
            'reservationsAnnulees' => $notifications->count(['acteur' => $membre, 'type' => TypeNotification::RESERVATION_ANNULEE]),
            'nbConversations' => \count($conversations->findDuMembre($membre)),
        ]);
    }

    #[Route('/comptes/{id}/conversations', name: 'api_admin_compte_conversations', requirements: ['id' => '\d+'], methods: ['GET'])]
    public function conversations(int $id, Request $request, ConversationRepository $conversations): JsonResponse
    {
        $moi = $this->moi();
        $membre = $this->compteExistant($id);
        $this->journal->ecrire($moi, DomaineJournal::SIGNALEMENTS, ActionJournal::CONSULTE, 'Conversations du marché de @'.$membre->getPseudo());
        $this->em->flush();

        return $this->json(Pagination::liste(
            $conversations->findDuMembre($membre),
            self::page($request),
            fn (array $liste) => $this->presentateur->conversations($liste, $conversations->resumer($liste, $membre), $membre),
        ));
    }

    /**
     * Lecture seule d'une conversation : les messages ne passent pas en « lus ».
     */
    #[Route('/conversations/{id}', name: 'api_admin_conversation', requirements: ['id' => '\d+'], methods: ['GET'])]
    public function conversation(int $id, ConversationRepository $conversations): JsonResponse
    {
        $moi = $this->moi();
        $conversation = $conversations->find($id);
        if (!$conversation instanceof Conversation) {
            throw $this->introuvable('Cette conversation est introuvable.');
        }
        $vendeur = $conversation->getAnnonce()->getVendeur();
        $this->journal->ecrire($moi, DomaineJournal::SIGNALEMENTS, ActionJournal::CONSULTE, 'Conversation entre @'.$conversation->getAcheteur()->getPseudo().' et @'.$vendeur->getPseudo());
        $this->em->flush();

        return $this->json($this->presentateur->conversations([$conversation], $conversations->resumer([$conversation], $vendeur), $vendeur)[0] + [
            'messages' => array_map(fn (Message $m) => $this->presentateur->message($m, null), $conversation->getMessages()->getValues()),
        ]);
    }

    #[Route('/comptes/{id}/avatar', name: 'api_admin_compte_avatar', requirements: ['id' => '\d+'], methods: ['DELETE'])]
    public function retirerAvatar(int $id, Moderation $moderation): JsonResponse
    {
        $moderation->retirerAvatar($this->moi(), $this->compteExistant($id));
        $this->em->flush();

        return $this->vide();
    }

    #[Route('/comptes/{id}/bio', name: 'api_admin_compte_bio', requirements: ['id' => '\d+'], methods: ['DELETE'])]
    public function retirerBio(int $id, Moderation $moderation): JsonResponse
    {
        $moderation->retirerBio($this->moi(), $this->compteExistant($id));
        $this->em->flush();

        return $this->vide();
    }

    #[Route('/comptes/{id}/blocage', name: 'api_admin_compte_bloquer', requirements: ['id' => '\d+'], methods: ['POST'])]
    public function bloquer(int $id, Sanctions $sanctions): JsonResponse
    {
        $membre = $this->compteExistant($id);
        $sanctions->bloquer($this->moi(), $membre);
        $this->em->flush();

        return $this->json($this->compte($membre));
    }

    #[Route('/comptes/{id}/blocage', name: 'api_admin_compte_debloquer', requirements: ['id' => '\d+'], methods: ['DELETE'])]
    public function debloquer(int $id, Sanctions $sanctions): JsonResponse
    {
        $membre = $this->compteExistant($id);
        $sanctions->debloquer($this->moi(), $membre);
        $this->em->flush();

        return $this->json($this->compte($membre));
    }

    #[Route('/comptes/{id}/bannissement', name: 'api_admin_compte_bannir', requirements: ['id' => '\d+'], methods: ['POST'])]
    public function bannir(int $id, Sanctions $sanctions): JsonResponse
    {
        $membre = $this->compteExistant($id);
        $sanctions->bannir($this->moi(), $membre);
        $this->em->flush();

        return $this->json($this->compte($membre));
    }

    #[Route('/comptes/{id}', name: 'api_admin_compte_supprimer', requirements: ['id' => '\d+'], methods: ['DELETE'])]
    public function supprimer(int $id, Sanctions $sanctions): JsonResponse
    {
        $sanctions->supprimer($this->moi(), $this->compteExistant($id));

        return $this->vide();
    }

    private function compteExistant(int $id): Utilisateur
    {
        $membre = $this->utilisateurs->find($id);
        if (null === $membre) {
            throw $this->introuvable('Ce compte est introuvable.');
        }

        return $membre;
    }

    /**
     * @return array<string, mixed>
     */
    private function compte(Utilisateur $membre): array
    {
        return $this->presentateur->membre($membre) + [
            'statut' => $membre->getStatut()->value,
            'estAdmin' => $membre->estAdmin(),
            'createdAt' => $membre->getCreatedAt()->format(\DATE_ATOM),
        ];
    }

    /**
     * @return array<string, mixed>
     */
    private function signalement(Signalement $s): array
    {
        return [
            'id' => $s->getId(),
            'cibleType' => $s->getCibleType()->value,
            'extrait' => $s->getExtrait(),
            'motif' => $s->getMotif()?->value,
            'statut' => $s->getStatut()->value,
            'decision' => $s->getDecision()?->value,
            'createdAt' => $s->getCreatedAt()->format(\DATE_ATOM),
        ];
    }
}
