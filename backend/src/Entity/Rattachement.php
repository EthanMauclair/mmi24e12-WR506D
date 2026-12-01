<?php

namespace App\Entity;

use App\Enum\StatutDemande;
use App\Repository\RattachementRepository;
use Doctrine\ORM\Mapping as ORM;
use Symfony\Component\Validator\Constraints as Assert;
use Symfony\Component\Validator\Context\ExecutionContextInterface;

/**
 * Demande d'un mineur à un adulte. Refusée ou annulée, elle est supprimée.
 */
#[ORM\Entity(repositoryClass: RattachementRepository::class)]
class Rattachement
{
    #[ORM\Id]
    #[ORM\GeneratedValue]
    #[ORM\Column]
    private ?int $id = null;

    #[ORM\OneToOne(inversedBy: 'rattachement')]
    #[ORM\JoinColumn(nullable: false, unique: true, onDelete: 'CASCADE')]
    private ?Utilisateur $mineur = null;

    #[ORM\ManyToOne]
    #[ORM\JoinColumn(nullable: false, onDelete: 'CASCADE')]
    private ?Utilisateur $adulte = null;

    #[ORM\Column(enumType: StatutDemande::class)]
    private StatutDemande $statut = StatutDemande::EN_ATTENTE;

    #[ORM\Column]
    private \DateTimeImmutable $createdAt;

    #[ORM\Column(nullable: true)]
    private ?\DateTimeImmutable $accepteeAt = null;

    public function __construct(Utilisateur $mineur, Utilisateur $adulte)
    {
        $this->mineur = $mineur;
        $this->adulte = $adulte;
        $this->createdAt = new \DateTimeImmutable();
        $mineur->setRattachement($this);
    }

    #[Assert\Callback]
    public function valider(ExecutionContextInterface $context): void
    {
        if ($this->adulte === $this->mineur) {
            $context->buildViolation('Tu ne peux pas te rattacher à toi-même.')->atPath('adulte')->addViolation();
        } elseif ($this->adulte?->estMineur()) {
            $context->buildViolation('Ce compte n\'est pas celui d\'un adulte.')->atPath('adulte')->addViolation();
        }
    }

    public function accepter(): static
    {
        $this->statut = StatutDemande::ACCEPTEE;
        $this->accepteeAt = new \DateTimeImmutable();

        return $this;
    }

    public function getId(): ?int
    {
        return $this->id;
    }

    public function getMineur(): Utilisateur
    {
        return $this->mineur;
    }

    public function getAdulte(): Utilisateur
    {
        return $this->adulte;
    }

    public function setAdulte(Utilisateur $adulte): static
    {
        $this->adulte = $adulte;
        $this->createdAt = new \DateTimeImmutable();

        return $this;
    }

    public function getStatut(): StatutDemande
    {
        return $this->statut;
    }

    public function getCreatedAt(): \DateTimeImmutable
    {
        return $this->createdAt;
    }

    public function getAccepteeAt(): ?\DateTimeImmutable
    {
        return $this->accepteeAt;
    }
}
