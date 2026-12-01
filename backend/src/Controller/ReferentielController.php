<?php

namespace App\Controller;

use App\Api\Presentateur;
use App\Repository\CategorieRepository;
use App\Repository\LogementRepository;
use App\Repository\TypePieceRepository;
use App\Repository\TypeStockageRepository;
use App\Repository\UtilisateurRepository;
use App\Service\Acces;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\Request;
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

    /**
     * Toutes les catégories ; ou seulement celles présentes dans un logement (?logement=), la Collection
     * d'un profil (?profil=) ou le marché (?marche=1), pour les puces de filtre.
     */
    #[Route('/categories', name: 'api_categories', methods: ['GET'])]
    public function categories(Request $request, CategorieRepository $categories, LogementRepository $logements, UtilisateurRepository $utilisateurs, Acces $acces): JsonResponse
    {
        $visiteur = $this->moiOuVisiteur();
        if (null !== ($logementId = self::entier($request->query->get('logement')))) {
            $logement = $logements->find($logementId);
            if (!$acces->estMembre($visiteur, $logement)) {
                throw $this->introuvable('Ce logement est introuvable.');
            }
            $liste = $categories->presentes(['logement' => $logementId]);
        } elseif (null !== ($pseudo = self::texte($request->query->get('profil')))) {
            $membre = $utilisateurs->parPseudo($pseudo);
            if (null === $membre || !$acces->voitContenu($visiteur, $membre)) {
                throw $this->introuvable('Ce profil est introuvable.');
            }
            $liste = $categories->presentes(['collection' => $membre->getId()]);
        } elseif ($request->query->getBoolean('marche')) {
            $liste = $categories->presentes(['marche' => true]);
        } else {
            $liste = $categories->findBy([], ['nom' => 'ASC']);
        }

        return $this->json(array_map($this->presentateur->categorie(...), $liste));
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
