<?php

namespace App\Security;

use App\Entity\Utilisateur;
use App\Enum\StatutCompte;
use Symfony\Component\Security\Core\Authentication\Token\TokenInterface;
use Symfony\Component\Security\Core\Exception\CustomUserMessageAccountStatusException;
use Symfony\Component\Security\Core\User\UserCheckerInterface;
use Symfony\Component\Security\Core\User\UserInterface;

/**
 * Refuse la connexion d'un compte bloqué ou banni par l'administrateur.
 */
final class VerificateurCompte implements UserCheckerInterface
{
    public const MESSAGE_BLOQUE = 'Ton compte a été bloqué par l\'administrateur.';
    public const MESSAGE_BANNI = 'Ton compte a été banni par l\'administrateur.';

    public static function message(Utilisateur $utilisateur): ?string
    {
        return match ($utilisateur->getStatut()) {
            StatutCompte::BLOQUE => self::MESSAGE_BLOQUE,
            StatutCompte::BANNI => self::MESSAGE_BANNI,
            StatutCompte::ACTIF => null,
        };
    }

    public function checkPreAuth(UserInterface $user): void
    {
        if ($user instanceof Utilisateur && null !== $message = self::message($user)) {
            throw new CustomUserMessageAccountStatusException($message);
        }
    }

    public function checkPostAuth(UserInterface $user, ?TokenInterface $token = null): void
    {
    }
}
