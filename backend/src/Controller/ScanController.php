<?php

namespace App\Controller;

use App\Api\Presentateur;
use App\Entity\TacheScan;
use App\Enum\FamilleCategorie;
use App\Message\AnalyserScan;
use App\Repository\CategorieRepository;
use App\Repository\TacheScanRepository;
use App\Service\CodeBarres\BaseInjoignableException;
use App\Service\CodeBarres\RechercheCodeBarres;
use App\Service\Ia\ReconnaissanceVetement;
use App\Service\Photo\PhotoInvalideException;
use App\Service\Photo\TraitementPhoto;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Component\HttpFoundation\File\UploadedFile;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Messenger\MessageBusInterface;
use Symfony\Component\RateLimiter\RateLimiterFactoryInterface;
use Symfony\Component\Routing\Attribute\Route;

/**
 * Section 3 du contrat : scan photo (analyse en arrière-plan) et recherche par code-barres.
 */
#[Route('/api')]
final class ScanController extends ApiController
{
    public function __construct(
        private readonly Presentateur $presentateur,
        private readonly EntityManagerInterface $em,
        private readonly TacheScanRepository $taches,
        private readonly TraitementPhoto $photos,
    ) {
    }

    /**
     * Lance un scan photo : répond tout de suite (202) avec le numéro de tâche, l'IA travaille dans le worker.
     */
    #[Route('/scans', name: 'api_scan_lancer', methods: ['POST'])]
    public function lancer(
        Request $request,
        MessageBusInterface $bus,
        ReconnaissanceVetement $reconnaissance,
        RateLimiterFactoryInterface $scanIaLimiter,
    ): JsonResponse {
        $moi = $this->moi();
        if ($moi->getAppartenances()->isEmpty()) {
            throw $this->regle('Crée d\'abord ton logement pour y ranger tes articles.');
        }
        $fichier = $request->files->get('photo');
        if (!$fichier instanceof UploadedFile) {
            throw $this->regle('Ajoute une photo de l\'article.', 'photo');
        }
        try {
            $chemin = $this->photos->enregistrer($fichier, 'scans');
        } catch (PhotoInvalideException $e) {
            throw $this->regle($e->getMessage(), 'photo');
        }

        $tache = new TacheScan($moi, $chemin);
        $this->em->persist($tache);
        if (!$reconnaissance->estDisponible()) {
            $tache->echouer('INDISPONIBLE');
        } elseif (!$scanIaLimiter->create('utilisateur-'.$moi->getId())->consume()->isAccepted()) {
            $tache->echouer('LIMITE');
        }
        $this->em->flush();

        if ($tache->getStatut()->value === 'EN_COURS') {
            $bus->dispatch(new AnalyserScan($tache->getId(), $moi->getLangue()));
        }

        return $this->json($this->tache($tache), Response::HTTP_ACCEPTED);
    }

    #[Route('/scans/{id}', name: 'api_scan_suivre', requirements: ['id' => '[0-9a-f-]{36}'], methods: ['GET'])]
    public function suivre(string $id, CategorieRepository $categories): JsonResponse
    {
        return $this->json($this->tache($this->maTache($id), $categories));
    }

    #[Route('/scans/{id}', name: 'api_scan_abandonner', requirements: ['id' => '[0-9a-f-]{36}'], methods: ['DELETE'])]
    public function abandonner(string $id): JsonResponse
    {
        $tache = $this->maTache($id);
        $this->photos->supprimer($tache->getCheminImage());
        $this->em->remove($tache);
        $this->em->flush();

        return $this->vide();
    }

    /**
     * Recherche un livre (ISBN) ou un vinyle (EAN) d'après son code-barres.
     */
    #[Route('/codes-barres/{code}', name: 'api_code_barres', methods: ['GET'])]
    public function codeBarres(string $code, RechercheCodeBarres $recherche, CategorieRepository $categories): JsonResponse
    {
        $normalise = RechercheCodeBarres::normaliser($code);
        if (\strlen($normalise) < 8 || \strlen($normalise) > 14) {
            throw $this->regle('Ce code-barres n\'est pas valide.', 'code');
        }
        try {
            $fiche = $recherche->rechercher($normalise);
        } catch (BaseInjoignableException $e) {
            return $this->json(['message' => $this->traduire($e->getMessage()), 'code' => $normalise], Response::HTTP_SERVICE_UNAVAILABLE);
        }
        if (null === $fiche) {
            return $this->json(
                ['message' => $this->traduire('Nous n\'avons pas trouvé cet article.'), 'code' => $normalise],
                Response::HTTP_NOT_FOUND,
            );
        }

        $categorie = $categories->pourFamille('VINYLE' === $fiche['type'] ? FamilleCategorie::VINYLE : FamilleCategorie::LIVRE, $fiche['categorie']);
        $fiche['categorie'] = null === $categorie ? null : $this->presentateur->categorie($categorie);

        return $this->json($fiche);
    }

    private function maTache(string $id): TacheScan
    {
        $tache = $this->taches->find($id);
        // Le numéro de tâche d'un autre ne révèle rien : 404
        if (null === $tache || $tache->getUtilisateur() !== $this->moi()) {
            throw $this->introuvable('Ce scan est introuvable.');
        }

        return $tache;
    }

    /**
     * @return array<string, mixed>
     */
    private function tache(TacheScan $tache, ?CategorieRepository $categories = null): array
    {
        $resultat = $tache->getResultat();
        $proposition = null;
        if ('TERMINE' === $tache->getStatut()->value && null !== $resultat) {
            $categorie = null === ($resultat['categorieId'] ?? null) || null === $categories ? null : $categories->find($resultat['categorieId']);
            $proposition = [
                'categorie' => null === $categorie ? null : $this->presentateur->categorie($categorie),
                'titre' => $resultat['titre'] ?? null,
                'details' => [
                    'marque' => $resultat['marque'] ?? null,
                    'couleur' => $resultat['couleur'] ?? null,
                    'matiere' => $resultat['matiere'] ?? null,
                ],
            ];
        }

        return [
            'id' => $tache->getId(),
            'statut' => $tache->getStatut()->value,
            'photo' => $tache->getCheminImage(),
            'proposition' => $proposition,
            'raison' => 'ECHEC' === $tache->getStatut()->value ? ($resultat['raison'] ?? 'SANS_REPONSE') : null,
            'createdAt' => $tache->getCreatedAt()->format(\DATE_ATOM),
        ];
    }
}
