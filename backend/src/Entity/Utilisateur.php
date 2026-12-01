<?php

namespace App\Entity;

use App\Enum\StatutCompte;
use App\Enum\StatutDemande;
use App\Repository\UtilisateurRepository;
use Doctrine\Common\Collections\ArrayCollection;
use Doctrine\Common\Collections\Collection;
use Doctrine\DBAL\Types\Types;
use Doctrine\ORM\Mapping as ORM;
use Symfony\Bridge\Doctrine\Validator\Constraints\UniqueEntity;
use Symfony\Component\Security\Core\User\PasswordAuthenticatedUserInterface;
use Symfony\Component\Security\Core\User\UserInterface;
use Symfony\Component\Validator\Constraints as Assert;

#[ORM\Entity(repositoryClass: UtilisateurRepository::class)]
#[ORM\UniqueConstraint(name: 'uniq_utilisateur_email', columns: ['email'])]
#[ORM\UniqueConstraint(name: 'uniq_utilisateur_pseudo', columns: ['pseudo'])]
#[UniqueEntity(fields: ['email'], message: 'Cette adresse e-mail est déjà utilisée.')]
#[UniqueEntity(fields: ['pseudo'], message: 'Ce nom d\'utilisateur est déjà pris.')]
class Utilisateur implements UserInterface, PasswordAuthenticatedUserInterface
{
    public const LANGUES = ['fr', 'en', 'pt'];

    #[ORM\Id]
    #[ORM\GeneratedValue]
    #[ORM\Column]
    private ?int $id = null;

    #[ORM\Column(length: 180)]
    #[Assert\NotBlank]
    #[Assert\Email]
    #[Assert\Length(max: 180)]
    private ?string $email = null;

    /**
     * @var list<string>
     */
    #[ORM\Column]
    private array $roles = [];

    #[ORM\Column(length: 255)]
    private ?string $motDePasse = null;

    #[ORM\Column(length: 50)]
    #[Assert\NotBlank]
    #[Assert\Length(max: 50)]
    private ?string $prenom = null;

    /** « Nom d'utilisateur » : il apparaît dans l'adresse du profil et sous la forme @pseudo */
    #[ORM\Column(length: 30)]
    #[Assert\NotBlank]
    #[Assert\Length(min: 3, max: 30)]
    #[Assert\Regex(pattern: '/^[a-z0-9._-]+$/', message: 'Utilise uniquement des lettres minuscules sans accent, des chiffres, des points, des tirets ou des tirets bas.')]
    private ?string $pseudo = null;

    #[ORM\Column(type: Types::DATE_IMMUTABLE)]
    #[Assert\NotNull]
    #[Assert\LessThan('today')]
    private ?\DateTimeImmutable $dateNaissance = null;

    #[ORM\Column(length: 255, nullable: true)]
    #[Assert\Length(max: 255)]
    private ?string $avatar = null;

    #[ORM\Column(length: 500, nullable: true)]
    #[Assert\Length(max: 500)]
    private ?string $bio = null;

    #[ORM\Column(options: ['default' => false])]
    private bool $estPrive = false;

    #[ORM\Column(length: 2, options: ['default' => 'fr'])]
    #[Assert\Choice(choices: self::LANGUES)]
    private string $langue = 'fr';

    /** Dernière ville du générateur de looks, avec ses coordonnées pour la météo */
    #[ORM\Column(length: 100, nullable: true)]
    #[Assert\Length(max: 100)]
    private ?string $ville = null;

    #[ORM\Column(type: Types::DECIMAL, precision: 8, scale: 5, nullable: true)]
    private ?string $latitude = null;

    #[ORM\Column(type: Types::DECIMAL, precision: 8, scale: 5, nullable: true)]
    private ?string $longitude = null;

    #[ORM\Column(enumType: StatutCompte::class, options: ['default' => 'ACTIF'])]
    private StatutCompte $statut = StatutCompte::ACTIF;

    #[ORM\Column]
    private \DateTimeImmutable $conditionsAccepteesAt;

    #[ORM\Column]
    private \DateTimeImmutable $createdAt;

    /** Mise à jour à chaque connexion */
    #[ORM\Column(nullable: true)]
    private ?\DateTimeImmutable $derniereConnexionAt = null;

    /**
     * @var Collection<int, MembreLogement>
     */
    #[ORM\OneToMany(targetEntity: MembreLogement::class, mappedBy: 'utilisateur')]
    private Collection $appartenances;

    /** Demande de rattachement d'un mineur à un adulte */
    #[ORM\OneToOne(targetEntity: Rattachement::class, mappedBy: 'mineur')]
    private ?Rattachement $rattachement = null;

    public function __construct()
    {
        $this->createdAt = new \DateTimeImmutable();
        $this->conditionsAccepteesAt = new \DateTimeImmutable();
        $this->appartenances = new ArrayCollection();
    }

    public function estMineur(): bool
    {
        return null !== $this->dateNaissance && $this->dateNaissance > new \DateTimeImmutable('today -18 years');
    }

    /** Mineur dont le rattachement n'est pas (encore) accepté : il peut tout consulter mais rien modifier */
    public function estEnLectureSeule(): bool
    {
        return $this->estMineur() && StatutDemande::ACCEPTEE !== $this->rattachement?->getStatut();
    }

    /** L'adulte qui a accepté le rattachement de ce mineur */
    public function getAdulteReferent(): ?Utilisateur
    {
        return StatutDemande::ACCEPTEE === $this->rattachement?->getStatut() ? $this->rattachement->getAdulte() : null;
    }

    public function estAdmin(): bool
    {
        return \in_array('ROLE_ADMIN', $this->roles, true);
    }

    public function estActif(): bool
    {
        return StatutCompte::ACTIF === $this->statut;
    }

    /**
     * @return list<Logement>
     */
    public function getLogements(): array
    {
        return array_values(array_map(static fn (MembreLogement $m) => $m->getLogement(), $this->appartenances->toArray()));
    }

    public function getId(): ?int
    {
        return $this->id;
    }

    public function getEmail(): ?string
    {
        return $this->email;
    }

    public function setEmail(string $email): static
    {
        $this->email = mb_strtolower(trim($email));

        return $this;
    }

    public function getUserIdentifier(): string
    {
        return (string) $this->email;
    }

    /**
     * @return list<string>
     */
    public function getRoles(): array
    {
        return array_values(array_unique([...$this->roles, 'ROLE_USER']));
    }

    /**
     * @param list<string> $roles
     */
    public function setRoles(array $roles): static
    {
        $this->roles = array_values($roles);

        return $this;
    }

    public function getPassword(): ?string
    {
        return $this->motDePasse;
    }

    public function setMotDePasse(string $motDePasse): static
    {
        $this->motDePasse = $motDePasse;

        return $this;
    }

    #[\Deprecated]
    public function eraseCredentials(): void
    {
        // @deprecated, à supprimer lors du passage à Symfony 8
    }

    public function getPrenom(): ?string
    {
        return $this->prenom;
    }

    public function setPrenom(string $prenom): static
    {
        $this->prenom = trim($prenom);

        return $this;
    }

    public function getPseudo(): ?string
    {
        return $this->pseudo;
    }

    public function setPseudo(string $pseudo): static
    {
        $this->pseudo = mb_strtolower(trim($pseudo));

        return $this;
    }

    public function getDateNaissance(): ?\DateTimeImmutable
    {
        return $this->dateNaissance;
    }

    public function setDateNaissance(?\DateTimeImmutable $dateNaissance): static
    {
        $this->dateNaissance = $dateNaissance;

        return $this;
    }

    public function getAvatar(): ?string
    {
        return $this->avatar;
    }

    public function setAvatar(?string $avatar): static
    {
        $this->avatar = $avatar;

        return $this;
    }

    public function getBio(): ?string
    {
        return $this->bio;
    }

    public function setBio(?string $bio): static
    {
        $bio = null === $bio ? null : trim($bio);
        $this->bio = '' === $bio ? null : $bio;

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

    public function getLangue(): string
    {
        return $this->langue;
    }

    public function setLangue(string $langue): static
    {
        $this->langue = $langue;

        return $this;
    }

    public function getVille(): ?string
    {
        return $this->ville;
    }

    public function getLatitude(): ?float
    {
        return null === $this->latitude ? null : (float) $this->latitude;
    }

    public function getLongitude(): ?float
    {
        return null === $this->longitude ? null : (float) $this->longitude;
    }

    public function setPosition(?string $ville, ?float $latitude, ?float $longitude): static
    {
        $this->ville = null === $ville ? null : mb_substr($ville, 0, 100);
        $this->latitude = null === $latitude ? null : number_format($latitude, 5, '.', '');
        $this->longitude = null === $longitude ? null : number_format($longitude, 5, '.', '');

        return $this;
    }

    public function getStatut(): StatutCompte
    {
        return $this->statut;
    }

    public function setStatut(StatutCompte $statut): static
    {
        $this->statut = $statut;

        return $this;
    }

    public function getConditionsAccepteesAt(): \DateTimeImmutable
    {
        return $this->conditionsAccepteesAt;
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

    public function getDerniereConnexionAt(): ?\DateTimeImmutable
    {
        return $this->derniereConnexionAt;
    }

    public function setDerniereConnexionAt(?\DateTimeImmutable $derniereConnexionAt): static
    {
        $this->derniereConnexionAt = $derniereConnexionAt;

        return $this;
    }

    /**
     * @return Collection<int, MembreLogement>
     */
    public function getAppartenances(): Collection
    {
        return $this->appartenances;
    }

    public function getRattachement(): ?Rattachement
    {
        return $this->rattachement;
    }

    public function setRattachement(?Rattachement $rattachement): static
    {
        $this->rattachement = $rattachement;

        return $this;
    }
}
