<?php

namespace App\Controller;

use App\Api\Pagination;
use App\Api\Presentateur;
use App\Entity\Annonce;
use App\Entity\Conversation;
use App\Entity\Evaluation;
use App\Entity\FavoriAnnonce;
use App\Entity\Message;
use App\Entity\Utilisateur;
use App\Enum\ActionJournal;
use App\Enum\DomaineJournal;
use App\Enum\EtatArticle;
use App\Enum\StatutAnnonce;
use App\Enum\StatutArticle;
use App\Enum\TypeNotification;
use App\Enum\TypeVue;
use App\Repository\AnnonceRepository;
use App\Repository\ArticleRepository;
use App\Repository\ConversationRepository;
use App\Repository\EvaluationRepository;
use App\Repository\FavoriAnnonceRepository;
use App\Repository\PretRepository;
use App\Service\Acces;
use App\Service\Journal;
use App\Service\Look\CoherenceLooks;
use App\Service\Notifieur;
use App\Service\Statistiques\CompteurVues;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\Routing\Attribute\Route;

/**
 * Section 4 du contrat : ventes, marché, favoris, évaluations et messagerie entre acheteur et vendeur.
 * Un mineur voit le marché mais ne vend ni n'achète. Aucun paiement dans l'application.
 */
#[Route('/api')]
final class MarcheController extends ApiController
{
    public function __construct(
        private readonly Presentateur $presentateur,
        private readonly EntityManagerInterface $em,
        private readonly AnnonceRepository $annonces,
        private readonly Acces $acces,
        private readonly Notifieur $notifieur,
    ) {
    }

    #[Route('/articles/{id}/annonce', name: 'api_article_vendre', requirements: ['id' => '\d+'], methods: ['POST'])]
    public function mettreEnVente(int $id, Request $request, ArticleRepository $articles, PretRepository $prets, CoherenceLooks $coherence): JsonResponse
    {
        $moi = $this->moi();
        $article = $articles->find($id);
        if (null === $article || !$this->acces->voitArticle($moi, $article)) {
            throw $this->introuvable('Cet article est introuvable.');
        }
        if ($article->getProprietaire() !== $moi) {
            throw $this->interdit('Seul le propriétaire peut mettre cet article en vente.');
        }
        if ($moi->estMineur()) {
            throw $this->interdit('Les comptes de moins de 18 ans ne peuvent pas vendre.');
        }
        if (StatutArticle::PRETE === $article->getStatut()) {
            $pret = $prets->findEnCours($article);
            throw $this->regle('Mise en vente impossible : cet article est prêté à %nom%. Marque-le comme rendu avant de le vendre.', null, ['%nom%' => (string) $pret?->getEmprunteurNom()]);
        }
        if (StatutArticle::RANGE !== $article->getStatut()) {
            throw $this->regle('Cet article est déjà en vente.');
        }

        $annonce = (new Annonce())->setArticle($article);
        $this->remplir($annonce, $this->lireJson($request), creation: true);
        $this->valider($annonce);
        $article->setStatut(StatutArticle::EN_VENTE);
        $coherence->articleEnVente($article);
        $this->em->persist($annonce);
        $this->em->flush();

        return $this->cree($this->presentateur->annonceDetail($annonce, $moi));
    }

    #[Route('/annonces', name: 'api_annonces', methods: ['GET'])]
    public function marche(Request $request): JsonResponse
    {
        $visiteur = $this->moiOuVisiteur();

        return $this->json(Pagination::paginer(
            $this->annonces->requeteMarche(self::entier($request->query->get('categorie')), (string) $request->query->get('q', '')),
            self::page($request),
            fn (array $annonces) => $this->presentateur->annonces($annonces, $visiteur),
        ));
    }

    #[Route('/annonces/{id}', name: 'api_annonce', requirements: ['id' => '\d+'], methods: ['GET'])]
    public function voir(int $id, CompteurVues $vues): JsonResponse
    {
        $visiteur = $this->moiOuVisiteur();
        $annonce = $this->visible($id, $visiteur);
        $vues->enregistrer($visiteur, $annonce->getVendeur(), TypeVue::ANNONCE, $annonce->getId());

        return $this->json($this->presentateur->annonceDetail($annonce, $visiteur));
    }

    #[Route('/annonces/{id}', name: 'api_annonce_modifier', requirements: ['id' => '\d+'], methods: ['PATCH'])]
    public function modifier(int $id, Request $request): JsonResponse
    {
        $moi = $this->moi();
        $annonce = $this->duVendeur($id, $moi);
        if (StatutAnnonce::EN_VENTE !== $annonce->getStatut()) {
            throw $this->regle('Une annonce réservée ou vendue ne peut plus être modifiée.');
        }
        $this->remplir($annonce, $this->lireJson($request), creation: false);
        $this->valider($annonce);
        $this->em->flush();

        return $this->json($this->presentateur->annonceDetail($annonce, $moi));
    }

    /**
     * Retirer de la vente (vendeur ou administrateur) : l'article retrouve son emplacement d'origine.
     */
    #[Route('/annonces/{id}', name: 'api_annonce_retirer', requirements: ['id' => '\d+'], methods: ['DELETE'])]
    public function retirer(int $id, Journal $journal): JsonResponse
    {
        $moi = $this->moi();
        $annonce = $this->visible($id, $moi);
        $parAdmin = $annonce->getVendeur() !== $moi && $moi->estAdmin();
        if ($annonce->getVendeur() !== $moi && !$parAdmin) {
            throw $this->interdit('Seul le vendeur peut retirer cette annonce.');
        }
        if (StatutAnnonce::VENDUE === $annonce->getStatut()) {
            throw $this->regle('Cette annonce est déjà vendue.');
        }
        if (!$annonce->estActive()) {
            throw $this->regle('Cette annonce est déjà retirée.');
        }
        if (null !== $annonce->getAcheteur()) {
            $this->notifieur->notifier($annonce->getAcheteur(), TypeNotification::RESERVATION_ANNULEE, $moi, $this->donnees($annonce));
        }
        $annonce->retirer();
        $annonce->getArticle()->setStatut(StatutArticle::RANGE);
        if ($parAdmin) {
            $journal->ecrire($moi, DomaineJournal::SIGNALEMENTS, ActionJournal::SUPPRIME, 'Annonce « '.$annonce->getArticle()->getTitre().' » de @'.$annonce->getVendeur()->getPseudo());
            $this->notifieur->notifier($annonce->getVendeur(), TypeNotification::CONTENU_SUPPRIME, null, ['type' => 'ANNONCE', 'titre' => $annonce->getArticle()->getTitre()]);
        }
        $this->em->flush();

        return $this->vide();
    }

    #[Route('/annonces/{id}/reservation', name: 'api_annonce_reserver', requirements: ['id' => '\d+'], methods: ['POST'])]
    public function reserver(int $id): JsonResponse
    {
        $moi = $this->moi();
        $annonce = $this->visible($id, $moi);
        $refus = $this->acces->refusReservation($moi, $annonce);
        match ($refus) {
            'VENDEUR' => throw $this->interdit('Tu ne peux pas réserver ta propre annonce.'),
            'MINEUR' => throw $this->interdit('Les comptes de moins de 18 ans ne peuvent pas réserver d\'annonce.'),
            'RESERVEE' => throw $this->regle('Cette annonce est déjà réservée.'),
            'INDISPONIBLE' => throw $this->regle('Cette annonce n\'est plus disponible.'),
            default => null,
        };
        $annonce->reserver($moi);
        $this->notifieur->notifier($annonce->getVendeur(), TypeNotification::RESERVATION, $moi, $this->donnees($annonce));
        $this->em->flush();

        return $this->json($this->presentateur->annonceDetail($annonce, $moi));
    }

    #[Route('/annonces/{id}/reservation', name: 'api_annonce_annuler_reservation', requirements: ['id' => '\d+'], methods: ['DELETE'])]
    public function annulerReservation(int $id): JsonResponse
    {
        $moi = $this->moi();
        $annonce = $this->visible($id, $moi);
        $acheteur = $annonce->getAcheteur();
        if (StatutAnnonce::RESERVEE !== $annonce->getStatut() || null === $acheteur) {
            throw $this->regle('Cette annonce n\'est pas réservée.');
        }
        if (!\in_array($moi, [$acheteur, $annonce->getVendeur()], true)) {
            throw $this->interdit('Seuls l\'acheteur et le vendeur peuvent annuler la réservation.');
        }
        $autre = $moi === $acheteur ? $annonce->getVendeur() : $acheteur;
        $annonce->annulerReservation();
        $this->notifieur->notifier($autre, TypeNotification::RESERVATION_ANNULEE, $moi, $this->donnees($annonce));
        $this->em->flush();

        return $this->json($this->presentateur->annonceDetail($annonce, $moi));
    }

    #[Route('/annonces/{id}/vente', name: 'api_annonce_vendue', requirements: ['id' => '\d+'], methods: ['POST'])]
    public function marquerVendue(int $id): JsonResponse
    {
        $moi = $this->moi();
        $annonce = $this->duVendeur($id, $moi);
        if (StatutAnnonce::RESERVEE !== $annonce->getStatut()) {
            throw $this->regle('L\'annonce doit être réservée avant d\'être marquée comme vendue.');
        }
        $annonce->marquerVendue();
        $annonce->getArticle()->setStatut(StatutArticle::VENDU);
        $this->notifieur->notifier($annonce->getAcheteur(), TypeNotification::VENTE_CONCLUE, $moi, $this->donnees($annonce));
        $this->em->flush();

        return $this->json($this->presentateur->annonceDetail($annonce, $moi));
    }

    #[Route('/moi/ventes', name: 'api_moi_ventes', methods: ['GET'])]
    public function mesVentes(Request $request): JsonResponse
    {
        $moi = $this->moi();

        return $this->json(Pagination::paginer(
            $this->annonces->requeteMesVentes($moi, 'historique' === $request->query->get('onglet')),
            self::page($request),
            fn (array $annonces) => $this->presentateur->annonces($annonces, $moi),
        ));
    }

    #[Route('/moi/achats', name: 'api_moi_achats', methods: ['GET'])]
    public function mesAchats(Request $request): JsonResponse
    {
        $moi = $this->moi();

        return $this->json(Pagination::paginer(
            $this->annonces->requeteMesAchats($moi),
            self::page($request),
            fn (array $annonces) => $this->presentateur->annonces($annonces, $moi),
        ));
    }

    // ---------------------------------------------------------------- Favoris

    #[Route('/annonces/{id}/favori', name: 'api_annonce_favori', requirements: ['id' => '\d+'], methods: ['PUT'])]
    public function ajouterFavori(int $id, FavoriAnnonceRepository $favoris): JsonResponse
    {
        $moi = $this->moi();
        $annonce = $this->visible($id, $moi);
        if ($annonce->getVendeur() === $moi) {
            throw $this->interdit('Tu ne peux pas mettre ta propre annonce en favori.');
        }
        if (!$annonce->estActive()) {
            throw $this->regle('Cette annonce n\'est plus disponible.');
        }
        if (null === $favoris->findOneBy(['utilisateur' => $moi, 'annonce' => $annonce])) {
            $this->em->persist(new FavoriAnnonce($moi, $annonce));
            $this->em->flush();
        }

        return $this->json(['nbFavoris' => $favoris->count(['annonce' => $annonce]), 'favori' => true]);
    }

    #[Route('/annonces/{id}/favori', name: 'api_annonce_retirer_favori', requirements: ['id' => '\d+'], methods: ['DELETE'])]
    public function retirerFavori(int $id, FavoriAnnonceRepository $favoris): JsonResponse
    {
        $moi = $this->moi();
        $annonce = $this->visible($id, $moi);
        $favori = $favoris->findOneBy(['utilisateur' => $moi, 'annonce' => $annonce]);
        if (null !== $favori) {
            $this->em->remove($favori);
            $this->em->flush();
        }

        return $this->json(['nbFavoris' => $favoris->count(['annonce' => $annonce]), 'favori' => false]);
    }

    /**
     * Mes favoris encore disponibles : une annonce vendue ou retirée disparaît de la liste.
     */
    #[Route('/moi/favoris', name: 'api_moi_favoris', methods: ['GET'])]
    public function mesFavoris(Request $request): JsonResponse
    {
        $moi = $this->moi();

        return $this->json(Pagination::paginer(
            $this->annonces->requeteMesFavoris($moi),
            self::page($request),
            fn (array $annonces) => $this->presentateur->annonces($annonces, $moi),
        ));
    }

    // ---------------------------------------------------------------- Évaluations

    /**
     * L'acheteur évalue le vendeur, une seule fois, quand la vente est conclue.
     */
    #[Route('/annonces/{id}/evaluation', name: 'api_annonce_evaluer', requirements: ['id' => '\d+'], methods: ['POST'])]
    public function evaluer(int $id, Request $request, EvaluationRepository $evaluations): JsonResponse
    {
        $moi = $this->moi();
        $annonce = $this->visible($id, $moi);
        if ($annonce->getAcheteur() !== $moi) {
            throw $this->interdit('Seul l\'acheteur peut évaluer cette vente.');
        }
        if (StatutAnnonce::VENDUE !== $annonce->getStatut()) {
            throw $this->regle('Tu pourras évaluer le vendeur une fois la vente conclue.');
        }
        if (null !== $evaluations->findOneBy(['annonce' => $annonce])) {
            throw $this->regle('Tu as déjà évalué cette vente.');
        }
        $donnees = $this->lireJson($request);
        $note = \is_int($donnees['note'] ?? null) ? $donnees['note'] : null;
        $evaluation = new Evaluation($annonce, $moi, $note, self::texte($donnees['commentaire'] ?? null));
        $this->valider($evaluation);
        $this->em->persist($evaluation);
        $this->notifieur->notifier($annonce->getVendeur(), TypeNotification::EVALUATION_RECUE, $moi, $this->donnees($annonce) + ['note' => $note]);
        $this->em->flush();

        return $this->cree($this->presentateur->evaluation($evaluation, $moi));
    }

    /**
     * Supprimer une évaluation : son auteur, ou l'administrateur. Le vendeur évalué ne le peut pas.
     */
    #[Route('/evaluations/{id}', name: 'api_evaluation_supprimer', requirements: ['id' => '\d+'], methods: ['DELETE'])]
    public function supprimerEvaluation(int $id, EvaluationRepository $evaluations, Journal $journal): JsonResponse
    {
        $moi = $this->moi();
        $evaluation = $evaluations->find($id);
        if (null === $evaluation) {
            throw $this->introuvable('Cette évaluation est introuvable.');
        }
        $auteur = $evaluation->getAuteur();
        if ($auteur !== $moi) {
            if (!$moi->estAdmin()) {
                throw $this->interdit('Tu ne peux pas supprimer cette évaluation.');
            }
            $extrait = mb_substr($evaluation->getCommentaire() ?? $evaluation->getNote().'/5', 0, 80);
            $journal->ecrire($moi, DomaineJournal::SIGNALEMENTS, ActionJournal::SUPPRIME, 'Évaluation de @'.$auteur->getPseudo().' : « '.$extrait.' »');
            $this->notifieur->notifier($auteur, TypeNotification::CONTENU_SUPPRIME, null, ['type' => 'EVALUATION', 'titre' => $extrait]);
        }
        $this->em->remove($evaluation);
        $this->em->flush();

        return $this->vide();
    }

    // ---------------------------------------------------------------- Messagerie

    #[Route('/annonces/{id}/conversations', name: 'api_annonce_contacter', requirements: ['id' => '\d+'], methods: ['POST'])]
    public function contacter(int $id, Request $request, ConversationRepository $conversations): JsonResponse
    {
        $moi = $this->moi();
        $annonce = $this->visible($id, $moi);
        if ($annonce->getVendeur() === $moi) {
            throw $this->interdit('Tu ne peux pas te contacter toi-même.');
        }
        if (!$annonce->estActive()) {
            throw $this->regle('Cette annonce n\'est plus disponible.');
        }
        $contenu = self::texte($this->lireJson($request)['contenu'] ?? null);
        if (null === $contenu) {
            throw $this->regle('Écris un message.', 'contenu');
        }

        $conversation = $conversations->findOneBy(['annonce' => $annonce, 'acheteur' => $moi]);
        $nouvelle = null === $conversation;
        if ($nouvelle) {
            $conversation = (new Conversation())->setAnnonce($annonce)->setAcheteur($moi);
            $this->em->persist($conversation);
        }
        $this->ecrire($conversation, $moi, $contenu);
        $this->em->flush();

        $donnees = ['conversation' => $this->presentateur->conversations([$conversation], $conversations->resumer([$conversation], $moi), $moi)[0]];

        return $nouvelle ? $this->cree($donnees) : $this->json($donnees);
    }

    #[Route('/conversations', name: 'api_conversations', methods: ['GET'])]
    public function conversations(Request $request, ConversationRepository $conversations): JsonResponse
    {
        $moi = $this->moi();

        return $this->json(Pagination::liste(
            $conversations->findDuMembre($moi),
            self::page($request),
            fn (array $liste) => $this->presentateur->conversations($liste, $conversations->resumer($liste, $moi), $moi),
        ));
    }

    /**
     * Une conversation et ses messages ; ceux de l'autre partie passent en « lus ».
     */
    #[Route('/conversations/{id}', name: 'api_conversation', requirements: ['id' => '\d+'], methods: ['GET'])]
    public function conversation(int $id, ConversationRepository $conversations): JsonResponse
    {
        $moi = $this->moi();
        $conversation = $this->maConversation($id, $conversations, $moi);
        foreach ($conversation->getMessages() as $message) {
            if ($message->getExpediteur() !== $moi && null === $message->getLuAt()) {
                $message->setLuAt(new \DateTimeImmutable());
            }
        }
        $this->em->flush();

        return $this->json($this->presentateur->conversations([$conversation], $conversations->resumer([$conversation], $moi), $moi)[0] + [
            'messages' => array_map(fn (Message $m) => $this->presentateur->message($m, $moi), $conversation->getMessages()->getValues()),
        ]);
    }

    #[Route('/conversations/{id}/messages', name: 'api_conversation_ecrire', requirements: ['id' => '\d+'], methods: ['POST'])]
    public function ecrireMessage(int $id, Request $request, ConversationRepository $conversations): JsonResponse
    {
        $moi = $this->moi();
        $conversation = $this->maConversation($id, $conversations, $moi);
        $annonce = $conversation->getAnnonce();
        if (\in_array($annonce->getStatut(), [StatutAnnonce::VENDUE, StatutAnnonce::RETIREE], true)) {
            throw $this->regle('Cette annonce est terminée : la conversation est fermée.');
        }
        $contenu = self::texte($this->lireJson($request)['contenu'] ?? null);
        if (null === $contenu) {
            throw $this->regle('Écris un message.', 'contenu');
        }
        $message = $this->ecrire($conversation, $moi, $contenu);
        $this->em->flush();

        return $this->cree($this->presentateur->message($message, $moi));
    }

    // ---------------------------------------------------------------- Outils

    private function ecrire(Conversation $conversation, Utilisateur $moi, string $contenu): Message
    {
        if (mb_strlen($contenu) > 2000) {
            throw $this->regle('Ton message est trop long (2 000 caractères au maximum).', 'contenu');
        }
        $message = (new Message())->setExpediteur($moi)->setContenu($contenu);
        $conversation->addMessage($message);
        $this->em->persist($message);
        $this->em->flush();

        $annonce = $conversation->getAnnonce();
        $destinataire = $moi === $conversation->getAcheteur() ? $annonce->getVendeur() : $conversation->getAcheteur();
        $this->notifieur->notifier($destinataire, TypeNotification::NOUVEAU_MESSAGE, $moi, $this->donnees($annonce) + ['conversationId' => $conversation->getId()]);

        return $message;
    }

    private function maConversation(int $id, ConversationRepository $conversations, Utilisateur $moi): Conversation
    {
        $conversation = $conversations->find($id);
        if (null === $conversation || !\in_array($moi, [$conversation->getAcheteur(), $conversation->getAnnonce()->getVendeur()], true)) {
            throw $this->introuvable('Cette conversation est introuvable.');
        }

        return $conversation;
    }

    /**
     * @param array<string, mixed> $donnees
     */
    private function remplir(Annonce $annonce, array $donnees, bool $creation): void
    {
        if ($creation || \array_key_exists('prix', $donnees)) {
            $prix = $donnees['prix'] ?? null;
            $annonce->setPrix(is_numeric($prix) ? round((float) $prix, 2) : null);
        }
        if ($creation || \array_key_exists('etat', $donnees)) {
            $annonce->setEtat(\is_string($donnees['etat'] ?? null) ? EtatArticle::tryFrom($donnees['etat']) : null);
        }
    }

    private function visible(int $id, ?Utilisateur $visiteur): Annonce
    {
        $annonce = $this->annonces->find($id);
        if (null === $annonce || !$this->acces->voitAnnonce($visiteur, $annonce)) {
            throw $this->introuvable('Cette annonce est introuvable.');
        }

        return $annonce;
    }

    private function duVendeur(int $id, Utilisateur $moi): Annonce
    {
        $annonce = $this->visible($id, $moi);
        if ($annonce->getVendeur() !== $moi) {
            throw $this->interdit('Seul le vendeur peut faire cela.');
        }

        return $annonce;
    }

    /**
     * @return array<string, mixed>
     */
    private function donnees(Annonce $annonce): array
    {
        return ['annonceId' => $annonce->getId(), 'titre' => $annonce->getArticle()->getTitre()];
    }
}
