<?php

namespace App\Controller;

use App\Api\Presentateur;
use App\Entity\Article;
use App\Entity\PhotoArticle;
use App\Entity\Utilisateur;
use App\Enum\ModeAjout;
use App\Enum\StatutArticle;
use App\Enum\StatutScan;
use App\Repository\AnnonceRepository;
use App\Repository\ArticleRepository;
use App\Repository\PieceRepository;
use App\Repository\PretRepository;
use App\Repository\StockageRepository;
use App\Repository\TacheScanRepository;
use App\Service\Acces;
use App\Service\Article\GestionArticle;
use App\Service\Look\CoherenceLooks;
use App\Service\Photo\PhotoInvalideException;
use App\Service\Photo\TraitementPhoto;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Component\HttpFoundation\File\UploadedFile;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\Routing\Attribute\Route;

/**
 * Section 3 du contrat : articles. Seul le propriétaire modifie, déplace ou supprime son article
 * (un adulte du logement peut aussi supprimer celui d'un mineur).
 */
#[Route('/api/articles')]
final class ArticleController extends ApiController
{
    private const PHOTOS_MAX = 6;

    public function __construct(
        private readonly Presentateur $presentateur,
        private readonly EntityManagerInterface $em,
        private readonly ArticleRepository $articles,
        private readonly Acces $acces,
        private readonly GestionArticle $gestion,
        private readonly TraitementPhoto $photos,
    ) {
    }

    /**
     * Valide un article : depuis un scan photo (scanId), un code-barres (couverture) ou une saisie manuelle.
     * Je deviens son propriétaire ; la pièce est obligatoire, le stockage facultatif.
     */
    #[Route('', name: 'api_article_creer', methods: ['POST'])]
    public function creer(Request $request, PieceRepository $pieces, StockageRepository $stockages, TacheScanRepository $taches, AnnonceRepository $annonces, PretRepository $prets): JsonResponse
    {
        $moi = $this->moi();
        $donnees = $this->lireJson($request);
        $article = (new Article())->setProprietaire($moi);
        $this->placer($article, $donnees, $pieces, $stockages, $moi);
        $this->gestion->appliquer($article, $donnees, creation: true);

        // Photo : celle du scan, ou la couverture trouvée par code-barres
        $tache = null;
        if (null !== ($scanId = self::texte($donnees['scanId'] ?? null))) {
            $tache = $taches->find($scanId);
            if (null === $tache || $tache->getUtilisateur() !== $moi) {
                throw $this->regle('Ce scan n\'est plus disponible : reprends la photo.', 'scanId');
            }
            $article->setModeAjout(ModeAjout::SCAN_IMAGE);
            if ($this->photos->existe($tache->getCheminImage())) {
                $article->addPhoto((new PhotoArticle())->setChemin($this->photos->copier($tache->getCheminImage(), 'articles'))->setEstImageScan(true));
            }
        } elseif (null !== ($couverture = self::texte($donnees['couverture'] ?? null))) {
            if (!str_starts_with($couverture, 'https://') || mb_strlen($couverture) > 255) {
                throw $this->regle('Cette image de couverture n\'est pas valide.', 'couverture');
            }
            $article->setModeAjout(ModeAjout::SCAN_CODE_BARRES);
            $article->addPhoto((new PhotoArticle())->setChemin($couverture));
        } elseif ('SCAN_CODE_BARRES' === ($donnees['modeAjout'] ?? null)) {
            $article->setModeAjout(ModeAjout::SCAN_CODE_BARRES);
        }

        $this->valider($article);
        if (null !== $tache) {
            $this->photos->supprimer($tache->getCheminImage());
            $this->em->remove($tache);
        }
        $this->gestion->enregistrerNouveau($article);

        return $this->cree($this->fiche($article, $moi, $annonces, $prets));
    }

    #[Route('/{id}', name: 'api_article', requirements: ['id' => '\d+'], methods: ['GET'])]
    public function detail(int $id, AnnonceRepository $annonces, PretRepository $prets): JsonResponse
    {
        $visiteur = $this->moiOuVisiteur();

        return $this->json($this->fiche($this->visible($id, $visiteur), $visiteur, $annonces, $prets));
    }

    #[Route('/{id}', name: 'api_article_modifier', requirements: ['id' => '\d+'], methods: ['PATCH'])]
    public function modifier(int $id, Request $request, AnnonceRepository $annonces, PretRepository $prets): JsonResponse
    {
        $moi = $this->moi();
        $article = $this->aMoi($id, $moi);
        $this->gestion->appliquer($article, $this->lireJson($request), creation: false);
        $this->valider($article);
        $this->em->flush();
        $this->presentateur->oublierDetails();

        return $this->json($this->fiche($article, $moi, $annonces, $prets));
    }

    /**
     * Déplacer : nouvelle pièce (de n'importe lequel de mes logements), stockage facultatif.
     */
    #[Route('/{id}/emplacement', name: 'api_article_deplacer', requirements: ['id' => '\d+'], methods: ['PUT'])]
    public function deplacer(int $id, Request $request, PieceRepository $pieces, StockageRepository $stockages, AnnonceRepository $annonces, PretRepository $prets): JsonResponse
    {
        $moi = $this->moi();
        $article = $this->aMoi($id, $moi);
        $this->placer($article, $this->lireJson($request), $pieces, $stockages, $moi);
        $this->valider($article);
        $this->em->flush();

        return $this->json($this->fiche($article, $moi, $annonces, $prets));
    }

    #[Route('/{id}', name: 'api_article_supprimer', requirements: ['id' => '\d+'], methods: ['DELETE'])]
    public function supprimer(int $id, CoherenceLooks $coherence): JsonResponse
    {
        $moi = $this->moi();
        $article = $this->visible($id, $moi);
        if (!$this->peutSupprimer($article, $moi)) {
            throw $this->interdit('Seul le propriétaire peut supprimer cet article.');
        }
        if (StatutArticle::PRETE === $article->getStatut()) {
            throw $this->regle('Cet article est prêté : marque-le comme rendu avant de le supprimer.');
        }
        if (StatutArticle::EN_VENTE === $article->getStatut()) {
            throw $this->regle('Cet article est en vente : retire-le de la vente avant de le supprimer.');
        }
        $chemins = array_map(static fn ($photo) => $photo->getChemin(), $article->getPhotos()->getValues());
        $coherence->articleSupprime($article);
        $this->em->remove($article);
        $this->em->flush();
        foreach ($chemins as $chemin) {
            $this->photos->supprimer($chemin);
        }

        return $this->vide();
    }

    #[Route('/{id}/photos', name: 'api_article_photo_ajouter', requirements: ['id' => '\d+'], methods: ['POST'])]
    public function ajouterPhoto(int $id, Request $request, AnnonceRepository $annonces, PretRepository $prets): JsonResponse
    {
        $moi = $this->moi();
        $article = $this->aMoi($id, $moi);
        if ($article->getPhotos()->count() >= self::PHOTOS_MAX) {
            throw $this->regle('Un article a au maximum 6 photos.', 'photo');
        }
        $fichier = $request->files->get('photo');
        if (!$fichier instanceof UploadedFile) {
            throw $this->regle('Choisis une photo.', 'photo');
        }
        try {
            $chemin = $this->photos->enregistrer($fichier, 'articles');
        } catch (PhotoInvalideException $e) {
            throw $this->regle($e->getMessage(), 'photo');
        }
        $article->addPhoto((new PhotoArticle())->setChemin($chemin));
        $this->em->flush();

        return $this->cree($this->fiche($article, $moi, $annonces, $prets));
    }

    #[Route('/{id}/photos/{photoId}', name: 'api_article_photo_supprimer', requirements: ['id' => '\d+', 'photoId' => '\d+'], methods: ['DELETE'])]
    public function supprimerPhoto(int $id, int $photoId): JsonResponse
    {
        $article = $this->aMoi($id, $this->moi());
        foreach ($article->getPhotos() as $photo) {
            if ($photo->getId() === $photoId) {
                $article->removePhoto($photo);
                $this->em->flush();
                $this->photos->supprimer($photo->getChemin());

                return $this->vide();
            }
        }
        throw $this->introuvable('Cette photo est introuvable.');
    }

    // ---------------------------------------------------------------- Outils

    /**
     * Range l'article dans une pièce d'un logement dont je suis membre (404 sinon), et un stockage de cette pièce.
     *
     * @param array<string, mixed> $donnees
     */
    private function placer(Article $article, array $donnees, PieceRepository $pieces, StockageRepository $stockages, Utilisateur $moi): void
    {
        $pieceId = self::entier($donnees['pieceId'] ?? null);
        if (null === $pieceId) {
            throw $this->regle('Choisis une pièce.', 'pieceId');
        }
        $piece = $pieces->find($pieceId);
        if (null === $piece || !$this->acces->estMembre($moi, $piece->getLogement())) {
            throw $this->introuvable('Cette pièce est introuvable.');
        }
        $stockage = null;
        if (null !== ($stockageId = self::entier($donnees['stockageId'] ?? null))) {
            $stockage = $stockages->find($stockageId);
            if (null === $stockage || $stockage->getPiece() !== $piece) {
                throw $this->regle('Ce stockage n\'est pas dans cette pièce.', 'stockageId');
            }
        }
        $article->ranger($piece, $stockage);
    }

    /**
     * Article que je peux voir (404 sinon).
     */
    private function visible(int $id, ?Utilisateur $visiteur): Article
    {
        $article = $this->articles->find($id);
        if (null === $article || !$this->acces->voitArticle($visiteur, $article)) {
            throw $this->introuvable('Cet article est introuvable.');
        }

        return $article;
    }

    /**
     * Article que je vois et dont je suis propriétaire (403 si je le vois sans en être propriétaire).
     */
    private function aMoi(int $id, Utilisateur $moi): Article
    {
        $article = $this->visible($id, $moi);
        if ($article->getProprietaire() !== $moi) {
            throw $this->interdit('Seul le propriétaire peut modifier, déplacer, prêter ou supprimer cet article.');
        }

        return $article;
    }

    private function peutSupprimer(Article $article, Utilisateur $moi): bool
    {
        return $article->getProprietaire() === $moi
            || ($article->getProprietaire()->estMineur() && $article->getLogement()->estAdulte($moi));
    }

    /**
     * @return array<string, mixed>
     */
    private function fiche(Article $article, ?Utilisateur $visiteur, AnnonceRepository $annonces, PretRepository $prets): array
    {
        $proprio = null !== $visiteur && $visiteur === $article->getProprietaire() && !$visiteur->estEnLectureSeule();
        $statut = $article->getStatut();
        $annonce = StatutArticle::EN_VENTE === $statut ? $annonces->active($article) : null;
        $droits = [
            'peutModifier' => $proprio,
            'peutDeplacer' => $proprio,
            'peutPreter' => $proprio && StatutArticle::RANGE === $statut,
            'peutVendre' => $proprio && StatutArticle::RANGE === $statut && !$visiteur->estMineur(),
            'peutRetirerVente' => $proprio && StatutArticle::EN_VENTE === $statut,
            'peutRendre' => $proprio && StatutArticle::PRETE === $statut,
            'peutSupprimer' => null !== $visiteur && !$visiteur->estEnLectureSeule() && $this->peutSupprimer($article, $visiteur)
                && \in_array($statut, [StatutArticle::RANGE], true),
            'peutCommenter' => $this->acces->peutCommenterArticle($visiteur, $article),
            'commentairesVisibles' => $article->estDansCollection(),
        ];

        return $this->presentateur->articleDetail($article, $visiteur, $droits, $annonce, StatutArticle::PRETE === $statut ? $prets->findEnCours($article) : null);
    }
}
