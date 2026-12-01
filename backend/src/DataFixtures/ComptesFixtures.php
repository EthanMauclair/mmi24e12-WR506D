<?php

namespace App\DataFixtures;

use App\Entity\Utilisateur;
use Doctrine\Bundle\FixturesBundle\Fixture;
use Doctrine\Bundle\FixturesBundle\FixtureGroupInterface;
use Doctrine\Persistence\ObjectManager;
use Symfony\Component\PasswordHasher\Hasher\UserPasswordHasherInterface;

/**
 * Les deux comptes d'un site vierge : l'administrateur et un membre classique, sans logement ni article.
 * Mot de passe MOT_DE_PASSE (développement uniquement).
 */
class ComptesFixtures extends Fixture implements FixtureGroupInterface
{
    public const MOT_DE_PASSE = 'penderie2026';

    public function __construct(private readonly UserPasswordHasherInterface $hacheur)
    {
    }

    public static function getGroups(): array
    {
        return ['base', 'demo'];
    }

    public function load(ObjectManager $manager): void
    {
        $manager->persist($this->compte('admin', 'Admin', 'admin@penderie.fr', ['ROLE_ADMIN']));
        $manager->persist($this->compte('membre', 'Membre', 'membre@penderie.fr', []));
        $manager->flush();
    }

    /**
     * @param list<string> $roles
     */
    private function compte(string $pseudo, string $prenom, string $email, array $roles): Utilisateur
    {
        $utilisateur = (new Utilisateur())
            ->setPseudo($pseudo)
            ->setPrenom($prenom)
            ->setEmail($email)
            ->setDateNaissance(new \DateTimeImmutable('1995-06-15'))
            ->setRoles($roles)
            ->setMotDePasse('');
        $utilisateur->setMotDePasse($this->hacheur->hashPassword($utilisateur, self::MOT_DE_PASSE));
        $this->addReference('compte-'.$pseudo, $utilisateur);

        return $utilisateur;
    }
}
