<?php

namespace App\Service;

use App\Entity\JournalAdmin;
use App\Entity\Utilisateur;
use App\Enum\ActionJournal;
use App\Enum\DomaineJournal;
use Doctrine\ORM\EntityManagerInterface;

/**
 * Écrit une ligne dans le journal des actions de l'administrateur (l'appelant enregistre avec flush()).
 */
final class Journal
{
    public function __construct(private readonly EntityManagerInterface $em)
    {
    }

    public function ecrire(Utilisateur $administrateur, DomaineJournal $domaine, ActionJournal $action, string $cible): void
    {
        $this->em->persist(new JournalAdmin($administrateur, $domaine, $action, $cible));
    }

    public static function compte(Utilisateur $membre): string
    {
        return 'Compte @'.$membre->getPseudo();
    }
}
