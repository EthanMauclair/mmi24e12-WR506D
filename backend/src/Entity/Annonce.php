<?php

namespace App\Entity;

use App\Enum\EtatArticle;
use App\Enum\StatutAnnonce;
use App\Repository\AnnonceRepository;
use App\Validator\UneSeuleAnnonceActive;
use Doctrine\DBAL\Types\Types;
use Doctrine\ORM\Mapping as ORM;
use Symfony\Component\Validator\Constraints as Assert;

/**
 * Mise en vente d'un article à prix fixe : en vente › réservée › vendue (ou retirée).
 */
#[ORM\Entity(repositoryClass: AnnonceRepository::class)]
#[ORM\Index(name: 'idx_annonce_statut', columns: ['statut'])]
#[UneSeuleAnnonceActive]
class Annonce
{
    #[ORM\Id]
    #[ORM\GeneratedValue]
    #[ORM\Column]
    private ?int $id = null;

    #[ORM\ManyToOne]
    #[ORM\JoinColumn(nullable: false, onDelete: 'CASCADE')]
    private ?Article $article = null;

    #[ORM\Column(type: Types::DECIMAL, precision: 8, scale: 2)]
    #[Assert\NotBlank(message: 'Indique un prix.')]
    #[Assert\Positive(message: 'Le prix doit être supérieur à 0.')]
    #[Assert\LessThan(value: 1000000, message: 'Ce prix est trop élevé.')]
    private ?string $prix = null;

    #[ORM\Column(enumType: EtatArticle::class)]
    #[Assert\NotNull(message: 'Choisis l\'état de l\'article.')]
    private ?EtatArticle $etat = null;

    #[ORM\Column(enumType: StatutAnnonce::class, options: ['default' => 'EN_VENTE'])]
    private StatutAnnonce $statut = StatutAnnonce::EN_VENTE;

    /** La personne qui réserve, puis achète */
    #[ORM\ManyToOne]
    #[ORM\JoinColumn(nullable: true, onDelete: 'SET NULL')]
    private ?Utilisateur $acheteur = null;

    #[ORM\Column]
    private \DateTimeImmutable $createdAt;

    #[ORM\Column(nullable: true)]
    private ?\DateTimeImmutable $reserveeAt = null;

    #[ORM\Column(nullable: true)]
    private ?\DateTimeImmutable $vendueAt = null;

    #[ORM\Column(nullable: true)]
    private ?\DateTimeImmutable $retireeAt = null;

    public function __construct()
    {
        $this->createdAt = new \DateTimeImmutable();
    }

    /** En vente ou réservée */
    public function estActive(): bool
    {
        return \in_array($this->statut, [StatutAnnonce::EN_VENTE, StatutAnnonce::RESERVEE], true);
    }

    public function getVendeur(): ?Utilisateur
    {
        return $this->article?->getProprietaire();
    }

    public function reserver(Utilisateur $acheteur): void
    {
        $this->statut = StatutAnnonce::RESERVEE;
        $this->acheteur = $acheteur;
        $this->reserveeAt = new \DateTimeImmutable();
    }

    public function annulerReservation(): void
    {
        $this->statut = StatutAnnonce::EN_VENTE;
        $this->acheteur = null;
        $this->reserveeAt = null;
    }

    public function marquerVendue(): void
    {
        $this->statut = StatutAnnonce::VENDUE;
        $this->vendueAt = new \DateTimeImmutable();
    }

    public function retirer(): void
    {
        $this->statut = StatutAnnonce::RETIREE;
        $this->retireeAt = new \DateTimeImmutable();
    }

    public function getId(): ?int
    {
        return $this->id;
    }

    public function getArticle(): ?Article
    {
        return $this->article;
    }

    public function setArticle(Article $article): static
    {
        $this->article = $article;

        return $this;
    }

    public function getPrix(): ?string
    {
        return $this->prix;
    }

    public function setPrix(string|float|null $prix): static
    {
        $this->prix = null === $prix ? null : (string) $prix;

        return $this;
    }

    public function getEtat(): ?EtatArticle
    {
        return $this->etat;
    }

    public function setEtat(?EtatArticle $etat): static
    {
        $this->etat = $etat;

        return $this;
    }

    public function getStatut(): StatutAnnonce
    {
        return $this->statut;
    }

    public function getAcheteur(): ?Utilisateur
    {
        return $this->acheteur;
    }

    public function getCreatedAt(): \DateTimeImmutable
    {
        return $this->createdAt;
    }

    public function setCreatedAt(\DateTimeImmutable $createdAt): static
    {
        $this->createdAt = $createdAt;

        return $this;
    }

    public function getReserveeAt(): ?\DateTimeImmutable
    {
        return $this->reserveeAt;
    }

    public function getVendueAt(): ?\DateTimeImmutable
    {
        return $this->vendueAt;
    }

    /** Réservé aux fixtures de démonstration */
    public function setVendueAt(?\DateTimeImmutable $vendueAt): static
    {
        $this->vendueAt = $vendueAt;

        return $this;
    }

    public function getRetireeAt(): ?\DateTimeImmutable
    {
        return $this->retireeAt;
    }
}
