<?php

namespace App\Entity;

use App\Repository\LikeLookRepository;
use Doctrine\ORM\Mapping as ORM;

#[ORM\Entity(repositoryClass: LikeLookRepository::class)]
#[ORM\UniqueConstraint(name: 'uniq_like_look', columns: ['utilisateur_id', 'look_id'])]
class LikeLook
{
    #[ORM\Id]
    #[ORM\GeneratedValue]
    #[ORM\Column]
    private ?int $id = null;

    #[ORM\ManyToOne]
    #[ORM\JoinColumn(nullable: false, onDelete: 'CASCADE')]
    private Utilisateur $utilisateur;

    #[ORM\ManyToOne]
    #[ORM\JoinColumn(nullable: false, onDelete: 'CASCADE')]
    private Look $look;

    #[ORM\Column]
    private \DateTimeImmutable $createdAt;

    public function __construct(Utilisateur $utilisateur, Look $look)
    {
        $this->utilisateur = $utilisateur;
        $this->look = $look;
        $this->createdAt = new \DateTimeImmutable();
    }

    public function getId(): ?int
    {
        return $this->id;
    }

    public function getUtilisateur(): Utilisateur
    {
        return $this->utilisateur;
    }

    public function getLook(): Look
    {
        return $this->look;
    }

    public function getCreatedAt(): \DateTimeImmutable
    {
        return $this->createdAt;
    }

    /** Réservé aux fixtures de démonstration */
    public function setCreatedAt(\DateTimeImmutable $createdAt): static
    {
        $this->createdAt = $createdAt;

        return $this;
    }
}
