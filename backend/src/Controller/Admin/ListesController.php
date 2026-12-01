<?php

namespace App\Controller\Admin;

use App\Api\Presentateur;
use App\Controller\ApiController;
use App\Entity\Categorie;
use App\Entity\TypePiece;
use App\Entity\TypeStockage;
use App\Enum\ActionJournal;
use App\Enum\Climat;
use App\Enum\DomaineJournal;
use App\Enum\FamilleCategorie;
use App\Enum\ZoneTenue;
use App\Repository\CategorieRepository;
use App\Repository\TypePieceRepository;
use App\Repository\TypeStockageRepository;
use App\Service\Journal;
use Doctrine\DBAL\Connection;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\Routing\Attribute\Route;

/**
 * Section 8 du contrat : listes fixes (catégories, types de pièces, types de stockages).
 * Une valeur encore utilisée ne peut pas être supprimée (422, et le refus est inscrit au journal).
 */
#[Route('/api/admin')]
final class ListesController extends ApiController
{
    public function __construct(
        private readonly Presentateur $presentateur,
        private readonly EntityManagerInterface $em,
        private readonly Journal $journal,
        private readonly Connection $connexion,
    ) {
    }

    // ---------------------------------------------------------------- Catégories

    #[Route('/categories', name: 'api_admin_categories', methods: ['GET'])]
    public function categories(CategorieRepository $categories): JsonResponse
    {
        $compteurs = $categories->compterArticles();

        return $this->json(array_map(
            fn (Categorie $c) => $this->presentateur->categorie($c) + ['nomFrancais' => $c->getNom(), 'nbArticles' => $compteurs[$c->getId()] ?? 0],
            $categories->findBy([], ['nom' => 'ASC']),
        ));
    }

    #[Route('/categories', name: 'api_admin_categorie_creer', methods: ['POST'])]
    public function creerCategorie(Request $request): JsonResponse
    {
        $categorie = $this->remplirCategorie(new Categorie(), $this->lireJson($request));
        $this->valider($categorie);
        $this->em->persist($categorie);
        $this->journal->ecrire($this->moi(), DomaineJournal::LISTES, ActionJournal::AJOUTE, 'Catégorie « '.$categorie->getNom().' »');
        $this->em->flush();

        return $this->cree($this->presentateur->categorie($categorie) + ['nomFrancais' => $categorie->getNom(), 'nbArticles' => 0]);
    }

    #[Route('/categories/{id}', name: 'api_admin_categorie_modifier', requirements: ['id' => '\d+'], methods: ['PATCH'])]
    public function modifierCategorie(int $id, Request $request, CategorieRepository $categories): JsonResponse
    {
        $categorie = $categories->find($id) ?? throw $this->introuvable('Cette catégorie est introuvable.');
        $this->remplirCategorie($categorie, $this->lireJson($request));
        $this->valider($categorie);
        $this->journal->ecrire($this->moi(), DomaineJournal::LISTES, ActionJournal::MODIFIE, 'Catégorie « '.$categorie->getNom().' »');
        $this->em->flush();

        return $this->json($this->presentateur->categorie($categorie) + ['nomFrancais' => $categorie->getNom(), 'nbArticles' => $categories->compterArticles()[$id] ?? 0]);
    }

    #[Route('/categories/{id}', name: 'api_admin_categorie_supprimer', requirements: ['id' => '\d+'], methods: ['DELETE'])]
    public function supprimerCategorie(int $id, CategorieRepository $categories): JsonResponse
    {
        $categorie = $categories->find($id) ?? throw $this->introuvable('Cette catégorie est introuvable.');
        $utilisations = $categories->compterArticles()[$id] ?? 0;
        $this->supprimer($categorie, 'Catégorie « '.$categorie->getNom().' »', $utilisations,
            'Suppression impossible : la catégorie « %nom% » est encore utilisée par %nombre% article(s). Déplace ou supprime ces articles d\'abord.');

        return $this->vide();
    }

    // ---------------------------------------------------------------- Types de pièces et de stockages

    #[Route('/types-pieces', name: 'api_admin_types_pieces', methods: ['GET'])]
    public function typesPieces(TypePieceRepository $types): JsonResponse
    {
        $compteurs = $this->compter('SELECT p.type_id AS id, COUNT(DISTINCT p.logement_id) AS n FROM piece p GROUP BY p.type_id');

        return $this->json(array_map(
            fn (TypePiece $t) => $this->presentateur->type($t) + ['nomFrancais' => $t->getNom(), 'nbLogements' => $compteurs[$t->getId()] ?? 0],
            $types->findBy([], ['position' => 'ASC', 'nom' => 'ASC']),
        ));
    }

    #[Route('/types-pieces', name: 'api_admin_type_piece_creer', methods: ['POST'])]
    public function creerTypePiece(Request $request): JsonResponse
    {
        return $this->creerType(new TypePiece(), $request, 'Type de pièce');
    }

    #[Route('/types-pieces/{id}', name: 'api_admin_type_piece_modifier', requirements: ['id' => '\d+'], methods: ['PATCH'])]
    public function modifierTypePiece(int $id, Request $request, TypePieceRepository $types): JsonResponse
    {
        return $this->modifierType($types->find($id) ?? throw $this->introuvable(), $request, 'Type de pièce');
    }

    #[Route('/types-pieces/{id}', name: 'api_admin_type_piece_supprimer', requirements: ['id' => '\d+'], methods: ['DELETE'])]
    public function supprimerTypePiece(int $id, TypePieceRepository $types): JsonResponse
    {
        $type = $types->find($id) ?? throw $this->introuvable();
        $this->supprimer($type, 'Type de pièce « '.$type->getNom().' »', $this->compter('SELECT type_id AS id, COUNT(*) AS n FROM piece GROUP BY type_id')[$id] ?? 0,
            'Suppression impossible : le type « %nom% » est encore utilisé par %nombre% pièce(s).');

        return $this->vide();
    }

    #[Route('/types-stockages', name: 'api_admin_types_stockages', methods: ['GET'])]
    public function typesStockages(TypeStockageRepository $types): JsonResponse
    {
        $compteurs = $this->compter('SELECT type_id AS id, COUNT(*) AS n FROM stockage GROUP BY type_id');

        return $this->json(array_map(
            fn (TypeStockage $t) => $this->presentateur->type($t) + ['nomFrancais' => $t->getNom(), 'nbStockages' => $compteurs[$t->getId()] ?? 0],
            $types->findBy([], ['position' => 'ASC', 'nom' => 'ASC']),
        ));
    }

    #[Route('/types-stockages', name: 'api_admin_type_stockage_creer', methods: ['POST'])]
    public function creerTypeStockage(Request $request): JsonResponse
    {
        return $this->creerType(new TypeStockage(), $request, 'Type de stockage');
    }

    #[Route('/types-stockages/{id}', name: 'api_admin_type_stockage_modifier', requirements: ['id' => '\d+'], methods: ['PATCH'])]
    public function modifierTypeStockage(int $id, Request $request, TypeStockageRepository $types): JsonResponse
    {
        return $this->modifierType($types->find($id) ?? throw $this->introuvable(), $request, 'Type de stockage');
    }

    #[Route('/types-stockages/{id}', name: 'api_admin_type_stockage_supprimer', requirements: ['id' => '\d+'], methods: ['DELETE'])]
    public function supprimerTypeStockage(int $id, TypeStockageRepository $types): JsonResponse
    {
        $type = $types->find($id) ?? throw $this->introuvable();
        $this->supprimer($type, 'Type de stockage « '.$type->getNom().' »', $this->compter('SELECT type_id AS id, COUNT(*) AS n FROM stockage GROUP BY type_id')[$id] ?? 0,
            'Suppression impossible : le type « %nom% » est encore utilisé par %nombre% stockage(s).');

        return $this->vide();
    }

    // ---------------------------------------------------------------- Outils

    /**
     * @param array<string, mixed> $donnees
     */
    private function remplirCategorie(Categorie $categorie, array $donnees): Categorie
    {
        if (null === $categorie->getId() || \array_key_exists('nom', $donnees)) {
            $categorie->setNom((string) self::texte($donnees['nom'] ?? null));
        }
        if (null === $categorie->getId() || \array_key_exists('famille', $donnees)) {
            $categorie->setFamille(FamilleCategorie::tryFrom((string) ($donnees['famille'] ?? '')));
        }
        if (\array_key_exists('zoneTenue', $donnees)) {
            $categorie->setZoneTenue(ZoneTenue::tryFrom((string) $donnees['zoneTenue']));
        }
        if (\array_key_exists('climat', $donnees)) {
            $categorie->setClimat(Climat::tryFrom((string) $donnees['climat']) ?? Climat::TOUS);
        }
        // Seuls les vêtements et les accessoires ont une zone de tenue
        if (!$categorie->estPortable()) {
            $categorie->setZoneTenue(null);
        }

        return $categorie;
    }

    private function creerType(TypePiece|TypeStockage $type, Request $request, string $libelle): JsonResponse
    {
        $type->setNom((string) self::texte($this->lireJson($request)['nom'] ?? null));
        $this->valider($type);
        $this->em->persist($type);
        $this->journal->ecrire($this->moi(), DomaineJournal::LISTES, ActionJournal::AJOUTE, $libelle.' « '.$type->getNom().' »');
        $this->em->flush();

        return $this->cree($this->presentateur->type($type) + ['nomFrancais' => $type->getNom()]);
    }

    private function modifierType(TypePiece|TypeStockage $type, Request $request, string $libelle): JsonResponse
    {
        $type->setNom((string) self::texte($this->lireJson($request)['nom'] ?? null));
        $this->valider($type);
        $this->journal->ecrire($this->moi(), DomaineJournal::LISTES, ActionJournal::MODIFIE, $libelle.' « '.$type->getNom().' »');
        $this->em->flush();

        return $this->json($this->presentateur->type($type) + ['nomFrancais' => $type->getNom()]);
    }

    /**
     * Supprime une valeur de liste, ou refuse (422) si elle est encore utilisée : le refus est aussi journalisé.
     */
    private function supprimer(Categorie|TypePiece|TypeStockage $valeur, string $cible, int $utilisations, string $messageRefus): void
    {
        $admin = $this->moi();
        if ($utilisations > 0) {
            $this->journal->ecrire($admin, DomaineJournal::LISTES, ActionJournal::REFUSE, 'Suppression de '.lcfirst($cible).' (encore utilisée)');
            $this->em->flush();
            throw $this->regle($messageRefus, null, ['%nom%' => (string) $valeur->getNom(), '%nombre%' => $utilisations]);
        }
        $this->journal->ecrire($admin, DomaineJournal::LISTES, ActionJournal::SUPPRIME, $cible);
        $this->em->remove($valeur);
        $this->em->flush();
    }

    /**
     * @return array<int, int>
     */
    private function compter(string $sql): array
    {
        $resultat = [];
        foreach ($this->connexion->fetchAllAssociative($sql) as $ligne) {
            $resultat[(int) $ligne['id']] = (int) $ligne['n'];
        }

        return $resultat;
    }
}
