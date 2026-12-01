<?php

namespace App\Controller;

use App\Api\Pagination;
use App\Api\Presentateur;
use App\Entity\Pret;
use App\Enum\StatutArticle;
use App\Enum\TypeNotification;
use App\Repository\ArticleRepository;
use App\Repository\PretRepository;
use App\Repository\UtilisateurRepository;
use App\Service\Acces;
use App\Service\Look\CoherenceLooks;
use App\Service\Notifieur;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\Routing\Attribute\Route;

/**
 * Section 5 du contrat : prêts. Le prêteur seul voit et gère ses prêts ; l'emprunteur qui a un compte
 * est notifié et n'a rien à accepter.
 */
#[Route('/api')]
final class PretController extends ApiController
{
    public function __construct(
        private readonly Presentateur $presentateur,
        private readonly EntityManagerInterface $em,
        private readonly PretRepository $prets,
    ) {
    }

    #[Route('/articles/{id}/pret', name: 'api_article_preter', requirements: ['id' => '\d+'], methods: ['POST'])]
    public function preter(
        int $id,
        Request $request,
        ArticleRepository $articles,
        UtilisateurRepository $utilisateurs,
        Acces $acces,
        CoherenceLooks $coherence,
        Notifieur $notifieur,
    ): JsonResponse {
        $moi = $this->moi();
        $article = $articles->find($id);
        if (null === $article || !$acces->voitArticle($moi, $article)) {
            throw $this->introuvable('Cet article est introuvable.');
        }
        if ($article->getProprietaire() !== $moi) {
            throw $this->interdit('Seul le propriétaire peut prêter cet article.');
        }
        if (StatutArticle::EN_VENTE === $article->getStatut()) {
            throw $this->regle('Cet article est en vente : retire-le de la vente avant de le prêter.');
        }
        if (StatutArticle::RANGE !== $article->getStatut()) {
            throw $this->regle('Cet article est déjà prêté.');
        }

        $donnees = $this->lireJson($request);
        $pret = (new Pret())->setArticle($article)->setPreteur($moi)->setNote(self::texte($donnees['note'] ?? null));
        // Emprunteur : un membre (nom d'utilisateur) ou un simple nom saisi
        if (null !== ($pseudo = self::texte($donnees['emprunteurPseudo'] ?? null))) {
            $emprunteur = $utilisateurs->parPseudo($pseudo);
            if (null === $emprunteur || !$emprunteur->estActif()) {
                throw $this->regle('Aucun membre ne correspond à ce nom d\'utilisateur.', 'emprunteurPseudo');
            }
            if ($emprunteur === $moi) {
                throw $this->regle('Tu ne peux pas te prêter un article à toi-même.', 'emprunteurPseudo');
            }
            $pret->setEmprunteur($emprunteur);
        } else {
            $pret->setEmprunteurNom((string) self::texte($donnees['emprunteurNom'] ?? null));
        }
        if (null !== ($date = self::texte($donnees['dateRetourPrevue'] ?? null))) {
            $retour = \DateTimeImmutable::createFromFormat('!Y-m-d', $date);
            if (false === $retour) {
                throw $this->regle('Cette date n\'est pas valide.', 'dateRetourPrevue');
            }
            $pret->setDateRetourPrevue($retour);
        }
        $this->valider($pret, ['emprunteurNom' => null !== $pseudo ? 'emprunteurPseudo' : 'emprunteurNom']);

        $article->setStatut(StatutArticle::PRETE);
        $coherence->articlePrete($article);
        $this->em->persist($pret);
        $this->em->flush();
        if (null !== $pret->getEmprunteur()) {
            $notifieur->notifier($pret->getEmprunteur(), TypeNotification::PRET_RECU, $moi, ['pretId' => $pret->getId(), 'titre' => $article->getTitre()]);
            $this->em->flush();
        }

        return $this->cree($this->presentateur->prets([$pret])[0]);
    }

    /**
     * Mes prêts : en cours (du plus ancien au plus récent) ou historique (prêts rendus, les plus récents d'abord).
     */
    #[Route('/prets', name: 'api_prets', methods: ['GET'])]
    public function lister(Request $request): JsonResponse
    {
        $moi = $this->moi();

        return $this->json(Pagination::paginer(
            $this->prets->requeteDuPreteur($moi, 'historique' === $request->query->get('onglet')),
            self::page($request),
            fn (array $prets) => $this->presentateur->prets($prets),
        ) + ['enRetard' => $this->prets->compterEnRetard($moi)]);
    }

    #[Route('/prets/{id}/retour', name: 'api_pret_retour', requirements: ['id' => '\d+'], methods: ['POST'])]
    public function rendu(int $id): JsonResponse
    {
        $pret = $this->monPret($id);
        if (!$pret->estEnCours()) {
            throw $this->regle('Ce prêt est déjà rendu.');
        }
        $pret->setDateRetourReelle(new \DateTimeImmutable('today'));
        $pret->getArticle()->setStatut(StatutArticle::RANGE);
        $this->em->flush();

        return $this->json($this->presentateur->prets([$pret])[0]);
    }

    #[Route('/prets/{id}', name: 'api_pret_supprimer', requirements: ['id' => '\d+'], methods: ['DELETE'])]
    public function supprimer(int $id): JsonResponse
    {
        $pret = $this->monPret($id);
        if ($pret->estEnCours()) {
            throw $this->regle('Un prêt en cours ne peut pas être supprimé : marque-le d\'abord comme rendu.');
        }
        $this->em->remove($pret);
        $this->em->flush();

        return $this->vide();
    }

    private function monPret(int $id): Pret
    {
        $pret = $this->prets->find($id);
        // Le prêt d'un autre ne révèle rien : 404
        if (null === $pret || $pret->getPreteur() !== $this->moi()) {
            throw $this->introuvable('Ce prêt est introuvable.');
        }

        return $pret;
    }
}
