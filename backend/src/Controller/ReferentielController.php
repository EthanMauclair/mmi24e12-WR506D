<?php

namespace App\Controller;

use App\Api\Presentateur;
use App\Repository\CategorieRepository;
use App\Repository\TypePieceRepository;
use App\Repository\TypeStockageRepository;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\Routing\Attribute\Route;

/**
 * Listes fixes : catégories (pour tous), types de pièces et de stockages (pour les membres).
 */
#[Route('/api')]
final class ReferentielController extends ApiController
{
    public function __construct(private readonly Presentateur $presentateur)
    {
    }

    #[Route('/categories', name: 'api_categories', methods: ['GET'])]
    public function categories(CategorieRepository $categories): JsonResponse
    {
        return $this->json(array_map($this->presentateur->categorie(...), $categories->findBy([], ['nom' => 'ASC'])));
    }

    #[Route('/types-pieces', name: 'api_types_pieces', methods: ['GET'])]
    public function typesPieces(TypePieceRepository $types): JsonResponse
    {
        return $this->json(array_map($this->presentateur->type(...), $types->findBy([], ['position' => 'ASC', 'nom' => 'ASC'])));
    }

    #[Route('/types-stockages', name: 'api_types_stockages', methods: ['GET'])]
    public function typesStockages(TypeStockageRepository $types): JsonResponse
    {
        return $this->json(array_map($this->presentateur->type(...), $types->findBy([], ['position' => 'ASC', 'nom' => 'ASC'])));
    }
}
