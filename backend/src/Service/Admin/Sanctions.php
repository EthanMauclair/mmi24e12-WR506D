<?php

namespace App\Service\Admin;

use App\Api\RegleMetierException;
use App\Entity\Utilisateur;
use App\Enum\ActionJournal;
use App\Enum\DomaineJournal;
use App\Enum\StatutCompte;
use App\Service\Compte\SuppressionCompte;
use App\Service\Journal;
use Doctrine\ORM\EntityManagerInterface;

/**
 * Sanctions de l'administrateur sur un compte, toutes inscrites au journal :
 * bloquer (réversible), débloquer, bannir (définitif, l'e-mail ne peut plus resservir), supprimer.
 * Un administrateur ne sanctionne ni lui-même ni un autre administrateur.
 */
final class Sanctions
{
    public function __construct(
        private readonly EntityManagerInterface $em,
        private readonly Journal $journal,
        private readonly SuppressionCompte $suppression,
    ) {
    }

    public function bloquer(Utilisateur $admin, Utilisateur $membre): void
    {
        $this->verifier($admin, $membre);
        if (StatutCompte::BANNI === $membre->getStatut()) {
            throw new RegleMetierException('Ce compte est déjà banni.');
        }
        $membre->setStatut(StatutCompte::BLOQUE);
        $this->journal->ecrire($admin, DomaineJournal::COMPTES, ActionJournal::BLOQUE, Journal::compte($membre));
    }

    public function debloquer(Utilisateur $admin, Utilisateur $membre): void
    {
        $this->verifier($admin, $membre);
        if (StatutCompte::BLOQUE !== $membre->getStatut()) {
            throw new RegleMetierException('Ce compte n\'est pas bloqué.');
        }
        $membre->setStatut(StatutCompte::ACTIF);
        $this->journal->ecrire($admin, DomaineJournal::COMPTES, ActionJournal::DEBLOQUE, Journal::compte($membre));
    }

    public function bannir(Utilisateur $admin, Utilisateur $membre): void
    {
        $this->verifier($admin, $membre);
        $membre->setStatut(StatutCompte::BANNI);
        $this->journal->ecrire($admin, DomaineJournal::COMPTES, ActionJournal::BANNI, Journal::compte($membre));
    }

    public function supprimer(Utilisateur $admin, Utilisateur $membre): void
    {
        if ($admin === $membre) {
            throw new RegleMetierException('Tu ne peux pas supprimer ton propre compte depuis le back office.');
        }
        $this->journal->ecrire($admin, DomaineJournal::COMPTES, ActionJournal::SUPPRIME, Journal::compte($membre));
        $this->em->flush();
        $this->suppression->supprimer($membre);
    }

    private function verifier(Utilisateur $admin, Utilisateur $membre): void
    {
        if ($admin === $membre) {
            throw new RegleMetierException('Tu ne peux pas te sanctionner toi-même.');
        }
        if ($membre->estAdmin()) {
            throw new RegleMetierException('Un administrateur ne peut pas être bloqué ni banni.');
        }
    }
}
