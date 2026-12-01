<?php

namespace App\Service;

use App\Entity\Notification;
use App\Entity\Utilisateur;
use App\Enum\TypeNotification;
use Doctrine\ORM\EntityManagerInterface;

/**
 * Crée les notifications des membres (l'appelant enregistre avec flush()).
 */
final class Notifieur
{
    public function __construct(private readonly EntityManagerInterface $em)
    {
    }

    /**
     * @param array<string, mixed> $donnees identifiants et libellés utiles à l'affichage
     */
    public function notifier(Utilisateur $destinataire, TypeNotification $type, ?Utilisateur $acteur = null, array $donnees = []): void
    {
        // On ne se notifie pas soi-même
        if ($destinataire === $acteur) {
            return;
        }
        $this->em->persist(new Notification($destinataire, $type, $acteur, $donnees));
    }
}
