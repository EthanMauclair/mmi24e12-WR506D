<?php

namespace App\Controller;

use App\Api\Presentateur;
use App\Entity\Rattachement;
use App\Entity\Utilisateur;
use App\Enum\StatutAbonnement;
use App\Enum\StatutCompte;
use App\Enum\StatutDemande;
use App\Enum\TypeNotification;
use App\Repository\AbonnementRepository;
use App\Repository\ConversationRepository;
use App\Repository\NotificationRepository;
use App\Repository\RattachementRepository;
use App\Repository\UtilisateurRepository;
use App\Service\Compte\SuppressionCompte;
use App\Service\Notifieur;
use App\Service\Photo\PhotoInvalideException;
use App\Service\Photo\TraitementPhoto;
use App\Service\Statistiques\Periode;
use App\Service\Statistiques\TableauDeBord;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\SecurityBundle\Security;
use Symfony\Component\HttpFoundation\File\UploadedFile;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\PasswordHasher\Hasher\UserPasswordHasherInterface;
use Symfony\Component\Routing\Attribute\Route;

/**
 * Section 1 du contrat : compte, connexion, réglages, rattachement des mineurs.
 */
#[Route('/api')]
final class CompteController extends ApiController
{
    private const MOT_DE_PASSE_MIN = 8;

    public function __construct(
        private readonly Presentateur $presentateur,
        private readonly EntityManagerInterface $em,
        private readonly NotificationRepository $notifications,
        private readonly ConversationRepository $conversations,
    ) {
    }

    #[Route('/inscription', name: 'api_inscription', methods: ['POST'])]
    public function inscription(
        Request $request,
        UtilisateurRepository $utilisateurs,
        UserPasswordHasherInterface $hacheur,
        Security $security,
    ): JsonResponse {
        $donnees = $this->lireJson($request);
        $erreurs = [];

        $email = mb_strtolower((string) self::texte($donnees['email'] ?? null));
        $existant = '' === $email ? null : $utilisateurs->findOneBy(['email' => $email]);
        if (StatutCompte::BANNI === $existant?->getStatut()) {
            $erreurs['email'] = 'Cette adresse e-mail ne peut plus être utilisée.';
        }
        $motDePasse = \is_string($donnees['motDePasse'] ?? null) ? $donnees['motDePasse'] : '';
        if (mb_strlen($motDePasse) < self::MOT_DE_PASSE_MIN) {
            $erreurs['motDePasse'] = 'Le mot de passe doit contenir au moins 8 caractères.';
        }
        if (true !== ($donnees['conditionsAcceptees'] ?? false)) {
            $erreurs['conditionsAcceptees'] = 'Tu dois accepter les conditions d\'utilisation.';
        }
        $dateNaissance = self::date($donnees['dateNaissance'] ?? null);

        $utilisateur = (new Utilisateur())
            ->setPrenom((string) self::texte($donnees['prenom'] ?? null))
            ->setEmail($email)
            ->setPseudo((string) self::texte($donnees['pseudo'] ?? null))
            ->setDateNaissance($dateNaissance)
            ->setLangue(\in_array($request->getLocale(), Utilisateur::LANGUES, true) ? $request->getLocale() : 'fr')
            ->setMotDePasse('');

        $violations = $this->messagesParChamp($this->container->get('validator')->validate($utilisateur));
        $erreurs += $violations;
        if (null === $dateNaissance) {
            $erreurs['dateNaissance'] = 'Indique ta date de naissance.';
        }
        if ([] !== $erreurs) {
            throw \App\Api\RegleMetierException::champs(array_map($this->traduire(...), $erreurs));
        }

        $utilisateur->setMotDePasse($hacheur->hashPassword($utilisateur, $motDePasse));
        $this->em->persist($utilisateur);
        $this->em->flush();

        $security->login($utilisateur, 'json_login', 'main');

        return $this->cree($this->presentateur->moi($utilisateur));
    }

    /**
     * Le pare-feu (json_login) vérifie l'e-mail et le mot de passe avant d'appeler cette méthode.
     */
    #[Route('/connexion', name: 'api_connexion', methods: ['POST'])]
    public function connexion(): JsonResponse
    {
        $moi = $this->moiOuVisiteur();
        if (null === $moi) {
            return $this->json(['message' => $this->traduire('Adresse e-mail ou mot de passe manquant.')], 401);
        }

        return $this->json($this->presenterMoi($moi));
    }

    /**
     * Intercepté par le pare-feu (voir security.yaml et DeconnexionSubscriber).
     */
    #[Route('/deconnexion', name: 'api_deconnexion', methods: ['POST'])]
    public function deconnexion(): never
    {
        throw new \LogicException('Cette route est gérée par le pare-feu.');
    }

    #[Route('/moi', name: 'api_moi', methods: ['GET'])]
    public function moiDetail(): JsonResponse
    {
        return $this->json($this->presenterMoi($this->moi()));
    }

    /**
     * Réglages : public ou privé, langue, bio.
     */
    #[Route('/moi', name: 'api_moi_modifier', methods: ['PATCH'])]
    public function modifier(Request $request, AbonnementRepository $abonnements): JsonResponse
    {
        $moi = $this->moi();
        $donnees = $this->lireJson($request);

        if (\array_key_exists('estPrive', $donnees)) {
            $prive = (bool) $donnees['estPrive'];
            // Un compte qui redevient public accepte les demandes en attente
            if ($moi->isEstPrive() && !$prive) {
                foreach ($abonnements->findBy(['suivi' => $moi, 'statut' => StatutAbonnement::EN_ATTENTE]) as $demande) {
                    $demande->accepter();
                }
            }
            $moi->setEstPrive($prive);
        }
        if (\array_key_exists('langue', $donnees)) {
            $moi->setLangue((string) $donnees['langue']);
        }
        if (\array_key_exists('bio', $donnees)) {
            $moi->setBio(\is_string($donnees['bio']) ? $donnees['bio'] : null);
        }

        $this->valider($moi);
        $this->em->flush();

        return $this->json($this->presenterMoi($moi));
    }

    #[Route('/moi/avatar', name: 'api_moi_avatar', methods: ['POST'])]
    public function avatar(Request $request, TraitementPhoto $photos): JsonResponse
    {
        $moi = $this->moi();
        $fichier = $request->files->get('photo');
        if (!$fichier instanceof UploadedFile) {
            throw $this->regle('Choisis une photo.', 'photo');
        }
        try {
            $chemin = $photos->enregistrer($fichier, 'avatars', 400);
        } catch (PhotoInvalideException $e) {
            throw $this->regle($e->getMessage(), 'photo');
        }
        $photos->supprimer($moi->getAvatar());
        $moi->setAvatar($chemin);
        $this->em->flush();

        return $this->json($this->presenterMoi($moi));
    }

    #[Route('/moi/avatar', name: 'api_moi_avatar_supprimer', methods: ['DELETE'])]
    public function supprimerAvatar(TraitementPhoto $photos): JsonResponse
    {
        $moi = $this->moi();
        $photos->supprimer($moi->getAvatar());
        $moi->setAvatar(null);
        $this->em->flush();

        return $this->vide();
    }

    #[Route('/moi/mot-de-passe', name: 'api_moi_mot_de_passe', methods: ['PUT'])]
    public function motDePasse(Request $request, UserPasswordHasherInterface $hacheur): JsonResponse
    {
        $moi = $this->moi();
        $donnees = $this->lireJson($request);
        if (!$hacheur->isPasswordValid($moi, (string) ($donnees['actuel'] ?? ''))) {
            throw $this->regle('Le mot de passe actuel est incorrect.', 'actuel');
        }
        $nouveau = (string) ($donnees['nouveau'] ?? '');
        if (mb_strlen($nouveau) < self::MOT_DE_PASSE_MIN) {
            throw $this->regle('Le mot de passe doit contenir au moins 8 caractères.', 'nouveau');
        }
        $moi->setMotDePasse($hacheur->hashPassword($moi, $nouveau));
        $this->em->flush();

        return $this->vide();
    }

    /**
     * Suppression définitive : la confirmation est le nom d'utilisateur.
     */
    #[Route('/moi', name: 'api_moi_supprimer', methods: ['DELETE'])]
    public function supprimer(Request $request, SuppressionCompte $suppression, Security $security): JsonResponse
    {
        $moi = $this->moi();
        $confirmation = mb_strtolower(ltrim((string) self::texte($this->lireJson($request)['confirmation'] ?? null), '@'));
        if ($confirmation !== $moi->getPseudo()) {
            throw $this->regle('Saisis ton nom d\'utilisateur pour confirmer.', 'confirmation');
        }
        $security->logout(false);
        $suppression->supprimer($moi);

        return $this->vide();
    }

    #[Route('/moi/tableau-de-bord', name: 'api_moi_tableau_de_bord', methods: ['GET'])]
    public function tableauDeBord(Request $request, TableauDeBord $tableau): JsonResponse
    {
        return $this->json($tableau->pour($this->moi(), Periode::depuis($request->query->get('jours'))));
    }

    // ---------------------------------------------------------------- Rattachement d'un mineur

    #[Route('/moi/rattachement', name: 'api_moi_rattachement', methods: ['POST', 'PUT'])]
    public function demanderRattachement(Request $request, UtilisateurRepository $utilisateurs, Notifieur $notifieur): JsonResponse
    {
        $moi = $this->moi();
        if (!$moi->estMineur()) {
            throw $this->interdit('Seul un compte de moins de 18 ans demande un rattachement.');
        }
        $adulte = $utilisateurs->parPseudo(self::texte($this->lireJson($request)['pseudo'] ?? null));
        if (null === $adulte || $adulte->estMineur() || !$adulte->estActif() || $adulte === $moi) {
            throw $this->introuvable('Aucun adulte ne correspond à ce nom d\'utilisateur.');
        }

        $rattachement = $moi->getRattachement();
        if (StatutDemande::ACCEPTEE === $rattachement?->getStatut()) {
            throw $this->regle('Ton rattachement est déjà accepté.');
        }
        $creation = null === $rattachement;
        if ($creation) {
            $rattachement = new Rattachement($moi, $adulte);
            $this->em->persist($rattachement);
        } else {
            $this->notifications->retirer($rattachement->getAdulte(), TypeNotification::RATTACHEMENT_DEMANDE->value, ['mineur' => $moi->getPseudo()]);
            $rattachement->setAdulte($adulte);
        }
        $this->valider($rattachement, ['adulte' => 'pseudo']);
        $this->em->flush();
        $notifieur->notifier($adulte, TypeNotification::RATTACHEMENT_DEMANDE, $moi, ['rattachementId' => $rattachement->getId(), 'mineur' => $moi->getPseudo()]);
        $this->em->flush();

        return $creation ? $this->cree($this->presenterMoi($moi)) : $this->json($this->presenterMoi($moi));
    }

    #[Route('/moi/rattachement', name: 'api_moi_rattachement_annuler', methods: ['DELETE'])]
    public function annulerRattachement(): JsonResponse
    {
        $moi = $this->moi();
        $rattachement = $moi->getRattachement();
        if (null === $rattachement) {
            throw $this->introuvable();
        }
        if (StatutDemande::ACCEPTEE === $rattachement->getStatut()) {
            throw $this->regle('Ton rattachement est déjà accepté.');
        }
        $this->notifications->retirer($rattachement->getAdulte(), TypeNotification::RATTACHEMENT_DEMANDE->value, ['mineur' => $moi->getPseudo()]);
        $moi->setRattachement(null);
        $this->em->remove($rattachement);
        $this->em->flush();

        return $this->vide();
    }

    /**
     * Demandes de rattachement reçues par un adulte.
     */
    #[Route('/moi/rattachements', name: 'api_moi_rattachements', methods: ['GET'])]
    public function rattachementsRecus(RattachementRepository $rattachements): JsonResponse
    {
        $moi = $this->moi();

        return $this->json(array_map(fn (Rattachement $r) => [
            'id' => $r->getId(),
            'mineur' => $this->presentateur->membre($r->getMineur()),
            'statut' => $r->getStatut()->value,
            'createdAt' => $r->getCreatedAt()->format(\DATE_ATOM),
        ], $rattachements->findBy(['adulte' => $moi], ['createdAt' => 'DESC'])));
    }

    /**
     * L'adulte accepte : le lien est créé et le mineur rejoint tous les logements de l'adulte.
     */
    #[Route('/rattachements/{id}/acceptation', name: 'api_rattachement_accepter', requirements: ['id' => '\d+'], methods: ['POST'])]
    public function accepterRattachement(int $id, RattachementRepository $rattachements, Notifieur $notifieur): JsonResponse
    {
        $moi = $this->moi();
        $rattachement = $rattachements->find($id);
        if (null === $rattachement || $rattachement->getAdulte() !== $moi) {
            throw $this->introuvable();
        }
        if (StatutDemande::ACCEPTEE === $rattachement->getStatut()) {
            throw $this->regle('Ce rattachement est déjà accepté.');
        }
        $mineur = $rattachement->getMineur();
        $rattachement->accepter();
        foreach ($moi->getLogements() as $logement) {
            $logement->ajouterMembre($mineur);
        }
        $this->notifications->retirer($moi, TypeNotification::RATTACHEMENT_DEMANDE->value, ['rattachementId' => $rattachement->getId()]);
        $notifieur->notifier($mineur, TypeNotification::RATTACHEMENT_ACCEPTE, $moi);
        $this->em->flush();

        return $this->json(['id' => $rattachement->getId(), 'statut' => $rattachement->getStatut()->value, 'mineur' => $this->presentateur->membre($mineur)]);
    }

    #[Route('/rattachements/{id}', name: 'api_rattachement_refuser', requirements: ['id' => '\d+'], methods: ['DELETE'])]
    public function refuserRattachement(int $id, RattachementRepository $rattachements, Notifieur $notifieur): JsonResponse
    {
        $moi = $this->moi();
        $rattachement = $rattachements->find($id);
        if (null === $rattachement || $rattachement->getAdulte() !== $moi) {
            throw $this->introuvable();
        }
        if (StatutDemande::ACCEPTEE === $rattachement->getStatut()) {
            throw $this->regle('Ce rattachement est déjà accepté.');
        }
        $mineur = $rattachement->getMineur();
        $mineur->setRattachement(null);
        $this->notifications->retirer($moi, TypeNotification::RATTACHEMENT_DEMANDE->value, ['rattachementId' => $rattachement->getId()]);
        $this->em->remove($rattachement);
        $notifieur->notifier($mineur, TypeNotification::RATTACHEMENT_REFUSE, $moi);
        $this->em->flush();

        return $this->vide();
    }

    /**
     * @return array<string, mixed>
     */
    private function presenterMoi(Utilisateur $moi): array
    {
        return $this->presentateur->moi($moi, [
            'notificationsNonLues' => $this->notifications->compterNonLues($moi),
            'messagesNonLus' => $this->conversations->compterNonLus($moi),
        ]);
    }

    private static function date(mixed $valeur): ?\DateTimeImmutable
    {
        if (!\is_string($valeur)) {
            return null;
        }
        $date = \DateTimeImmutable::createFromFormat('!Y-m-d', $valeur);

        return false === $date || $date->format('Y-m-d') !== $valeur ? null : $date;
    }
}
