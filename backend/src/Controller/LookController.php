<?php

namespace App\Controller;

use App\Api\Pagination;
use App\Api\Presentateur;
use App\Entity\LikeLook;
use App\Entity\Look;
use App\Entity\Utilisateur;
use App\Enum\ActionJournal;
use App\Enum\DomaineJournal;
use App\Enum\StatutLook;
use App\Enum\TypeNotification;
use App\Enum\TypeVue;
use App\Repository\ArticleRepository;
use App\Repository\LikeLookRepository;
use App\Repository\LookRepository;
use App\Service\Acces;
use App\Service\Journal;
use App\Service\Look\CoherenceLooks;
use App\Service\Look\GenerateurLook;
use App\Service\Meteo\Meteo;
use App\Service\Meteo\MeteoIndisponibleException;
use App\Service\Meteo\ServiceMeteo;
use App\Service\Notifieur;
use App\Service\Statistiques\CompteurVues;
use App\Service\Traduction\Referentiels;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;

/**
 * Section 6 du contrat : météo, générateur, looks en brouillon ou publiés, j'aime.
 */
#[Route('/api')]
final class LookController extends ApiController
{
    public function __construct(
        private readonly Presentateur $presentateur,
        private readonly EntityManagerInterface $em,
        private readonly LookRepository $looks,
        private readonly Acces $acces,
        private readonly ServiceMeteo $meteo,
        private readonly Referentiels $referentiels,
    ) {
    }

    /**
     * Météo du jour à une ville saisie, ou à la position du navigateur. La ville est mémorisée sur le compte.
     */
    #[Route('/meteo', name: 'api_meteo', methods: ['GET'])]
    public function meteo(Request $request): JsonResponse
    {
        $moi = $this->moi();
        try {
            [$ville, $meteo] = $this->meteoDemandee($request, $moi);
        } catch (MeteoIndisponibleException) {
            return $this->json(['message' => $this->traduire('Impossible de récupérer la météo.')], Response::HTTP_SERVICE_UNAVAILABLE);
        }
        if (null === $meteo) {
            return $this->json(['message' => $this->traduire('Impossible de récupérer la météo.'), 'ville' => $ville], Response::HTTP_SERVICE_UNAVAILABLE);
        }

        return $this->json($this->presenterMeteo($ville, $meteo));
    }

    /**
     * Propose un look ; sans météo (service indisponible), il est proposé quand même et la réponse le signale.
     */
    #[Route('/looks/proposition', name: 'api_look_proposition', methods: ['GET'])]
    public function proposition(Request $request, GenerateurLook $generateur): JsonResponse
    {
        $moi = $this->moi();
        if ($moi->getAppartenances()->isEmpty()) {
            throw $this->regle('Pas assez d\'articles pour composer un look.');
        }
        try {
            [$ville, $meteo] = $this->meteoDemandee($request, $moi);
        } catch (MeteoIndisponibleException) {
            [$ville, $meteo] = [$moi->getVille(), null];
        }

        $articles = $generateur->generer($moi, $meteo);
        if (null === $articles) {
            throw $this->regle('Pas assez d\'articles pour composer un look. Il faut au moins un haut et un bas rangés dans ton logement.');
        }

        return $this->json([
            'ville' => $ville,
            'meteo' => null === $meteo ? null : $this->presenterMeteo($ville, $meteo),
            'meteoIndisponible' => null === $meteo,
            'articles' => $this->presentateur->articles($articles, $moi),
        ]);
    }

    #[Route('/looks', name: 'api_look_creer', methods: ['POST'])]
    public function creer(Request $request, ArticleRepository $articles): JsonResponse
    {
        $moi = $this->moi();
        $donnees = $this->lireJson($request);
        $look = (new Look())->setCreateur($moi)->setTitre(self::texte($donnees['titre'] ?? null) ?? $this->referentiels->libelle('Mon look'));
        foreach (\is_array($donnees['articleIds'] ?? null) ? $donnees['articleIds'] : [] as $articleId) {
            $article = is_numeric($articleId) ? $articles->find((int) $articleId) : null;
            if (null === $article || $article->getProprietaire() !== $moi) {
                throw $this->regle('Un look ne contient que tes propres articles.', 'articleIds');
            }
            $look->addArticle($article);
        }
        $this->valider($look, ['articles' => 'articleIds']);
        $this->em->persist($look);
        $this->em->flush();

        return $this->cree($this->presenter($look, $moi));
    }

    #[Route('/moi/looks', name: 'api_moi_looks', methods: ['GET'])]
    public function mesLooks(Request $request): JsonResponse
    {
        $moi = $this->moi();
        $statut = 'publies' === $request->query->get('onglet') ? StatutLook::PUBLIE : StatutLook::BROUILLON;

        return $this->json(Pagination::paginer(
            $this->looks->requeteDuMembre($moi, $statut),
            self::page($request),
            fn (array $looks) => $this->presentateur->looks($looks, $moi, $this->looks->compteurs($looks, $moi)),
        ));
    }

    #[Route('/looks/{id}', name: 'api_look', requirements: ['id' => '\d+'], methods: ['GET'])]
    public function voir(int $id, CompteurVues $vues): JsonResponse
    {
        $visiteur = $this->moiOuVisiteur();
        $look = $this->visible($id, $visiteur);
        $vues->enregistrer($visiteur, $look->getCreateur(), TypeVue::LOOK, $look->getId());

        return $this->json($this->presenter($look, $visiteur));
    }

    /**
     * Publier, dépublier ou renommer.
     */
    #[Route('/looks/{id}', name: 'api_look_modifier', requirements: ['id' => '\d+'], methods: ['PATCH'])]
    public function modifier(int $id, Request $request): JsonResponse
    {
        $moi = $this->moi();
        $look = $this->visible($id, $moi);
        if ($look->getCreateur() !== $moi) {
            throw $this->interdit('Seul l\'auteur peut modifier ce look.');
        }
        $donnees = $this->lireJson($request);
        if (\array_key_exists('titre', $donnees)) {
            $look->setTitre((string) self::texte($donnees['titre']));
        }
        if (\array_key_exists('statut', $donnees)) {
            $statut = StatutLook::tryFrom((string) $donnees['statut']);
            if (StatutLook::PUBLIE === $statut && !$look->estPublie()) {
                $indisponibles = CoherenceLooks::indisponibles($look);
                if ([] !== $indisponibles) {
                    throw $this->regle('« %titre% » n\'est plus disponible pour ce look.', null, ['%titre%' => (string) $indisponibles[0]->getTitre()]);
                }
                $look->publier();
            } elseif (StatutLook::BROUILLON === $statut) {
                $look->repasserEnBrouillon();
            }
        }
        $this->valider($look, ['articles' => 'articleIds']);
        $this->em->flush();

        return $this->json($this->presenter($look, $moi));
    }

    #[Route('/looks/{id}', name: 'api_look_supprimer', requirements: ['id' => '\d+'], methods: ['DELETE'])]
    public function supprimer(int $id, Journal $journal, Notifieur $notifieur): JsonResponse
    {
        $moi = $this->moi();
        $look = $this->visible($id, $moi);
        if ($look->getCreateur() !== $moi) {
            if (!$moi->estAdmin()) {
                throw $this->interdit('Seul l\'auteur peut supprimer ce look.');
            }
            $journal->ecrire($moi, DomaineJournal::SIGNALEMENTS, ActionJournal::SUPPRIME, 'Look « '.$look->getTitre().' » de @'.$look->getCreateur()->getPseudo());
            $notifieur->notifier($look->getCreateur(), TypeNotification::CONTENU_SUPPRIME, null, ['type' => 'LOOK', 'titre' => $look->getTitre()]);
        }
        $this->em->remove($look);
        $this->em->flush();

        return $this->vide();
    }

    #[Route('/looks/{id}/like', name: 'api_look_aimer', requirements: ['id' => '\d+'], methods: ['PUT'])]
    public function aimer(int $id, LikeLookRepository $likes): JsonResponse
    {
        $moi = $this->moi();
        $look = $this->visible($id, $moi);
        if (!$look->estPublie()) {
            throw $this->regle('Seul un look publié peut être aimé.');
        }
        if (null === $likes->findOneBy(['utilisateur' => $moi, 'look' => $look])) {
            $this->em->persist(new LikeLook($moi, $look));
            $this->em->flush();
        }

        return $this->json(['nbLikes' => $likes->count(['look' => $look]), 'aime' => true]);
    }

    #[Route('/looks/{id}/like', name: 'api_look_ne_plus_aimer', requirements: ['id' => '\d+'], methods: ['DELETE'])]
    public function nePlusAimer(int $id, LikeLookRepository $likes): JsonResponse
    {
        $moi = $this->moi();
        $look = $this->visible($id, $moi);
        $like = $likes->findOneBy(['utilisateur' => $moi, 'look' => $look]);
        if (null !== $like) {
            $this->em->remove($like);
            $this->em->flush();
        }

        return $this->json(['nbLikes' => $likes->count(['look' => $look]), 'aime' => false]);
    }

    // ---------------------------------------------------------------- Outils

    /**
     * Ville et météo demandées : ?ville=… ou ?latitude=…&longitude=…, sinon la dernière ville mémorisée.
     *
     * @return array{0: ?string, 1: ?Meteo}
     *
     * @throws MeteoIndisponibleException
     */
    private function meteoDemandee(Request $request, Utilisateur $moi): array
    {
        $nomVille = self::texte($request->query->get('ville'));
        $latitude = $request->query->get('latitude');
        $longitude = $request->query->get('longitude');

        if (null !== $nomVille) {
            $ville = $this->meteo->chercherVille($nomVille, $moi->getLangue());
            if (null === $ville) {
                throw $this->introuvable('Cette ville est introuvable.');
            }
            $moi->setPosition($ville['nom'], $ville['latitude'], $ville['longitude']);
        } elseif (is_numeric($latitude) && is_numeric($longitude)) {
            $moi->setPosition($this->meteo->villeA((float) $latitude, (float) $longitude), (float) $latitude, (float) $longitude);
        }
        $this->em->flush();

        if (null === $moi->getLatitude() || null === $moi->getLongitude()) {
            return [$moi->getVille(), null];
        }

        return [$moi->getVille(), $this->meteo->actuelle($moi->getLatitude(), $moi->getLongitude())];
    }

    /**
     * @return array<string, mixed>
     */
    private function presenterMeteo(?string $ville, Meteo $meteo): array
    {
        return [
            'ville' => $ville ?? $meteo->ville,
            'temperature' => $meteo->temperature,
            'libelle' => $this->referentiels->nom($meteo->libelle),
            'pluie' => $meteo->pluie,
        ];
    }

    private function visible(int $id, ?Utilisateur $visiteur): Look
    {
        $look = $this->looks->find($id);
        if (null === $look || !$this->acces->voitLook($visiteur, $look)) {
            throw $this->introuvable('Ce look est introuvable.');
        }

        return $look;
    }

    /**
     * @return array<string, mixed>
     */
    private function presenter(Look $look, ?Utilisateur $visiteur): array
    {
        return $this->presentateur->looks([$look], $visiteur, $this->looks->compteurs([$look], $visiteur))[0];
    }
}
