<?php

namespace App\Entity;

use App\Repository\PretRepository;
use App\Validator\UnSeulPretEnCours;
use Doctrine\DBAL\Types\Types;
use Doctrine\ORM\Mapping as ORM;
use Symfony\Component\Validator\Constraints as Assert;
use Symfony\Component\Validator\Context\ExecutionContextInterface;

/**
 * Prêt d'un article à un membre ou à une personne sans compte (nom saisi).
 */
#[ORM\Entity(repositoryClass: PretRepository::class)]
#[UnSeulPretEnCours]
class Pret
{
    #[ORM\Id]
    #[ORM\GeneratedValue]
    #[ORM\Column]
    private ?int $id = null;

    #[ORM\ManyToOne]
    #[ORM\JoinColumn(nullable: false, onDelete: 'CASCADE')]
    private ?Article $article = null;

    #[ORM\ManyToOne]
    #[ORM\JoinColumn(nullable: false, onDelete: 'CASCADE')]
    private ?Utilisateur $preteur = null;

    #[ORM\ManyToOne]
    #[ORM\JoinColumn(nullable: true, onDelete: 'SET NULL')]
    private ?Utilisateur $emprunteur = null;

    /** Pseudo de l'emprunteur, ou nom saisi : toujours rempli */
    #[ORM\Column(length: 100)]
    #[Assert\NotBlank(message: 'Indique à qui tu prêtes cet article.')]
    #[Assert\Length(max: 100)]
    private ?string $emprunteurNom = null;

    #[ORM\Column(length: 500, nullable: true)]
    #[Assert\Length(max: 500)]
    private ?string $note = null;

    /** Remplie automatiquement, non modifiable */
    #[ORM\Column(type: Types::DATE_IMMUTABLE)]
    private \DateTimeImmutable $datePret;

    #[ORM\Column(type: Types::DATE_IMMUTABLE, nullable: true)]
    private ?\DateTimeImmutable $dateRetourPrevue = null;

    #[ORM\Column(type: Types::DATE_IMMUTABLE, nullable: true)]
    private ?\DateTimeImmutable $dateRetourReelle = null;

    public function __construct()
    {
        $this->datePret = new \DateTimeImmutable('today');
    }

    #[Assert\Callback]
    public function validerDates(ExecutionContextInterface $context): void
    {
        if (null !== $this->dateRetourPrevue && $this->dateRetourPrevue < $this->datePret) {
            $context->buildViolation('La date de retour prévue ne peut pas être avant la date du prêt.')->atPath('dateRetourPrevue')->addViolation();
        }
        if (null !== $this->dateRetourReelle && $this->dateRetourReelle < $this->datePret) {
            $context->buildViolation('La date de retour ne peut pas être avant la date du prêt.')->atPath('dateRetourReelle')->addViolation();
        }
    }

    public function estEnCours(): bool
    {
        return null === $this->dateRetourReelle;
    }

    public function estEnRetard(): bool
    {
        return $this->estEnCours() && null !== $this->dateRetourPrevue && $this->dateRetourPrevue < new \DateTimeImmutable('today');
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

    public function getPreteur(): ?Utilisateur
    {
        return $this->preteur;
    }

    public function setPreteur(Utilisateur $preteur): static
    {
        $this->preteur = $preteur;

        return $this;
    }

    public function getEmprunteur(): ?Utilisateur
    {
        return $this->emprunteur;
    }

    public function setEmprunteur(?Utilisateur $emprunteur): static
    {
        $this->emprunteur = $emprunteur;
        if (null !== $emprunteur) {
            $this->emprunteurNom = '@'.$emprunteur->getPseudo();
        }

        return $this;
    }

    public function getEmprunteurNom(): ?string
    {
        return $this->emprunteurNom;
    }

    public function setEmprunteurNom(string $emprunteurNom): static
    {
        $this->emprunteurNom = trim($emprunteurNom);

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

    public function getDatePret(): \DateTimeImmutable
    {
        return $this->datePret;
    }

    /** Réservé aux fixtures de démonstration */
    public function setDatePret(\DateTimeImmutable $datePret): static
    {
        $this->datePret = $datePret;

        return $this;
    }

    public function getDateRetourPrevue(): ?\DateTimeImmutable
    {
        return $this->dateRetourPrevue;
    }

    public function setDateRetourPrevue(?\DateTimeImmutable $dateRetourPrevue): static
    {
        $this->dateRetourPrevue = $dateRetourPrevue;

        return $this;
    }

    public function getDateRetourReelle(): ?\DateTimeImmutable
    {
        return $this->dateRetourReelle;
    }

    public function setDateRetourReelle(?\DateTimeImmutable $dateRetourReelle): static
    {
        $this->dateRetourReelle = $dateRetourReelle;

        return $this;
    }
}
