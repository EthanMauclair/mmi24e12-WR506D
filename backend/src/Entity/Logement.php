<?php

namespace App\Entity;

use App\Enum\RoleLogement;
use App\Repository\LogementRepository;
use Doctrine\Common\Collections\ArrayCollection;
use Doctrine\Common\Collections\Collection;
use Doctrine\ORM\Mapping as ORM;
use Symfony\Component\Validator\Constraints as Assert;

/**
 * Un logement n'a pas de propriétaire : tous ses membres adultes ont les mêmes droits.
 */
#[ORM\Entity(repositoryClass: LogementRepository::class)]
#[ORM\UniqueConstraint(name: 'uniq_logement_code_invitation', columns: ['code_invitation'])]
class Logement
{
    #[ORM\Id]
    #[ORM\GeneratedValue]
    #[ORM\Column]
    private ?int $id = null;

    #[ORM\Column(length: 100)]
    #[Assert\NotBlank(message: 'Donne un nom à ton logement.')]
    #[Assert\Length(max: 100)]
    private ?string $nom = null;

    /** Partie aléatoire du lien d'invitation */
    #[ORM\Column(length: 32)]
    private string $codeInvitation;

    #[ORM\Column]
    private \DateTimeImmutable $createdAt;

    /**
     * @var Collection<int, MembreLogement>
     */
    #[ORM\OneToMany(targetEntity: MembreLogement::class, mappedBy: 'logement', cascade: ['persist'], orphanRemoval: true)]
    #[ORM\OrderBy(['createdAt' => 'ASC'])]
    private Collection $membres;

    /**
     * @var Collection<int, Piece>
     */
    #[ORM\OneToMany(targetEntity: Piece::class, mappedBy: 'logement', cascade: ['persist'], orphanRemoval: true)]
    #[ORM\OrderBy(['createdAt' => 'ASC', 'id' => 'ASC'])]
    private Collection $pieces;

    /**
     * @var Collection<int, InvitationLogement>
     */
    #[ORM\OneToMany(targetEntity: InvitationLogement::class, mappedBy: 'logement', cascade: ['persist'], orphanRemoval: true)]
    private Collection $invitations;

    public function __construct()
    {
        $this->createdAt = new \DateTimeImmutable();
        $this->codeInvitation = bin2hex(random_bytes(16));
        $this->membres = new ArrayCollection();
        $this->pieces = new ArrayCollection();
        $this->invitations = new ArrayCollection();
    }

    public function membreDe(Utilisateur $utilisateur): ?MembreLogement
    {
        foreach ($this->membres as $membre) {
            if ($membre->getUtilisateur() === $utilisateur) {
                return $membre;
            }
        }

        return null;
    }

    public function estMembre(Utilisateur $utilisateur): bool
    {
        return null !== $this->membreDe($utilisateur);
    }

    public function estAdulte(Utilisateur $utilisateur): bool
    {
        return RoleLogement::ADULTE === $this->membreDe($utilisateur)?->getRole();
    }

    /**
     * @return list<Utilisateur>
     */
    public function getAdultes(): array
    {
        return array_values(array_map(
            static fn (MembreLogement $m) => $m->getUtilisateur(),
            array_filter($this->membres->toArray(), static fn (MembreLogement $m) => RoleLogement::ADULTE === $m->getRole()),
        ));
    }

    public function ajouterMembre(Utilisateur $utilisateur): MembreLogement
    {
        $membre = $this->membreDe($utilisateur);
        if (null === $membre) {
            $membre = new MembreLogement($this, $utilisateur);
            $this->membres->add($membre);
            $utilisateur->getAppartenances()->add($membre);
        }

        return $membre;
    }

    public function retirerMembre(MembreLogement $membre): void
    {
        $this->membres->removeElement($membre);
        $membre->getUtilisateur()->getAppartenances()->removeElement($membre);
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

    public function getCodeInvitation(): string
    {
        return $this->codeInvitation;
    }

    public function getCreatedAt(): \DateTimeImmutable
    {
        return $this->createdAt;
    }

    /**
     * @return Collection<int, MembreLogement>
     */
    public function getMembres(): Collection
    {
        return $this->membres;
    }

    /**
     * @return Collection<int, Piece>
     */
    public function getPieces(): Collection
    {
        return $this->pieces;
    }

    public function addPiece(Piece $piece): static
    {
        if (!$this->pieces->contains($piece)) {
            $this->pieces->add($piece);
            $piece->setLogement($this);
        }

        return $this;
    }

    /**
     * @return Collection<int, InvitationLogement>
     */
    public function getInvitations(): Collection
    {
        return $this->invitations;
    }
}
