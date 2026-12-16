<?php

namespace App\Api;

use App\Entity\Annonce;
use App\Entity\Article;
use App\Entity\Categorie;
use App\Entity\Commentaire;
use App\Entity\Conversation;
use App\Entity\DetailLivre;
use App\Entity\DetailVetement;
use App\Entity\DetailVinyle;
use App\Entity\Evaluation;
use App\Entity\Logement;
use App\Entity\Look;
use App\Entity\Message;
use App\Entity\Notification;
use App\Entity\Piece;
use App\Entity\Pret;
use App\Entity\Stockage;
use App\Entity\TypePiece;
use App\Entity\TypeStockage;
use App\Entity\Utilisateur;
use App\Enum\FamilleCategorie;
use App\Enum\StatutAnnonce;
use App\Repository\EvaluationRepository;
use App\Repository\FavoriAnnonceRepository;
use App\Service\Acces;
use App\Service\Statistiques\CompteurVues;
use App\Service\Traduction\Referentiels;
use Doctrine\ORM\EntityManagerInterface;

/**
 * Met en forme les entités pour les réponses JSON de l'API.
 *
 * Jamais renvoyés : mot de passe ; prénom, date de naissance et e-mail des autres membres ;
 * logement, pièce et stockage d'un article à qui n'est pas membre de son logement.
 */
final class Presentateur
{
    /** @var array<class-string, array<int, object>> détails d'articles déjà chargés */
    private array $details = [DetailVetement::class => [], DetailLivre::class => [], DetailVinyle::class => []];

    public function __construct(
        private readonly EntityManagerInterface $em,
        private readonly Referentiels $referentiels,
        private readonly Acces $acces,
        private readonly FavoriAnnonceRepository $favoris,
        private readonly EvaluationRepository $evaluations,
        private readonly CompteurVues $vues,
    ) {
    }

    // ---------------------------------------------------------------- Membres

    /**
     * Mon compte, avec mes réglages et mes compteurs.
     *
     * @param array<string, int> $compteurs notificationsNonLues, messagesNonLus
     *
     * @return array<string, mixed>
     */
    public function moi(Utilisateur $moi, array $compteurs = []): array
    {
        $rattachement = $moi->getRattachement();

        return [
            'id' => $moi->getId(),
            'prenom' => $moi->getPrenom(),
            'pseudo' => $moi->getPseudo(),
            'email' => $moi->getEmail(),
            'dateNaissance' => $moi->getDateNaissance()?->format('Y-m-d'),
            'avatar' => $moi->getAvatar(),
            'bio' => $moi->getBio(),
            'estPrive' => $moi->isEstPrive(),
            'langue' => $moi->getLangue(),
            'ville' => $moi->getVille(),
            'estMineur' => $moi->estMineur(),
            'estAdmin' => $moi->estAdmin(),
            'lectureSeule' => $moi->estEnLectureSeule(),
            'rattachement' => null === $rattachement ? null : [
                'id' => $rattachement->getId(),
                'statut' => $rattachement->getStatut()->value,
                'adulte' => $this->membre($rattachement->getAdulte()),
                'createdAt' => $rattachement->getCreatedAt()->format(\DATE_ATOM),
            ],
            'aDesLogements' => !$moi->getAppartenances()->isEmpty(),
            'notificationsNonLues' => $compteurs['notificationsNonLues'] ?? 0,
            'messagesNonLus' => $compteurs['messagesNonLus'] ?? 0,
        ];
    }

    /**
     * Membre tel que les autres le voient : jamais son e-mail, son prénom ni sa date de naissance.
     *
     * @return array<string, mixed>
     */
    public function membre(Utilisateur $membre): array
    {
        return [
            'id' => $membre->getId(),
            'pseudo' => $membre->getPseudo(),
            'avatar' => $membre->getAvatar(),
            'estPrive' => $membre->isEstPrive(),
        ];
    }

    /**
     * Mon lien avec un membre : MOI, AMI, ABONNE, EN_ATTENTE ou AUCUN.
     */
    public function relation(?Utilisateur $visiteur, Utilisateur $membre): string
    {
        if (null === $visiteur) {
            return 'AUCUN';
        }
        if ($visiteur === $membre) {
            return 'MOI';
        }
        $abonnement = $this->acces->abonnement($visiteur, $membre);

        return match (true) {
            null === $abonnement => 'AUCUN',
            $this->acces->estAmi($visiteur, $membre) => 'AMI',
            $this->acces->estAbonneAccepte($visiteur, $membre) => 'ABONNE',
            default => 'EN_ATTENTE',
        };
    }

    // ---------------------------------------------------------------- Référentiels

    /**
     * @return array<string, mixed>
     */
    public function categorie(Categorie $categorie): array
    {
        return [
            'id' => $categorie->getId(),
            'nom' => $this->referentiels->nom($categorie->getNom()),
            'famille' => $categorie->getFamille()?->value,
            'champs' => $categorie->getChamps(),
            'zoneTenue' => $categorie->getZoneTenue()?->value,
            'climat' => $categorie->getClimat()->value,
        ];
    }

    /**
     * @return array{id: ?int, nom: ?string}
     */
    public function type(TypePiece|TypeStockage $type): array
    {
        return ['id' => $type->getId(), 'nom' => $this->referentiels->nom($type->getNom())];
    }

    // ---------------------------------------------------------------- Logements

    /**
     * @return array<string, mixed>
     */
    public function logementResume(Logement $logement, Utilisateur $moi): array
    {
        return [
            'id' => $logement->getId(),
            'nom' => $logement->getNom(),
            'role' => $logement->membreDe($moi)?->getRole()->value,
            'nbMembres' => $logement->getMembres()->count(),
        ];
    }

    /**
     * Logement avec ses pièces, ses stockages (et leur nombre d'articles visibles) et ses membres.
     *
     * @param array{pieces: array<int, int>, stockages: array<int, int>} $compteurs
     *
     * @return array<string, mixed>
     */
    public function logementDetail(Logement $logement, Utilisateur $moi, array $compteurs): array
    {
        return $this->logementResume($logement, $moi) + [
            'estAdulte' => $logement->estAdulte($moi),
            'pieces' => array_map(fn (Piece $piece) => $this->piece($piece, $compteurs), $logement->getPieces()->getValues()),
            'membres' => array_map(fn ($membre) => $this->membre($membre->getUtilisateur()) + [
                'role' => $membre->getRole()->value,
                'estMoi' => $membre->getUtilisateur() === $moi,
            ], $logement->getMembres()->getValues()),
        ];
    }

    /**
     * @param array{pieces: array<int, int>, stockages: array<int, int>} $compteurs
     *
     * @return array<string, mixed>
     */
    public function piece(Piece $piece, array $compteurs = ['pieces' => [], 'stockages' => []]): array
    {
        return [
            'id' => $piece->getId(),
            'nom' => $piece->getNom() ?? $this->referentiels->nom($piece->getType()->getNom()),
            'nomLibre' => $piece->getNom(),
            'type' => $this->type($piece->getType()),
            'nbArticles' => $compteurs['pieces'][$piece->getId()] ?? 0,
            'stockages' => array_map(
                fn (Stockage $stockage) => $this->stockage($stockage, $compteurs['stockages'][$stockage->getId()] ?? 0),
                $piece->getStockages()->getValues(),
            ),
        ];
    }

    /**
     * @return array<string, mixed>
     */
    public function stockage(Stockage $stockage, int $nbArticles = 0): array
    {
        return [
            'id' => $stockage->getId(),
            'nom' => $stockage->getNom() ?? $this->referentiels->nom($stockage->getType()->getNom()),
            'nomLibre' => $stockage->getNom(),
            'type' => $this->type($stockage->getType()),
            'nbArticles' => $nbArticles,
        ];
    }

    /**
     * Fil d'Ariane d'un emplacement : logement › pièce › stockage.
     *
     * @return array<string, mixed>
     */
    public function emplacement(Article $article): array
    {
        $piece = $article->getPiece();
        $stockage = $article->getStockage();

        return [
            'logement' => ['id' => $article->getLogement()->getId(), 'nom' => $article->getLogement()->getNom()],
            'piece' => ['id' => $piece->getId(), 'nom' => $piece->getNom() ?? $this->referentiels->nom($piece->getType()->getNom())],
            'stockage' => null === $stockage ? null : [
                'id' => $stockage->getId(),
                'nom' => $stockage->getNom() ?? $this->referentiels->nom($stockage->getType()->getNom()),
            ],
        ];
    }

    // ---------------------------------------------------------------- Articles

    /**
     * Résumés d'articles pour les listes (vignettes). L'emplacement n'est ajouté que si on le demande,
     * et seulement pour un membre du logement.
     *
     * @param list<Article> $articles
     *
     * @return list<array<string, mixed>>
     */
    public function articles(array $articles, ?Utilisateur $visiteur = null, bool $avecEmplacement = false): array
    {
        $this->chargerDetails($articles);

        return array_map(function (Article $article) use ($visiteur, $avecEmplacement) {
            $resume = [
                'id' => $article->getId(),
                'titre' => $article->getTitre(),
                'categorie' => ['id' => $article->getCategorie()->getId(), 'nom' => $this->referentiels->nom($article->getCategorie()->getNom())],
                'famille' => $article->getCategorie()->getFamille()->value,
                'sousTitre' => $this->sousTitre($article),
                'statut' => $article->getStatut()->value,
                'estPrive' => $article->isEstPrive(),
                'photo' => $article->getPremierePhoto(),
                'proprietaire' => $this->membre($article->getProprietaire()),
                'createdAt' => $article->getCreatedAt()->format(\DATE_ATOM),
            ];
            if ($avecEmplacement && $this->acces->voitEmplacement($visiteur, $article)) {
                $resume['emplacement'] = $this->emplacement($article);
            }

            return $resume;
        }, $articles);
    }

    /**
     * Fiche complète d'un article.
     *
     * @param array<string, bool> $droits actions permises au visiteur
     *
     * @return array<string, mixed>
     */
    public function articleDetail(Article $article, ?Utilisateur $visiteur, array $droits, ?Annonce $annonce, ?Pret $pret): array
    {
        $this->chargerDetails([$article]);
        $voitEmplacement = $this->acces->voitEmplacement($visiteur, $article);

        return [
            'id' => $article->getId(),
            'titre' => $article->getTitre(),
            'categorie' => $this->categorie($article->getCategorie()),
            'details' => $this->detailsArticle($article),
            'note' => $article->getNote(),
            'estPrive' => $article->isEstPrive(),
            'statut' => $article->getStatut()->value,
            'modeAjout' => $article->getModeAjout()->value,
            'photos' => array_map(static fn ($photo) => ['id' => $photo->getId(), 'chemin' => $photo->getChemin()], $article->getPhotos()->getValues()),
            'proprietaire' => $this->membre($article->getProprietaire()),
            'estAMoi' => $visiteur === $article->getProprietaire(),
            'emplacement' => $voitEmplacement ? $this->emplacement($article) : null,
            'annonce' => null === $annonce ? null : [
                'id' => $annonce->getId(),
                'prix' => (float) $annonce->getPrix(),
                'etat' => $annonce->getEtat()->value,
                'statut' => $annonce->getStatut()->value,
            ],
            'pret' => null === $pret || $visiteur !== $article->getProprietaire() ? null : $this->pret($pret),
            'droits' => $droits,
            'createdAt' => $article->getCreatedAt()->format(\DATE_ATOM),
            'updatedAt' => $article->getUpdatedAt()->format(\DATE_ATOM),
        ];
    }

    /**
     * Détails propres à la famille de l'article (seulement les champs demandés pour cette famille).
     *
     * @return array<string, ?string>
     */
    public function detailsArticle(Article $article): array
    {
        $id = $article->getId();
        $famille = $article->getCategorie()->getFamille();
        $vetement = $this->details[DetailVetement::class][$id] ?? null;
        $livre = $this->details[DetailLivre::class][$id] ?? null;
        $vinyle = $this->details[DetailVinyle::class][$id] ?? null;

        return match ($famille) {
            FamilleCategorie::VETEMENT => ['marque' => $vetement?->getMarque(), 'couleur' => $vetement?->getCouleur(), 'matiere' => $vetement?->getMatiere(), 'taille' => $vetement?->getTaille()],
            FamilleCategorie::ACCESSOIRE => ['marque' => $vetement?->getMarque(), 'modele' => $vetement?->getModele(), 'couleur' => $vetement?->getCouleur(), 'matiere' => $vetement?->getMatiere()],
            FamilleCategorie::LIVRE => ['auteur' => $livre?->getAuteur(), 'isbn' => $livre?->getIsbn()],
            FamilleCategorie::VINYLE => ['artiste' => $vinyle?->getArtiste(), 'ean' => $vinyle?->getEan()],
            default => [],
        };
    }

    /**
     * Ligne courte sous le titre d'une vignette : marque, auteur ou artiste, sinon la catégorie.
     */
    private function sousTitre(Article $article): string
    {
        $details = $this->detailsArticle($article);
        $morceau = $details['marque'] ?? $details['auteur'] ?? $details['artiste'] ?? null;

        return $morceau ?? (string) $this->referentiels->nom($article->getCategorie()->getNom());
    }

    // ---------------------------------------------------------------- Marché

    /**
     * @param list<Annonce> $annonces
     *
     * @return list<array<string, mixed>>
     */
    public function annonces(array $annonces, ?Utilisateur $visiteur = null): array
    {
        $articles = [];
        foreach ($this->articles(array_map(static fn (Annonce $a) => $a->getArticle(), $annonces)) as $resume) {
            $articles[$resume['id']] = array_diff_key($resume, ['proprietaire' => true, 'estPrive' => true]);
        }
        $favoris = $this->favoris->compteurs($annonces, $visiteur);
        $evaluations = $this->evaluations->parAnnonce($annonces);

        return array_map(fn (Annonce $annonce) => [
            'id' => $annonce->getId(),
            'prix' => (float) $annonce->getPrix(),
            'etat' => $annonce->getEtat()->value,
            'statut' => $annonce->getStatut()->value,
            'createdAt' => $annonce->getCreatedAt()->format(\DATE_ATOM),
            'reserveeAt' => $annonce->getReserveeAt()?->format(\DATE_ATOM),
            'vendueAt' => $annonce->getVendueAt()?->format(\DATE_ATOM),
            'vendeur' => $this->membre($annonce->getVendeur()),
            // L'acheteur n'est montré qu'au vendeur et à l'acheteur lui-même
            'acheteur' => null !== $annonce->getAcheteur() && \in_array($visiteur, [$annonce->getVendeur(), $annonce->getAcheteur()], true)
                ? $this->membre($annonce->getAcheteur()) : null,
            'estAMoi' => $visiteur === $annonce->getVendeur(),
            'nbFavoris' => $favoris[$annonce->getId()]['nombre'] ?? 0,
            'favori' => $favoris[$annonce->getId()]['favori'] ?? false,
            'evaluation' => isset($evaluations[$annonce->getId()]) ? $this->evaluation($evaluations[$annonce->getId()], $visiteur) : null,
            'peutEvaluer' => null !== $visiteur && $visiteur === $annonce->getAcheteur()
                && StatutAnnonce::VENDUE === $annonce->getStatut() && !isset($evaluations[$annonce->getId()]),
            'article' => $articles[$annonce->getArticle()->getId()],
        ], $annonces);
    }

    /**
     * Annonce complète : jamais la pièce ni le stockage de l'article.
     *
     * @return array<string, mixed>
     */
    public function annonceDetail(Annonce $annonce, ?Utilisateur $visiteur): array
    {
        $article = $annonce->getArticle();
        $this->chargerDetails([$article]);

        return $this->annonces([$annonce], $visiteur)[0] + [
            'categorie' => $this->categorie($article->getCategorie()),
            'details' => array_diff_key($this->detailsArticle($article), ['isbn' => true, 'ean' => true]),
            'photos' => array_map(static fn ($photo) => $photo->getChemin(), $article->getPhotos()->getValues()),
            'evaluationsVendeur' => $this->evaluations->resume($annonce->getVendeur()),
            // Le nombre de vues n'intéresse que le vendeur
            'nbVues' => $visiteur === $annonce->getVendeur() ? $this->vues->deLAnnonce((int) $annonce->getId()) : null,
            'refusReservation' => $this->acces->refusReservation($visiteur, $annonce),
            'peutAnnuler' => null !== $visiteur && null !== $annonce->getAcheteur() && \in_array($visiteur, [$annonce->getVendeur(), $annonce->getAcheteur()], true)
                && 'RESERVEE' === $annonce->getStatut()->value,
        ];
    }

    /**
     * @return array<string, mixed>
     */
    public function evaluation(Evaluation $evaluation, ?Utilisateur $visiteur): array
    {
        return [
            'id' => $evaluation->getId(),
            'note' => $evaluation->getNote(),
            'commentaire' => $evaluation->getCommentaire(),
            'auteur' => $this->membre($evaluation->getAuteur()),
            'article' => $evaluation->getAnnonce()?->getArticle()?->getTitre(),
            'createdAt' => $evaluation->getCreatedAt()->format(\DATE_ATOM),
            'peutSupprimer' => null !== $visiteur && ($visiteur === $evaluation->getAuteur() || $visiteur->estAdmin()),
        ];
    }

    /**
     * @param list<Conversation>                                $conversations
     * @param array<int, array{dernier: ?Message, nonLus: int}> $resumes
     *
     * @return list<array<string, mixed>>
     */
    public function conversations(array $conversations, array $resumes, Utilisateur $moi): array
    {
        $annonces = [];
        foreach ($conversations as $conversation) {
            $annonces[$conversation->getAnnonce()->getId()] = $conversation->getAnnonce();
        }
        $resumesAnnonces = [];
        foreach ($this->annonces(array_values($annonces), $moi) as $annonce) {
            $resumesAnnonces[$annonce['id']] = $annonce;
        }

        return array_map(function (Conversation $conversation) use ($resumesAnnonces, $resumes, $moi) {
            $vendeur = $conversation->getAnnonce()->getVendeur();
            $estVendeur = $vendeur === $moi;
            $dernier = $resumes[$conversation->getId()]['dernier'] ?? null;

            return [
                'id' => $conversation->getId(),
                'annonce' => $resumesAnnonces[$conversation->getAnnonce()->getId()],
                'acheteur' => $this->membre($conversation->getAcheteur()),
                'vendeur' => $this->membre($vendeur),
                'estVendeur' => $estVendeur,
                'interlocuteur' => $this->membre($estVendeur ? $conversation->getAcheteur() : $vendeur),
                'dernierMessage' => null === $dernier ? null : $this->message($dernier, $moi),
                'nonLus' => $resumes[$conversation->getId()]['nonLus'] ?? 0,
            ];
        }, $conversations);
    }

    /**
     * @return array<string, mixed>
     */
    public function message(Message $message, ?Utilisateur $moi): array
    {
        return [
            'id' => $message->getId(),
            'contenu' => $message->getContenu(),
            'envoyeAt' => $message->getEnvoyeAt()->format(\DATE_ATOM),
            'expediteur' => $this->membre($message->getExpediteur()),
            'deMoi' => $message->getExpediteur() === $moi,
            'lu' => null !== $message->getLuAt(),
        ];
    }

    // ---------------------------------------------------------------- Prêts

    /**
     * @return array<string, mixed>
     */
    public function pret(Pret $pret): array
    {
        return [
            'id' => $pret->getId(),
            'emprunteur' => null === $pret->getEmprunteur() ? null : $this->membre($pret->getEmprunteur()),
            'emprunteurNom' => $pret->getEmprunteurNom(),
            'note' => $pret->getNote(),
            'datePret' => $pret->getDatePret()->format('Y-m-d'),
            'dateRetourPrevue' => $pret->getDateRetourPrevue()?->format('Y-m-d'),
            'dateRetourReelle' => $pret->getDateRetourReelle()?->format('Y-m-d'),
            'enCours' => $pret->estEnCours(),
            'enRetard' => $pret->estEnRetard(),
        ];
    }

    /**
     * @param list<Pret> $prets
     *
     * @return list<array<string, mixed>>
     */
    public function prets(array $prets): array
    {
        $articles = [];
        foreach ($this->articles(array_map(static fn (Pret $p) => $p->getArticle(), $prets)) as $resume) {
            $articles[$resume['id']] = $resume;
        }

        return array_map(fn (Pret $pret) => $this->pret($pret) + ['article' => $articles[$pret->getArticle()->getId()]], $prets);
    }

    // ---------------------------------------------------------------- Looks

    /**
     * @param array<int, array{likes: int, aime: bool, commentaires: int}> $compteurs par identifiant de look
     * @param list<Look>                                                  $looks
     *
     * @return list<array<string, mixed>>
     */
    public function looks(array $looks, ?Utilisateur $visiteur, array $compteurs = []): array
    {
        $tous = [];
        foreach ($looks as $look) {
            foreach ($look->getArticles() as $article) {
                $tous[$article->getId()] = $article;
            }
        }
        $resumes = [];
        foreach ($this->articles(array_values($tous)) as $resume) {
            $resumes[$resume['id']] = array_diff_key($resume, ['proprietaire' => true]);
        }

        return array_map(fn (Look $look) => [
            'id' => $look->getId(),
            'titre' => $look->getTitre(),
            'statut' => $look->getStatut()->value,
            'motifBrouillon' => $visiteur === $look->getCreateur() ? $look->getMotifBrouillon() : null,
            'createdAt' => $look->getCreatedAt()->format(\DATE_ATOM),
            'publieAt' => $look->getPublieAt()?->format(\DATE_ATOM),
            'createur' => $this->membre($look->getCreateur()),
            'relation' => $this->relation($visiteur, $look->getCreateur()),
            'estAMoi' => $visiteur === $look->getCreateur(),
            'articles' => array_map(static fn (Article $a) => $resumes[$a->getId()], $look->getArticles()->getValues()),
            'nbArticles' => $look->getArticles()->count(),
            'nbLikes' => $compteurs[$look->getId()]['likes'] ?? 0,
            'aime' => $compteurs[$look->getId()]['aime'] ?? false,
            'nbCommentaires' => $compteurs[$look->getId()]['commentaires'] ?? 0,
            'peutCommenter' => $this->acces->peutCommenterLook($visiteur, $look),
        ], $looks);
    }

    // ---------------------------------------------------------------- Social

    /**
     * @return array<string, mixed>
     */
    public function commentaire(Commentaire $commentaire, ?Utilisateur $visiteur): array
    {
        $auteur = $commentaire->getAuteur();

        return [
            'id' => $commentaire->getId(),
            'auteur' => $this->membre($auteur),
            'contenu' => $commentaire->getContenu(),
            'createdAt' => $commentaire->getCreatedAt()->format(\DATE_ATOM),
            'peutSupprimer' => null !== $visiteur && ($visiteur === $auteur || $visiteur === $commentaire->getProprietaireCible() || $visiteur->estAdmin()),
            'peutSignaler' => null !== $visiteur && $visiteur !== $auteur,
        ];
    }

    /**
     * @return array<string, mixed>
     */
    public function notification(Notification $notification): array
    {
        return [
            'id' => $notification->getId(),
            'type' => $notification->getType()->value,
            'acteur' => null === $notification->getActeur() ? null : $this->membre($notification->getActeur()),
            'donnees' => $notification->getDonnees(),
            'createdAt' => $notification->getCreatedAt()->format(\DATE_ATOM),
            'lue' => null !== $notification->getLueAt(),
        ];
    }

    // ---------------------------------------------------------------- Outils

    /**
     * Charge en une requête par type les détails (vêtement, livre, vinyle) des articles pas encore chargés.
     *
     * @param list<Article> $articles
     */
    private function chargerDetails(array $articles): void
    {
        $manquants = array_values(array_filter(
            $articles,
            fn (Article $a) => null !== $a->getId() && !isset($this->details['charges'][$a->getId()]),
        ));
        if ([] === $manquants) {
            return;
        }
        foreach ([DetailVetement::class, DetailLivre::class, DetailVinyle::class] as $classe) {
            foreach ($this->em->getRepository($classe)->findBy(['article' => $manquants]) as $detail) {
                $this->details[$classe][$detail->getArticle()->getId()] = $detail;
            }
        }
        foreach ($manquants as $article) {
            $this->details['charges'][$article->getId()] = true;
        }
    }

    /**
     * Oublie les détails chargés (après une modification d'article dans la même requête).
     */
    public function oublierDetails(): void
    {
        $this->details = [DetailVetement::class => [], DetailLivre::class => [], DetailVinyle::class => []];
    }
}
