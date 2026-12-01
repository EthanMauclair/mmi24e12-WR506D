<?php

namespace App\Entity;

use App\Enum\TypeNotification;
use App\Repository\NotificationRepository;
use Doctrine\ORM\Mapping as ORM;

#[ORM\Entity(repositoryClass: NotificationRepository::class)]
#[ORM\Index(name: 'idx_notification_destinataire', columns: ['destinataire_id', 'created_at'])]
class Notification
{
    #[ORM\Id]
    #[ORM\GeneratedValue]
    #[ORM\Column]
    private ?int $id = null;

    #[ORM\ManyToOne]
    #[ORM\JoinColumn(nullable: false, onDelete: 'CASCADE')]
    private Utilisateur $destinataire;

    #[ORM\Column(enumType: TypeNotification::class)]
    private TypeNotification $type;

    /** Qui a déclenché la notification */
    #[ORM\ManyToOne]
    #[ORM\JoinColumn(nullable: true, onDelete: 'SET NULL')]
    private ?Utilisateur $acteur = null;

    /**
     * Identifiants et libellés utiles à l'affichage, ex. {"articleId": 12, "titre": "Veste en jean"}.
     *
     * @var array<string, mixed>
     */
    #[ORM\Column]
    private array $donnees;

    #[ORM\Column]
    private \DateTimeImmutable $createdAt;

    #[ORM\Column(nullable: true)]
    private ?\DateTimeImmutable $lueAt = null;

    /**
     * @param array<string, mixed> $donnees
     */
    public function __construct(Utilisateur $destinataire, TypeNotification $type, ?Utilisateur $acteur = null, array $donnees = [])
    {
        $this->destinataire = $destinataire;
        $this->type = $type;
        $this->acteur = $acteur;
        $this->donnees = $donnees;
        $this->createdAt = new \DateTimeImmutable();
    }

    public function getId(): ?int
    {
        return $this->id;
    }

    public function getDestinataire(): Utilisateur
    {
        return $this->destinataire;
    }

    public function getType(): TypeNotification
    {
        return $this->type;
    }

    public function getActeur(): ?Utilisateur
    {
        return $this->acteur;
    }

    /**
     * @return array<string, mixed>
     */
    public function getDonnees(): array
    {
        return $this->donnees;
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

    public function getLueAt(): ?\DateTimeImmutable
    {
        return $this->lueAt;
    }

    public function setLueAt(?\DateTimeImmutable $lueAt): static
    {
        $this->lueAt = $lueAt;

        return $this;
    }
}
