<?php

namespace App\Entity;

use App\Repository\ReinitialisationMotDePasseRepository;
use Doctrine\ORM\Mapping as ORM;

/**
 * Lien « mot de passe oublié ». Seule l'empreinte SHA-256 du jeton est stockée : le jeton en clair
 * n'existe que dans l'e-mail envoyé.
 */
#[ORM\Entity(repositoryClass: ReinitialisationMotDePasseRepository::class)]
#[ORM\UniqueConstraint(name: 'uniq_reinitialisation_jeton', columns: ['jeton_hache'])]
class ReinitialisationMotDePasse
{
    public const DUREE = '+1 hour';

    #[ORM\Id]
    #[ORM\GeneratedValue]
    #[ORM\Column]
    private ?int $id = null;

    #[ORM\ManyToOne]
    #[ORM\JoinColumn(nullable: false, onDelete: 'CASCADE')]
    private Utilisateur $utilisateur;

    #[ORM\Column(length: 64)]
    private string $jetonHache;

    #[ORM\Column]
    private \DateTimeImmutable $expireAt;

    #[ORM\Column(nullable: true)]
    private ?\DateTimeImmutable $utiliseAt = null;

    #[ORM\Column]
    private \DateTimeImmutable $createdAt;

    public function __construct(Utilisateur $utilisateur, string $jeton)
    {
        $this->utilisateur = $utilisateur;
        $this->jetonHache = self::hacher($jeton);
        $this->createdAt = new \DateTimeImmutable();
        $this->expireAt = $this->createdAt->modify(self::DUREE);
    }

    public static function hacher(string $jeton): string
    {
        return hash('sha256', $jeton);
    }

    public function estValide(): bool
    {
        return null === $this->utiliseAt && $this->expireAt > new \DateTimeImmutable();
    }

    public function utiliser(): void
    {
        $this->utiliseAt = new \DateTimeImmutable();
    }

    public function getId(): ?int
    {
        return $this->id;
    }

    public function getUtilisateur(): Utilisateur
    {
        return $this->utilisateur;
    }

    public function getExpireAt(): \DateTimeImmutable
    {
        return $this->expireAt;
    }

    public function getCreatedAt(): \DateTimeImmutable
    {
        return $this->createdAt;
    }
}
