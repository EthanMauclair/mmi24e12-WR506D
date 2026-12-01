<?php

namespace App\Service\Admin;

use App\Entity\Utilisateur;
use App\Enum\ActionJournal;
use App\Enum\DomaineJournal;
use App\Enum\StatutArticle;
use App\Enum\TypeCible;
use App\Enum\TypeNotification;
use App\Repository\AnnonceRepository;
use App\Repository\CommentaireRepository;
use App\Repository\LookRepository;
use App\Service\Journal;
use App\Service\Notifieur;
use App\Service\Photo\TraitementPhoto;
use Doctrine\ORM\EntityManagerInterface;

/**
 * Suppression d'un contenu par l'administrateur : look, annonce (retirée), commentaire, photo ou bio d'un profil.
 * L'auteur est notifié et l'action est inscrite au journal.
 */
final class Moderation
{
    public function __construct(
        private readonly EntityManagerInterface $em,
        private readonly Journal $journal,
        private readonly Notifieur $notifieur,
        private readonly LookRepository $looks,
        private readonly AnnonceRepository $annonces,
        private readonly CommentaireRepository $commentaires,
        private readonly TraitementPhoto $photos,
    ) {
    }

    /**
     * @return bool false si le contenu n'existe plus (déjà supprimé)
     */
    public function supprimerContenu(Utilisateur $admin, TypeCible $type, int $id): bool
    {
        switch ($type) {
            case TypeCible::LOOK:
                $look = $this->looks->find($id);
                if (null === $look) {
                    return false;
                }
                $this->tracer($admin, $look->getCreateur(), 'LOOK', 'Look « '.$look->getTitre().' »', (string) $look->getTitre());
                $this->em->remove($look);

                return true;
            case TypeCible::ANNONCE:
                $annonce = $this->annonces->find($id);
                if (null === $annonce || !$annonce->estActive()) {
                    return false;
                }
                if (null !== $annonce->getAcheteur()) {
                    $this->notifieur->notifier($annonce->getAcheteur(), TypeNotification::RESERVATION_ANNULEE, null, ['annonceId' => $annonce->getId(), 'titre' => $annonce->getArticle()->getTitre()]);
                }
                $annonce->retirer();
                $annonce->getArticle()->setStatut(StatutArticle::RANGE);
                $this->tracer($admin, $annonce->getVendeur(), 'ANNONCE', 'Annonce « '.$annonce->getArticle()->getTitre().' »', (string) $annonce->getArticle()->getTitre());

                return true;
            case TypeCible::COMMENTAIRE:
                $commentaire = $this->commentaires->find($id);
                if (null === $commentaire) {
                    return false;
                }
                $extrait = mb_substr((string) $commentaire->getContenu(), 0, 80);
                $this->tracer($admin, $commentaire->getAuteur(), 'COMMENTAIRE', 'Commentaire « '.$extrait.' »', $extrait);
                $this->em->remove($commentaire);

                return true;
            case TypeCible::PROFIL:
                return false;
        }
    }

    public function retirerAvatar(Utilisateur $admin, Utilisateur $membre): void
    {
        $this->photos->supprimer($membre->getAvatar());
        $membre->setAvatar(null);
        $this->tracer($admin, $membre, 'AVATAR', 'Photo de profil', null);
    }

    public function retirerBio(Utilisateur $admin, Utilisateur $membre): void
    {
        $membre->setBio(null);
        $this->tracer($admin, $membre, 'BIO', 'Bio', null);
    }

    private function tracer(Utilisateur $admin, Utilisateur $auteur, string $type, string $libelle, ?string $titre): void
    {
        $this->journal->ecrire($admin, DomaineJournal::SIGNALEMENTS, ActionJournal::SUPPRIME, $libelle.' de @'.$auteur->getPseudo());
        $this->notifieur->notifier($auteur, TypeNotification::CONTENU_SUPPRIME, null, ['type' => $type, 'titre' => $titre]);
    }
}
