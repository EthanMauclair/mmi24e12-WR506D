<?php

namespace App\Controller;

use App\Api\Pagination;
use App\Api\Presentateur;
use App\Entity\Article;
use App\Entity\Commentaire;
use App\Entity\Look;
use App\Entity\Utilisateur;
use App\Enum\ActionJournal;
use App\Enum\DomaineJournal;
use App\Enum\TypeNotification;
use App\Repository\ArticleRepository;
use App\Repository\CommentaireRepository;
use App\Repository\LookRepository;
use App\Service\Acces;
use App\Service\Journal;
use App\Service\Notifieur;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\Routing\Attribute\Route;

/**
 * Section 7 du contrat : commentaires sur un look publié ou un article de la Collection.
 * Écrire : un ami du propriétaire, ou un membre du logement de l'article.
 */
#[Route('/api')]
final class CommentaireController extends ApiController
{
    public function __construct(
        private readonly Presentateur $presentateur,
        private readonly EntityManagerInterface $em,
        private readonly CommentaireRepository $commentaires,
        private readonly Acces $acces,
    ) {
    }

    #[Route('/looks/{id}/commentaires', name: 'api_look_commentaires', requirements: ['id' => '\d+'], methods: ['GET'])]
    public function duLook(int $id, Request $request, LookRepository $looks): JsonResponse
    {
        $visiteur = $this->moiOuVisiteur();
        $look = $looks->find($id);
        if (null === $look || !$this->acces->voitLook($visiteur, $look)) {
            throw $this->introuvable('Ce look est introuvable.');
        }

        return $this->json($this->liste($look, $request, $visiteur) + ['peutCommenter' => $this->acces->peutCommenterLook($visiteur, $look)]);
    }

    #[Route('/articles/{id}/commentaires', name: 'api_article_commentaires', requirements: ['id' => '\d+'], methods: ['GET'])]
    public function deLArticle(int $id, Request $request, ArticleRepository $articles): JsonResponse
    {
        $visiteur = $this->moiOuVisiteur();
        $article = $articles->find($id);
        if (null === $article || !$this->acces->voitArticle($visiteur, $article)) {
            throw $this->introuvable('Cet article est introuvable.');
        }

        return $this->json($this->liste($article, $request, $visiteur) + ['peutCommenter' => $this->acces->peutCommenterArticle($visiteur, $article)]);
    }

    #[Route('/looks/{id}/commentaires', name: 'api_look_commenter', requirements: ['id' => '\d+'], methods: ['POST'])]
    public function commenterLook(int $id, Request $request, LookRepository $looks): JsonResponse
    {
        $moi = $this->moi();
        $look = $looks->find($id);
        if (null === $look || !$this->acces->voitLook($moi, $look)) {
            throw $this->introuvable('Ce look est introuvable.');
        }
        if (!$look->estPublie()) {
            throw $this->regle('Un brouillon ne peut pas être commenté.');
        }
        if (!$this->acces->peutCommenterLook($moi, $look)) {
            throw $this->interdit('Seuls les amis de l\'auteur peuvent commenter ce look.');
        }

        return $this->publier((new Commentaire())->setLook($look), $request, $moi);
    }

    #[Route('/articles/{id}/commentaires', name: 'api_article_commenter', requirements: ['id' => '\d+'], methods: ['POST'])]
    public function commenterArticle(int $id, Request $request, ArticleRepository $articles): JsonResponse
    {
        $moi = $this->moi();
        $article = $articles->find($id);
        if (null === $article || !$this->acces->voitArticle($moi, $article)) {
            throw $this->introuvable('Cet article est introuvable.');
        }
        if (!$article->estDansCollection()) {
            throw $this->regle('Un article en vente, prêté ou privé ne peut pas être commenté.');
        }
        if (!$this->acces->peutCommenterArticle($moi, $article)) {
            throw $this->interdit('Seuls les amis du propriétaire peuvent commenter cet article.');
        }

        return $this->publier((new Commentaire())->setArticle($article), $request, $moi);
    }

    /**
     * Supprimer : son auteur, le propriétaire du contenu commenté, ou l'administrateur.
     */
    #[Route('/commentaires/{id}', name: 'api_commentaire_supprimer', requirements: ['id' => '\d+'], methods: ['DELETE'])]
    public function supprimer(int $id, Journal $journal, Notifieur $notifieur): JsonResponse
    {
        $moi = $this->moi();
        $commentaire = $this->commentaires->find($id);
        if (null === $commentaire) {
            throw $this->introuvable('Ce commentaire est introuvable.');
        }
        $auteur = $commentaire->getAuteur();
        if ($moi !== $auteur && $moi !== $commentaire->getProprietaireCible()) {
            if (!$moi->estAdmin()) {
                throw $this->interdit('Tu ne peux pas supprimer ce commentaire.');
            }
            $journal->ecrire($moi, DomaineJournal::SIGNALEMENTS, ActionJournal::SUPPRIME, 'Commentaire de @'.$auteur->getPseudo().' : « '.mb_substr((string) $commentaire->getContenu(), 0, 120).' »');
            $notifieur->notifier($auteur, TypeNotification::CONTENU_SUPPRIME, null, ['type' => 'COMMENTAIRE', 'titre' => mb_substr((string) $commentaire->getContenu(), 0, 80)]);
        }
        $this->em->remove($commentaire);
        $this->em->flush();

        return $this->vide();
    }

    private function publier(Commentaire $commentaire, Request $request, Utilisateur $moi): JsonResponse
    {
        $commentaire->setAuteur($moi)->setContenu((string) self::texte($this->lireJson($request)['contenu'] ?? null));
        $this->valider($commentaire);
        $this->em->persist($commentaire);
        $this->em->flush();

        return $this->cree($this->presentateur->commentaire($commentaire, $moi));
    }

    /**
     * @return array<string, mixed>
     */
    private function liste(Article|Look $cible, Request $request, ?Utilisateur $visiteur): array
    {
        return Pagination::paginer(
            $this->commentaires->requeteDe($cible),
            self::page($request),
            fn (array $liste) => array_map(fn (Commentaire $c) => $this->presentateur->commentaire($c, $visiteur), $liste),
        );
    }
}
