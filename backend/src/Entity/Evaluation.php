<?php

namespace App\Entity;

use App\Repository\EvaluationRepository;
use Doctrine\DBAL\Types\Types;
use Doctrine\ORM\Mapping as ORM;
use Symfony\Component\Validator\Constraints as Assert;

/**
 * Avis de l'acheteur sur le vendeur après une vente conclue : une note de 1 à 5 et un commentaire facultatif.
 * Une seule évaluation par annonce. Elle survit à la suppression de l'article vendu, pour qu'un vendeur
 * ne puisse pas effacer une mauvaise note.
 */
#[ORM\Entity(repositoryClass: EvaluationRepository::class)]
#[ORM\UniqueConstraint(name: 'uniq_evaluation_annonce', columns: ['annonce_id'])]
class Evaluation
{
    #[ORM\Id]
    #[ORM\GeneratedValue]
    #[ORM\Column]
    private ?int $id = null;

    #[ORM\OneToOne]
    #[ORM\JoinColumn(nullable: true, onDelete: 'SET NULL')]
    private ?Annonce $annonce;

    /** L'acheteur */
    #[ORM\ManyToOne]
    #[ORM\JoinColumn(nullable: false, onDelete: 'CASCADE')]
    private Utilisateur $auteur;

    /** Le vendeur évalué */
    #[ORM\ManyToOne]
    #[ORM\JoinColumn(nullable: false, onDelete: 'CASCADE')]
    private Utilisateur $vendeur;

    #[ORM\Column(type: Types::SMALLINT)]
    #[Assert\NotNull(message: 'Choisis une note de 1 à 5.')]
    #[Assert\Range(notInRangeMessage: 'Choisis une note de 1 à 5.', min: 1, max: 5)]
    private ?int $note;

    #[ORM\Column(length: 500, nullable: true)]
    #[Assert\Length(max: 500, maxMessage: 'Ton commentaire est trop long (500 caractères au maximum).')]
    private ?string $commentaire;

    #[ORM\Column]
    private \DateTimeImmutable $createdAt;

    public function __construct(Annonce $annonce, Utilisateur $auteur, ?int $note, ?string $commentaire = null)
    {
        $this->annonce = $annonce;
        $this->auteur = $auteur;
        $this->vendeur = $annonce->getVendeur();
        $this->note = $note;
        $this->commentaire = $commentaire;
        $this->createdAt = new \DateTimeImmutable();
    }

    public function getId(): ?int
    {
        return $this->id;
    }

    public function getAnnonce(): ?Annonce
    {
        return $this->annonce;
    }

    public function getAuteur(): Utilisateur
    {
        return $this->auteur;
    }

    public function getVendeur(): Utilisateur
    {
        return $this->vendeur;
    }

    public function getNote(): ?int
    {
        return $this->note;
    }

    public function getCommentaire(): ?string
    {
        return $this->commentaire;
    }

    public function getCreatedAt(): \DateTimeImmutable
    {
        return $this->createdAt;
    }

    /** Réservé aux fixtures de démonstration */
    public function setCreatedAt(\DateTimeImmutable $createdAt): static
    {
        $this->createdAt = $createdAt;

        return $this;
    }
}
