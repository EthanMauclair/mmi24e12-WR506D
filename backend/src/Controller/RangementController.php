<?php

namespace App\Controller;

use App\Api\Pagination;
use App\Api\Presentateur;
use App\Entity\Piece;
use App\Entity\Stockage;
use App\Entity\Utilisateur;
use App\Repository\ArticleRepository;
use App\Repository\PieceRepository;
use App\Repository\StockageRepository;
use App\Repository\TypePieceRepository;
use App\Repository\TypeStockageRepository;
use App\Service\Acces;
use App\Service\Look\CoherenceLooks;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\Routing\Attribute\Route;

/**
 * Section 2 du contrat : pièces et stockages d'un logement, et leurs articles.
 * Tout est réservé aux membres du logement (404 sinon) ; les modifications aux adultes (403 sinon).
 */
#[Route('/api')]
final class RangementController extends ApiController
{
    public function __construct(
        private readonly Presentateur $presentateur,
        private readonly EntityManagerInterface $em,
        private readonly ArticleRepository $articles,
        private readonly Acces $acces,
    ) {
    }

    #[Route('/pieces/{id}', name: 'api_piece', requirements: ['id' => '\d+'], methods: ['GET'])]
    public function piece(int $id, PieceRepository $pieces): JsonResponse
    {
        $piece = $this->maPiece($id, $pieces);

        return $this->json($this->presenterPiece($piece));
    }

    #[Route('/pieces/{id}', name: 'api_piece_modifier', requirements: ['id' => '\d+'], methods: ['PATCH'])]
    public function modifierPiece(int $id, Request $request, PieceRepository $pieces, TypePieceRepository $types): JsonResponse
    {
        $piece = $this->maPiece($id, $pieces, adulte: true);
        $donnees = $this->lireJson($request);
        if (\array_key_exists('typeId', $donnees)) {
            $type = null === ($typeId = self::entier($donnees['typeId'])) ? null : $types->find($typeId);
            if (null === $type) {
                throw $this->regle('Choisis un type de pièce.', 'typeId');
            }
            $piece->setType($type);
        }
        if (\array_key_exists('nom', $donnees)) {
            $piece->setNom(self::texte($donnees['nom']));
        }
        $this->valider($piece);
        $this->em->flush();

        return $this->json($this->presenterPiece($piece));
    }

    /**
     * Supprimer une pièce emporte ses stockages et ses articles.
     */
    #[Route('/pieces/{id}', name: 'api_piece_supprimer', requirements: ['id' => '\d+'], methods: ['DELETE'])]
    public function supprimerPiece(int $id, PieceRepository $pieces, CoherenceLooks $coherence): JsonResponse
    {
        $piece = $this->maPiece($id, $pieces, adulte: true);
        foreach ($this->articles->findBy(['piece' => $piece]) as $article) {
            $coherence->articleSupprime($article);
        }
        $piece->getLogement()->getPieces()->removeElement($piece);
        $this->em->remove($piece);
        $this->em->flush();

        return $this->vide();
    }

    #[Route('/pieces/{id}/stockages', name: 'api_piece_stockage_creer', requirements: ['id' => '\d+'], methods: ['POST'])]
    public function creerStockage(int $id, Request $request, PieceRepository $pieces, TypeStockageRepository $types): JsonResponse
    {
        $piece = $this->maPiece($id, $pieces, adulte: true);
        $donnees = $this->lireJson($request);
        $type = null === ($typeId = self::entier($donnees['typeId'] ?? null)) ? null : $types->find($typeId);
        if (null === $type) {
            throw $this->regle('Choisis un type de stockage.', 'typeId');
        }
        $stockage = (new Stockage())->setType($type)->setNom(self::texte($donnees['nom'] ?? null));
        $piece->addStockage($stockage);
        $this->valider($stockage);
        $this->em->persist($stockage);
        $this->em->flush();

        return $this->cree($this->presentateur->stockage($stockage));
    }

    #[Route('/pieces/{id}/articles', name: 'api_piece_articles', requirements: ['id' => '\d+'], methods: ['GET'])]
    public function articlesDeLaPiece(int $id, Request $request, PieceRepository $pieces): JsonResponse
    {
        return $this->json($this->listeArticles($this->maPiece($id, $pieces), $request));
    }

    #[Route('/stockages/{id}', name: 'api_stockage', requirements: ['id' => '\d+'], methods: ['GET'])]
    public function stockage(int $id, StockageRepository $stockages): JsonResponse
    {
        return $this->json($this->presenterStockage($this->monStockage($id, $stockages)));
    }

    #[Route('/stockages/{id}', name: 'api_stockage_modifier', requirements: ['id' => '\d+'], methods: ['PATCH'])]
    public function modifierStockage(int $id, Request $request, StockageRepository $stockages, TypeStockageRepository $types): JsonResponse
    {
        $stockage = $this->monStockage($id, $stockages, adulte: true);
        $donnees = $this->lireJson($request);
        if (\array_key_exists('typeId', $donnees)) {
            $type = null === ($typeId = self::entier($donnees['typeId'])) ? null : $types->find($typeId);
            if (null === $type) {
                throw $this->regle('Choisis un type de stockage.', 'typeId');
            }
            $stockage->setType($type);
        }
        if (\array_key_exists('nom', $donnees)) {
            $stockage->setNom(self::texte($donnees['nom']));
        }
        $this->valider($stockage);
        $this->em->flush();

        return $this->json($this->presenterStockage($stockage));
    }

    /**
     * Supprimer un stockage laisse ses articles dans la pièce (ON DELETE SET NULL).
     */
    #[Route('/stockages/{id}', name: 'api_stockage_supprimer', requirements: ['id' => '\d+'], methods: ['DELETE'])]
    public function supprimerStockage(int $id, StockageRepository $stockages): JsonResponse
    {
        $stockage = $this->monStockage($id, $stockages, adulte: true);
        $stockage->getPiece()->getStockages()->removeElement($stockage);
        $this->em->remove($stockage);
        $this->em->flush();

        return $this->vide();
    }

    #[Route('/stockages/{id}/articles', name: 'api_stockage_articles', requirements: ['id' => '\d+'], methods: ['GET'])]
    public function articlesDuStockage(int $id, Request $request, StockageRepository $stockages): JsonResponse
    {
        return $this->json($this->listeArticles($this->monStockage($id, $stockages), $request));
    }

    // ---------------------------------------------------------------- Outils

    /**
     * @return array<string, mixed>
     */
    private function listeArticles(Piece|Stockage $lieu, Request $request): array
    {
        $moi = $this->moi();
        $liste = Pagination::paginer(
            $this->articles->requeteRangement($lieu, self::entier($request->query->get('categorie'))),
            self::page($request),
            fn (array $articles) => $this->presentateur->articles($articles, $moi),
        );

        return $liste + ['pretesMasques' => $this->articles->compterPretes($lieu)];
    }

    /**
     * @return array<string, mixed>
     */
    private function presenterPiece(Piece $piece): array
    {
        $compteurs = $this->articles->compteurs($piece->getLogement());

        return $this->presentateur->piece($piece, $compteurs) + [
            'logement' => ['id' => $piece->getLogement()->getId(), 'nom' => $piece->getLogement()->getNom()],
            'estAdulte' => $piece->getLogement()->estAdulte($this->moi()),
        ];
    }

    /**
     * @return array<string, mixed>
     */
    private function presenterStockage(Stockage $stockage): array
    {
        $compteurs = $this->articles->compteurs($stockage->getPiece()->getLogement());
        $piece = $stockage->getPiece();

        return $this->presentateur->stockage($stockage, $compteurs['stockages'][$stockage->getId()] ?? 0) + [
            'piece' => ['id' => $piece->getId(), 'nom' => $this->presentateur->piece($piece)['nom']],
            'logement' => ['id' => $piece->getLogement()->getId(), 'nom' => $piece->getLogement()->getNom()],
            'estAdulte' => $piece->getLogement()->estAdulte($this->moi()),
        ];
    }

    private function maPiece(int $id, PieceRepository $pieces, bool $adulte = false): Piece
    {
        $piece = $pieces->find($id);
        $this->verifierMembre($piece?->getLogement(), $adulte, 'Cette pièce est introuvable.');

        return $piece;
    }

    private function monStockage(int $id, StockageRepository $stockages, bool $adulte = false): Stockage
    {
        $stockage = $stockages->find($id);
        $this->verifierMembre($stockage?->getPiece()->getLogement(), $adulte, 'Ce stockage est introuvable.');

        return $stockage;
    }

    private function verifierMembre(?\App\Entity\Logement $logement, bool $adulte, string $introuvable): void
    {
        $moi = $this->moi();
        if (!$this->acces->estMembre($moi, $logement)) {
            throw $this->introuvable($introuvable);
        }
        if ($adulte && !$logement->estAdulte($moi)) {
            throw $this->interdit('Seul un membre adulte du logement peut faire cela.');
        }
    }
}
