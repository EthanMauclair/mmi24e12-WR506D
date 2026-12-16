<?php

namespace App\Entity;

use App\Repository\FavoriAnnonceRepository;
use Doctrine\ORM\Mapping as ORM;

/**
 * Annonce du marché gardée en favori par un membre.
 */
#[ORM\Entity(repositoryClass: FavoriAnnonceRepository::class)]
#[ORM\UniqueConstraint(name: 'uniq_favori_annonce', columns: ['utilisateur_id', 'annonce_id'])]
class FavoriAnnonce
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
    private Annonce $annonce;

    #[ORM\Column]
    private \DateTimeImmutable $createdAt;

    public function __construct(Utilisateur $utilisateur, Annonce $annonce)
    {
        $this->utilisateur = $utilisateur;
        $this->annonce = $annonce;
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

    public function getAnnonce(): Annonce
    {
        return $this->annonce;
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
