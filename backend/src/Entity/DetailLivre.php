<?php

namespace App\Entity;

use App\Repository\DetailLivreRepository;
use Doctrine\ORM\Mapping as ORM;
use Symfony\Component\Validator\Constraints as Assert;

#[ORM\Entity(repositoryClass: DetailLivreRepository::class)]
class DetailLivre
{
    #[ORM\Id]
    #[ORM\OneToOne]
    #[ORM\JoinColumn(nullable: false, onDelete: 'CASCADE')]
    private Article $article;

    #[ORM\Column(length: 150, nullable: true)]
    #[Assert\Length(max: 150)]
    private ?string $auteur = null;

    /** Rempli par le scan du code-barres */
    #[ORM\Column(length: 13, nullable: true)]
    #[Assert\Length(max: 13)]
    private ?string $isbn = null;

    public function __construct(Article $article)
    {
        $this->article = $article;
    }

    public function getArticle(): Article
    {
        return $this->article;
    }

    public function getAuteur(): ?string
    {
        return $this->auteur;
    }

    public function setAuteur(?string $auteur): static
    {
        $auteur = null === $auteur ? null : trim($auteur);
        $this->auteur = '' === $auteur ? null : $auteur;

        return $this;
    }

    public function getIsbn(): ?string
    {
        return $this->isbn;
    }

    public function setIsbn(?string $isbn): static
    {
        $this->isbn = '' === $isbn ? null : $isbn;

        return $this;
    }
}
