<?php

namespace App\Service;

use App\Entity\Abonnement;
use App\Entity\Annonce;
use App\Entity\Article;
use App\Entity\Logement;
use App\Entity\Look;
use App\Entity\Utilisateur;
use App\Enum\StatutAbonnement;
use App\Enum\StatutArticle;
use App\Repository\AbonnementRepository;

/**
 * Qui voit quoi, qui peut faire quoi (contrat d'API, règles de chaque section).
 *
 * Les contrôleurs répondent 404 quand une méthode « voit… » renvoie false, et 403 quand la personne
 * voit la ressource mais qu'une méthode « peut… » renvoie false.
 */
final class Acces
{
    /** @var array<string, ?Abonnement> */
    private array $abonnements = [];

    public function __construct(private readonly AbonnementRepository $abonnementRepository)
    {
    }

    public function abonnement(?Utilisateur $abonne, Utilisateur $suivi): ?Abonnement
    {
        if (null === $abonne || $abonne === $suivi) {
            return null;
        }
        $cle = $abonne->getId().'-'.$suivi->getId();
        if (!\array_key_exists($cle, $this->abonnements)) {
            $this->abonnements[$cle] = $this->abonnementRepository->entre($abonne, $suivi);
        }

        return $this->abonnements[$cle];
    }

    /** Oublie les relations mémorisées (après un abonnement ou un désabonnement) */
    public function oublier(): void
    {
        $this->abonnements = [];
    }

    public function estAbonneAccepte(?Utilisateur $abonne, Utilisateur $suivi): bool
    {
        return StatutAbonnement::ACCEPTE === $this->abonnement($abonne, $suivi)?->getStatut();
    }

    /** Ami : abonné accepté que le membre suivi a promu */
    public function estAmi(?Utilisateur $visiteur, Utilisateur $membre): bool
    {
        $abonnement = $this->abonnement($visiteur, $membre);

        return null !== $abonnement && StatutAbonnement::ACCEPTE === $abonnement->getStatut() && $abonnement->isEstAmi();
    }

    /** Un compte bloqué ou banni n'a plus de profil visible (sauf pour l'administrateur) */
    public function voitProfil(?Utilisateur $visiteur, Utilisateur $membre): bool
    {
        return $membre->estActif() || $visiteur === $membre || (bool) $visiteur?->estAdmin();
    }

    /** Contenu d'un profil (rubriques, looks, articles) : public, ou privé et suivi */
    public function voitContenu(?Utilisateur $visiteur, Utilisateur $membre): bool
    {
        if (!$this->voitProfil($visiteur, $membre)) {
            return false;
        }

        return $visiteur === $membre
            || !$membre->isEstPrive()
            || (bool) $visiteur?->estAdmin()
            || $this->estAbonneAccepte($visiteur, $membre);
    }

    public function estMembre(?Utilisateur $utilisateur, ?Logement $logement): bool
    {
        return null !== $utilisateur && null !== $logement && $logement->estMembre($utilisateur);
    }

    public function estAdulteDuLogement(?Utilisateur $utilisateur, ?Logement $logement): bool
    {
        return null !== $utilisateur && null !== $logement && $logement->estAdulte($utilisateur);
    }

    /**
     * Fiche d'un article :
     * - non privé et rangé : selon le profil de son propriétaire, et les membres du logement ;
     * - privé : les membres du logement ;
     * - prêté ou vendu : son propriétaire seulement ;
     * - en vente : les membres du logement (les autres passent par l'annonce).
     */
    public function voitArticle(?Utilisateur $visiteur, Article $article): bool
    {
        if ($visiteur?->estAdmin() || $visiteur === $article->getProprietaire()) {
            return true;
        }
        $membre = $this->estMembre($visiteur, $article->getLogement());

        return match ($article->getStatut()) {
            StatutArticle::PRETE, StatutArticle::VENDU => false,
            StatutArticle::EN_VENTE => $membre,
            StatutArticle::RANGE => $membre || (!$article->isEstPrive() && $this->voitContenu($visiteur, $article->getProprietaire())),
        };
    }

    /** L'emplacement (logement, pièce, stockage) n'est montré qu'aux membres du logement */
    public function voitEmplacement(?Utilisateur $visiteur, Article $article): bool
    {
        return $this->estMembre($visiteur, $article->getLogement()) || (bool) $visiteur?->estAdmin();
    }

    /** Commenter un article : il est dans la Collection, et on est ami du propriétaire ou membre du logement */
    public function peutCommenterArticle(?Utilisateur $visiteur, Article $article): bool
    {
        if (null === $visiteur || !$article->estDansCollection() || $visiteur->estEnLectureSeule()) {
            return false;
        }

        return $this->estMembre($visiteur, $article->getLogement()) || $this->estAmi($visiteur, $article->getProprietaire());
    }

    /** Un brouillon n'est vu que par son auteur ; un look publié selon le profil de son auteur */
    public function voitLook(?Utilisateur $visiteur, Look $look): bool
    {
        if ($visiteur === $look->getCreateur() || $visiteur?->estAdmin()) {
            return true;
        }

        return $look->estPublie() && $this->voitContenu($visiteur, $look->getCreateur());
    }

    public function peutCommenterLook(?Utilisateur $visiteur, Look $look): bool
    {
        if (null === $visiteur || !$look->estPublie() || $visiteur->estEnLectureSeule()) {
            return false;
        }

        return $visiteur === $look->getCreateur() || $this->estAmi($visiteur, $look->getCreateur());
    }

    /** Annonce visible de tous tant qu'elle est en vente ou réservée ; ensuite, par le vendeur et l'acheteur */
    public function voitAnnonce(?Utilisateur $visiteur, Annonce $annonce): bool
    {
        if ($annonce->estActive()) {
            return $annonce->getVendeur()->estActif() || $visiteur === $annonce->getVendeur() || (bool) $visiteur?->estAdmin();
        }

        return null !== $visiteur && ($visiteur === $annonce->getVendeur() || $visiteur === $annonce->getAcheteur() || $visiteur->estAdmin());
    }

    /**
     * Pourquoi la personne ne peut pas réserver cette annonce (null si elle le peut).
     */
    public function refusReservation(?Utilisateur $visiteur, Annonce $annonce): ?string
    {
        return match (true) {
            null === $visiteur => 'VISITEUR',
            $visiteur === $annonce->getVendeur() => 'VENDEUR',
            $visiteur->estMineur() => 'MINEUR',
            !$annonce->estActive() => 'INDISPONIBLE',
            null !== $annonce->getAcheteur() => 'RESERVEE',
            default => null,
        };
    }
}
