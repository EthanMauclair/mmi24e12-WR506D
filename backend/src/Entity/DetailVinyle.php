<?php

namespace App\Entity;

use App\Repository\DetailVinyleRepository;
use Doctrine\ORM\Mapping as ORM;
use Symfony\Component\Validator\Constraints as Assert;

#[ORM\Entity(repositoryClass: DetailVinyleRepository::class)]
class DetailVinyle
{
    #[ORM\Id]
    #[ORM\OneToOne]
    #[ORM\JoinColumn(nullable: false, onDelete: 'CASCADE')]
    private Article $article;

    #[ORM\Column(length: 150, nullable: true)]
    #[Assert\Length(max: 150)]
    private ?string $artiste = null;

    /** Rempli par le scan du code-barres */
    #[ORM\Column(length: 13, nullable: true)]
    #[Assert\Length(max: 13)]
    private ?string $ean = null;

    public function __construct(Article $article)
    {
        $this->article = $article;
    }

    public function getArticle(): Article
    {
        return $this->article;
    }

    public function getArtiste(): ?string
    {
        return $this->artiste;
    }

    public function setArtiste(?string $artiste): static
    {
        $artiste = null === $artiste ? null : trim($artiste);
        $this->artiste = '' === $artiste ? null : $artiste;

        return $this;
    }

    public function getEan(): ?string
    {
        return $this->ean;
    }

    public function setEan(?string $ean): static
    {
        $this->ean = '' === $ean ? null : $ean;

        return $this;
    }
}
