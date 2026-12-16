<?php

namespace App\Entity;

use App\Enum\DecisionSignalement;
use App\Enum\MotifSignalement;
use App\Enum\StatutSignalement;
use App\Enum\TypeCible;
use App\Repository\SignalementRepository;
use Doctrine\ORM\Mapping as ORM;
use Symfony\Component\Validator\Constraints as Assert;

/**
 * Signalement d'un profil, d'un look publié, d'une annonce ou d'un commentaire.
 * La cible est désignée par son type et son identifiant, sans clé étrangère : le signalement survit
 * à la suppression du contenu, et l'extrait garde une trace de ce qui a été signalé.
 */
#[ORM\Entity(repositoryClass: SignalementRepository::class)]
#[ORM\Index(name: 'idx_signalement_cible', columns: ['cible_type', 'cible_id'])]
class Signalement
{
    #[ORM\Id]
    #[ORM\GeneratedValue]
    #[ORM\Column]
    private ?int $id = null;

    #[ORM\ManyToOne]
    #[ORM\JoinColumn(nullable: true, onDelete: 'SET NULL')]
    private ?Utilisateur $signaleur = null;

    #[ORM\Column(enumType: TypeCible::class)]
    private TypeCible $cibleType;

    #[ORM\Column]
    private int $cibleId;

    /** Auteur du contenu, ou le compte signalé */
    #[ORM\ManyToOne]
    #[ORM\JoinColumn(nullable: true, onDelete: 'SET NULL')]
    private ?Utilisateur $membreSignale = null;

    #[ORM\Column(length: 255)]
    private string $extrait;

    #[ORM\Column(enumType: MotifSignalement::class)]
    #[Assert\NotNull(message: 'Choisis un motif.')]
    private ?MotifSignalement $motif = null;

    /** « precision » est un mot réservé de MariaDB : la colonne s'appelle precision_motif */
    #[ORM\Column(name: 'precision_motif', length: 500, nullable: true)]
    #[Assert\Length(max: 500)]
    private ?string $precision = null;

    #[ORM\Column(enumType: StatutSignalement::class, options: ['default' => 'OUVERT'])]
    private StatutSignalement $statut = StatutSignalement::OUVERT;

    #[ORM\Column(enumType: DecisionSignalement::class, nullable: true)]
    private ?DecisionSignalement $decision = null;

    #[ORM\ManyToOne]
    #[ORM\JoinColumn(nullable: true, onDelete: 'SET NULL')]
    private ?Utilisateur $traitePar = null;

    #[ORM\Column]
    private \DateTimeImmutable $createdAt;

    #[ORM\Column(nullable: true)]
    private ?\DateTimeImmutable $traiteAt = null;

    public function __construct(?Utilisateur $signaleur, TypeCible $cibleType, int $cibleId, ?Utilisateur $membreSignale, string $extrait)
    {
        $this->signaleur = $signaleur;
        $this->cibleType = $cibleType;
        $this->cibleId = $cibleId;
        $this->membreSignale = $membreSignale;
        $this->extrait = mb_substr($extrait, 0, 255);
        $this->createdAt = new \DateTimeImmutable();
    }

    public function traiter(DecisionSignalement $decision, Utilisateur $administrateur): void
    {
        $this->statut = StatutSignalement::TRAITE;
        $this->decision = $decision;
        $this->traitePar = $administrateur;
        $this->traiteAt = new \DateTimeImmutable();
    }

    /** Réservé aux fixtures de démonstration */
    public function setCreatedAt(\DateTimeImmutable $createdAt): static
    {
        $this->createdAt = $createdAt;

        return $this;
    }

    public function estOuvert(): bool
    {
        return StatutSignalement::OUVERT === $this->statut;
    }

    public function getId(): ?int
    {
        return $this->id;
    }

    public function getSignaleur(): ?Utilisateur
    {
        return $this->signaleur;
    }

    public function getCibleType(): TypeCible
    {
        return $this->cibleType;
    }

    public function getCibleId(): int
    {
        return $this->cibleId;
    }

    public function getMembreSignale(): ?Utilisateur
    {
        return $this->membreSignale;
    }

    public function getExtrait(): string
    {
        return $this->extrait;
    }

    public function getMotif(): ?MotifSignalement
    {
        return $this->motif;
    }

    public function setMotif(?MotifSignalement $motif): static
    {
        $this->motif = $motif;

        return $this;
    }

    public function getPrecision(): ?string
    {
        return $this->precision;
    }

    public function setPrecision(?string $precision): static
    {
        $precision = null === $precision ? null : trim($precision);
        $this->precision = '' === $precision ? null : $precision;

        return $this;
    }

    public function getStatut(): StatutSignalement
    {
        return $this->statut;
    }

    public function getDecision(): ?DecisionSignalement
    {
        return $this->decision;
    }

    public function getTraitePar(): ?Utilisateur
    {
        return $this->traitePar;
    }

    public function getCreatedAt(): \DateTimeImmutable
    {
        return $this->createdAt;
    }

    public function getTraiteAt(): ?\DateTimeImmutable
    {
        return $this->traiteAt;
    }
}
