<?php

namespace App\Entity;

use App\Enum\Climat;
use App\Enum\FamilleCategorie;
use App\Enum\ZoneTenue;
use App\Repository\CategorieRepository;
use Doctrine\ORM\Mapping as ORM;
use Symfony\Bridge\Doctrine\Validator\Constraints\UniqueEntity;
use Symfony\Component\Validator\Constraints as Assert;
use Symfony\Component\Validator\Context\ExecutionContextInterface;

/**
 * Catégorie d'article (liste plate gérée par l'administrateur).
 * La famille décide des détails demandés sur la fiche ; la zone et le climat servent au générateur de looks.
 */
#[ORM\Entity(repositoryClass: CategorieRepository::class)]
#[ORM\UniqueConstraint(name: 'uniq_categorie_nom', columns: ['nom'])]
#[UniqueEntity(fields: ['nom'], message: 'Cette catégorie existe déjà.')]
class Categorie
{
    /** Champs demandés sur la fiche, par famille */
    public const CHAMPS = [
        'VETEMENT' => ['marque', 'couleur', 'matiere', 'taille'],
        'ACCESSOIRE' => ['marque', 'modele', 'couleur', 'matiere'],
        'LIVRE' => ['auteur'],
        'VINYLE' => ['artiste'],
        'AUTRE' => [],
    ];

    #[ORM\Id]
    #[ORM\GeneratedValue]
    #[ORM\Column]
    private ?int $id = null;

    #[ORM\Column(length: 80)]
    #[Assert\NotBlank(message: 'Donne un nom à la catégorie.')]
    #[Assert\Length(max: 80)]
    private ?string $nom = null;

    #[ORM\Column(enumType: FamilleCategorie::class)]
    #[Assert\NotNull(message: 'Choisis une famille.')]
    private ?FamilleCategorie $famille = null;

    #[ORM\Column(enumType: ZoneTenue::class, nullable: true)]
    private ?ZoneTenue $zoneTenue = null;

    #[ORM\Column(enumType: Climat::class, options: ['default' => 'TOUS'])]
    private Climat $climat = Climat::TOUS;

    #[Assert\Callback]
    public function validerZone(ExecutionContextInterface $context): void
    {
        if ($this->estPortable() && null === $this->zoneTenue) {
            $context->buildViolation('Choisis la zone de tenue de cette catégorie.')->atPath('zoneTenue')->addViolation();
        }
    }

    /** Vêtement ou accessoire : peut entrer dans un look */
    public function estPortable(): bool
    {
        return \in_array($this->famille, [FamilleCategorie::VETEMENT, FamilleCategorie::ACCESSOIRE], true);
    }

    /**
     * @return list<string>
     */
    public function getChamps(): array
    {
        return null === $this->famille ? [] : self::CHAMPS[$this->famille->value];
    }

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

    public function getFamille(): ?FamilleCategorie
    {
        return $this->famille;
    }

    public function setFamille(?FamilleCategorie $famille): static
    {
        $this->famille = $famille;

        return $this;
    }

    public function getZoneTenue(): ?ZoneTenue
    {
        return $this->zoneTenue;
    }

    public function setZoneTenue(?ZoneTenue $zoneTenue): static
    {
        $this->zoneTenue = $zoneTenue;

        return $this;
    }

    public function getClimat(): Climat
    {
        return $this->climat;
    }

    public function setClimat(Climat $climat): static
    {
        $this->climat = $climat;

        return $this;
    }
}
