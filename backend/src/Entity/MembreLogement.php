<?php

namespace App\Entity;

use App\Enum\RoleLogement;
use App\Repository\MembreLogementRepository;
use Doctrine\ORM\Mapping as ORM;

/**
 * Habitant d'un logement. Son rôle découle de son âge : ADULTE ou MINEUR.
 */
#[ORM\Entity(repositoryClass: MembreLogementRepository::class)]
#[ORM\UniqueConstraint(name: 'uniq_membre_logement', columns: ['logement_id', 'utilisateur_id'])]
class MembreLogement
{
    #[ORM\Id]
    #[ORM\GeneratedValue]
    #[ORM\Column]
    private ?int $id = null;

    #[ORM\ManyToOne(inversedBy: 'membres')]
    #[ORM\JoinColumn(nullable: false, onDelete: 'CASCADE')]
    private Logement $logement;

    #[ORM\ManyToOne(inversedBy: 'appartenances')]
    #[ORM\JoinColumn(nullable: false, onDelete: 'CASCADE')]
    private Utilisateur $utilisateur;

    #[ORM\Column(enumType: RoleLogement::class)]
    private RoleLogement $role;

    #[ORM\Column]
    private \DateTimeImmutable $createdAt;

    public function __construct(Logement $logement, Utilisateur $utilisateur)
    {
        $this->logement = $logement;
        $this->utilisateur = $utilisateur;
        $this->role = $utilisateur->estMineur() ? RoleLogement::MINEUR : RoleLogement::ADULTE;
        $this->createdAt = new \DateTimeImmutable();
    }

    public function getId(): ?int
    {
        return $this->id;
    }

    public function getLogement(): Logement
    {
        return $this->logement;
    }

    public function getUtilisateur(): Utilisateur
    {
        return $this->utilisateur;
    }

    public function getRole(): RoleLogement
    {
        return $this->role;
    }

    public function setRole(RoleLogement $role): static
    {
        $this->role = $role;

        return $this;
    }

    public function getCreatedAt(): \DateTimeImmutable
    {
        return $this->createdAt;
    }
}
