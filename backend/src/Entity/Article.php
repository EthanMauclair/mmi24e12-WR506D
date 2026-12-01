<?php

namespace App\Entity;

use App\Enum\ModeAjout;
use App\Enum\StatutArticle;
use App\Repository\ArticleRepository;
use Doctrine\Common\Collections\ArrayCollection;
use Doctrine\Common\Collections\Collection;
use Doctrine\ORM\Mapping as ORM;
use Symfony\Component\Validator\Constraints as Assert;
use Symfony\Component\Validator\Context\ExecutionContextInterface;

/**
 * Objet physique unique, toujours rangé dans une pièce (le stockage est facultatif).
 * Pendant une vente, la pièce et le stockage sont conservés pour qu'il retrouve sa place si la vente est retirée.
 */
#[ORM\Entity(repositoryClass: ArticleRepository::class)]
#[ORM\HasLifecycleCallbacks]
#[ORM\Index(name: 'idx_article_statut', columns: ['statut'])]
class Article
{
    #[ORM\Id]
    #[ORM\GeneratedValue]
    #[ORM\Column]
    private ?int $id = null;

    #[ORM\ManyToOne]
    #[ORM\JoinColumn(nullable: false, onDelete: 'CASCADE')]
    private ?Logement $logement = null;

    #[ORM\ManyToOne]
    #[ORM\JoinColumn(nullable: false, onDelete: 'CASCADE')]
    private ?Utilisateur $proprietaire = null;

    #[ORM\ManyToOne]
    #[ORM\JoinColumn(nullable: false, onDelete: 'CASCADE')]
    #[Assert\NotNull(message: 'Choisis une pièce.')]
    private ?Piece $piece = null;

    #[ORM\ManyToOne]
    #[ORM\JoinColumn(nullable: true, onDelete: 'SET NULL')]
    private ?Stockage $stockage = null;

    #[ORM\ManyToOne]
    #[ORM\JoinColumn(nullable: false, onDelete: 'RESTRICT')]
    #[Assert\NotNull(message: 'Choisis une catégorie.')]
    private ?Categorie $categorie = null;

    #[ORM\Column(length: 150)]
    #[Assert\NotBlank(message: 'Donne un nom à l\'article.')]
    #[Assert\Length(max: 150)]
    private ?string $titre = null;

    #[ORM\Column(length: 1000, nullable: true)]
    #[Assert\Length(max: 1000)]
    private ?string $note = null;

    #[ORM\Column(options: ['default' => false])]
    private bool $estPrive = false;

    #[ORM\Column(enumType: StatutArticle::class, options: ['default' => 'RANGE'])]
    private StatutArticle $statut = StatutArticle::RANGE;

    #[ORM\Column(enumType: ModeAjout::class)]
    private ModeAjout $modeAjout = ModeAjout::MANUEL;

    #[ORM\Column]
    private \DateTimeImmutable $createdAt;

    #[ORM\Column]
    private \DateTimeImmutable $updatedAt;

    /**
     * @var Collection<int, PhotoArticle>
     */
    #[ORM\OneToMany(targetEntity: PhotoArticle::class, mappedBy: 'article', cascade: ['persist'], orphanRemoval: true)]
    #[ORM\OrderBy(['position' => 'ASC'])]
    private Collection $photos;

    public function __construct()
    {
        $this->createdAt = new \DateTimeImmutable();
        $this->updatedAt = new \DateTimeImmutable();
        $this->photos = new ArrayCollection();
    }

    #[ORM\PreUpdate]
    public function mettreAJourDate(): void
    {
        $this->updatedAt = new \DateTimeImmutable();
    }

    #[Assert\Callback]
    public function validerEmplacement(ExecutionContextInterface $context): void
    {
        if (null !== $this->piece && null !== $this->logement && $this->piece->getLogement() !== $this->logement) {
            $context->buildViolation('Cette pièce n\'appartient pas à ce logement.')->atPath('piece')->addViolation();
        }
        if (null !== $this->stockage && $this->stockage->getPiece() !== $this->piece) {
            $context->buildViolation('Ce stockage n\'est pas dans cette pièce.')->atPath('stockage')->addViolation();
        }
        if (null !== $this->proprietaire && null !== $this->logement && !$this->logement->estMembre($this->proprietaire)) {
            $context->buildViolation('Le propriétaire doit être membre du logement.')->atPath('proprietaire')->addViolation();
        }
    }

    /** Dans la Collection du profil : rangé et non privé */
    public function estDansCollection(): bool
    {
        return StatutArticle::RANGE === $this->statut && !$this->estPrive;
    }

    public function estRange(): bool
    {
        return StatutArticle::RANGE === $this->statut;
    }

    /** Place l'article dans une pièce, et éventuellement un stockage de cette pièce */
    public function ranger(Piece $piece, ?Stockage $stockage): static
    {
        $this->piece = $piece;
        $this->logement = $piece->getLogement();
        $this->stockage = $stockage;

        return $this;
    }

    public function getId(): ?int
    {
        return $this->id;
    }

    public function getLogement(): ?Logement
    {
        return $this->logement;
    }

    public function getProprietaire(): ?Utilisateur
    {
        return $this->proprietaire;
    }

    public function setProprietaire(Utilisateur $proprietaire): static
    {
        $this->proprietaire = $proprietaire;

        return $this;
    }

    public function getPiece(): ?Piece
    {
        return $this->piece;
    }

    public function getStockage(): ?Stockage
    {
        return $this->stockage;
    }

    public function getCategorie(): ?Categorie
    {
        return $this->categorie;
    }

    public function setCategorie(?Categorie $categorie): static
    {
        $this->categorie = $categorie;

        return $this;
    }

    public function getTitre(): ?string
    {
        return $this->titre;
    }

    public function setTitre(string $titre): static
    {
        $this->titre = trim($titre);

        return $this;
    }

    public function getNote(): ?string
    {
        return $this->note;
    }

    public function setNote(?string $note): static
    {
        $note = null === $note ? null : trim($note);
        $this->note = '' === $note ? null : $note;

        return $this;
    }

    public function isEstPrive(): bool
    {
        return $this->estPrive;
    }

    public function setEstPrive(bool $estPrive): static
    {
        $this->estPrive = $estPrive;

        return $this;
    }

    public function getStatut(): StatutArticle
    {
        return $this->statut;
    }

    /** Réservé aux services de prêt et de vente : jamais écrit depuis une requête */
    public function setStatut(StatutArticle $statut): static
    {
        $this->statut = $statut;

        return $this;
    }

    public function getModeAjout(): ModeAjout
    {
        return $this->modeAjout;
    }

    public function setModeAjout(ModeAjout $modeAjout): static
    {
        $this->modeAjout = $modeAjout;

        return $this;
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

    public function getUpdatedAt(): \DateTimeImmutable
    {
        return $this->updatedAt;
    }

    /**
     * @return Collection<int, PhotoArticle>
     */
    public function getPhotos(): Collection
    {
        return $this->photos;
    }

    public function getPremierePhoto(): ?string
    {
        $photo = $this->photos->first();

        return false === $photo ? null : $photo->getChemin();
    }

    public function addPhoto(PhotoArticle $photo): static
    {
        if (!$this->photos->contains($photo)) {
            $photo->setPosition($this->photos->count());
            $this->photos->add($photo);
            $photo->setArticle($this);
        }

        return $this;
    }

    public function removePhoto(PhotoArticle $photo): static
    {
        $this->photos->removeElement($photo);

        return $this;
    }
}
