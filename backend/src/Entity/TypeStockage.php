<?php

namespace App\Entity;

use App\Repository\TypeStockageRepository;
use Doctrine\ORM\Mapping as ORM;
use Symfony\Bridge\Doctrine\Validator\Constraints\UniqueEntity;
use Symfony\Component\Validator\Constraints as Assert;

/**
 * Type de stockage (Armoire, Commode…), liste fixe gérée par l'administrateur.
 */
#[ORM\Entity(repositoryClass: TypeStockageRepository::class)]
#[ORM\UniqueConstraint(name: 'uniq_type_stockage_nom', columns: ['nom'])]
#[UniqueEntity(fields: ['nom'], message: 'Ce type existe déjà.')]
class TypeStockage
{
    #[ORM\Id]
    #[ORM\GeneratedValue]
    #[ORM\Column]
    private ?int $id = null;

    #[ORM\Column(length: 50)]
    #[Assert\NotBlank]
    #[Assert\Length(max: 50)]
    private ?string $nom = null;

    #[ORM\Column(type: 'smallint', options: ['default' => 0])]
    private int $position = 0;

    public function getId(): ?int
    {
        return $this->id;
    }

    public function getNom(): ?string
    {
        return $this->nom;
    }

    public function setNom(string $nom): static
    {
        $this->nom = trim($nom);

        return $this;
    }

    public function getPosition(): int
    {
        return $this->position;
    }

    public function setPosition(int $position): static
    {
        $this->position = $position;

        return $this;
    }
}
