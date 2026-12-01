<?php

namespace App\Entity;

use App\Enum\StatutLook;
use App\Repository\LookRepository;
use Doctrine\Common\Collections\ArrayCollection;
use Doctrine\Common\Collections\Collection;
use Doctrine\ORM\Mapping as ORM;
use Symfony\Component\Validator\Constraints as Assert;
use Symfony\Component\Validator\Context\ExecutionContextInterface;

/**
 * Ensemble d'articles de son créateur, en brouillon ou publié.
 */
#[ORM\Entity(repositoryClass: LookRepository::class)]
class Look
{
    #[ORM\Id]
    #[ORM\GeneratedValue]
    #[ORM\Column]
    private ?int $id = null;

    #[ORM\ManyToOne]
    #[ORM\JoinColumn(nullable: false, onDelete: 'CASCADE')]
    private ?Utilisateur $createur = null;

    #[ORM\Column(length: 100)]
    #[Assert\NotBlank(message: 'Donne un nom à ton look.')]
    #[Assert\Length(max: 100)]
    private ?string $titre = null;

    #[ORM\Column(enumType: StatutLook::class, options: ['default' => 'BROUILLON'])]
    private StatutLook $statut = StatutLook::BROUILLON;

    /** Pourquoi un look publié est repassé en brouillon ; vidé à la publication */
    #[ORM\Column(length: 255, nullable: true)]
    private ?string $motifBrouillon = null;

    #[ORM\Column]
    private \DateTimeImmutable $createdAt;

    #[ORM\Column(nullable: true)]
    private ?\DateTimeImmutable $publieAt = null;

    /**
     * @var Collection<int, Article>
     */
    #[ORM\ManyToMany(targetEntity: Article::class)]
    #[ORM\JoinTable(name: 'look_article')]
    #[ORM\JoinColumn(onDelete: 'CASCADE')]
    #[ORM\InverseJoinColumn(onDelete: 'CASCADE')]
    private Collection $articles;

    public function __construct()
    {
        $this->createdAt = new \DateTimeImmutable();
        $this->articles = new ArrayCollection();
    }

    #[Assert\Callback]
    public function validerArticles(ExecutionContextInterface $context): void
    {
        if ($this->articles->isEmpty()) {
            $context->buildViolation('Un look contient au moins un article.')->atPath('articles')->addViolation();
        }
        foreach ($this->articles as $article) {
            if ($article->getProprietaire() !== $this->createur) {
                $context->buildViolation('Un look ne contient que tes propres articles.')->atPath('articles')->addViolation();
                break;
            }
            if (!$article->estDansCollection()) {
                $context->buildViolation('« %titre% » n\'est plus disponible pour un look.')
                    ->setParameter('%titre%', (string) $article->getTitre())
                    ->atPath('articles')->addViolation();
                break;
            }
        }
    }

    public function estPublie(): bool
    {
        return StatutLook::PUBLIE === $this->statut;
    }

    public function publier(): static
    {
        $this->statut = StatutLook::PUBLIE;
        $this->publieAt = new \DateTimeImmutable();
        $this->motifBrouillon = null;

        return $this;
    }

    public function repasserEnBrouillon(?string $motif = null): static
    {
        $this->statut = StatutLook::BROUILLON;
        $this->motifBrouillon = $motif;

        return $this;
    }

    public function getId(): ?int
    {
        return $this->id;
    }

    public function getCreateur(): ?Utilisateur
    {
        return $this->createur;
    }

    public function setCreateur(Utilisateur $createur): static
    {
        $this->createur = $createur;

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

    public function getStatut(): StatutLook
    {
        return $this->statut;
    }

    public function getMotifBrouillon(): ?string
    {
        return $this->motifBrouillon;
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

    public function getPublieAt(): ?\DateTimeImmutable
    {
        return $this->publieAt;
    }

    public function setPublieAt(?\DateTimeImmutable $publieAt): static
    {
        $this->publieAt = $publieAt;

        return $this;
    }

    /**
     * @return Collection<int, Article>
     */
    public function getArticles(): Collection
    {
        return $this->articles;
    }

    public function addArticle(Article $article): static
    {
        if (!$this->articles->contains($article)) {
            $this->articles->add($article);
        }

        return $this;
    }

    public function removeArticle(Article $article): static
    {
        $this->articles->removeElement($article);

        return $this;
    }
}
