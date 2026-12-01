<?php

namespace App\Entity;

use App\Enum\ActionJournal;
use App\Enum\DomaineJournal;
use App\Repository\JournalAdminRepository;
use Doctrine\ORM\Mapping as ORM;

/**
 * Ligne du journal des actions de l'administrateur. On n'y écrit jamais de modification ni de suppression.
 */
#[ORM\Entity(repositoryClass: JournalAdminRepository::class)]
#[ORM\Index(name: 'idx_journal_date', columns: ['created_at'])]
class JournalAdmin
{
    #[ORM\Id]
    #[ORM\GeneratedValue]
    #[ORM\Column]
    private ?int $id = null;

    #[ORM\ManyToOne]
    #[ORM\JoinColumn(nullable: true, onDelete: 'SET NULL')]
    private ?Utilisateur $administrateur;

    /** Copie du pseudo, pour garder la trace si le compte disparaît */
    #[ORM\Column(length: 30)]
    private string $administrateurPseudo;

    #[ORM\Column(enumType: DomaineJournal::class)]
    private DomaineJournal $domaine;

    #[ORM\Column(enumType: ActionJournal::class)]
    private ActionJournal $action;

    /** Libellé lisible : « Compte @user4821 », « Catégorie « Veste » » */
    #[ORM\Column(length: 255)]
    private string $cible;

    #[ORM\Column]
    private \DateTimeImmutable $createdAt;

    public function __construct(Utilisateur $administrateur, DomaineJournal $domaine, ActionJournal $action, string $cible)
    {
        $this->administrateur = $administrateur;
        $this->administrateurPseudo = (string) $administrateur->getPseudo();
        $this->domaine = $domaine;
        $this->action = $action;
        $this->cible = mb_substr($cible, 0, 255);
        $this->createdAt = new \DateTimeImmutable();
    }

    public function getId(): ?int
    {
        return $this->id;
    }

    public function getAdministrateur(): ?Utilisateur
    {
        return $this->administrateur;
    }

    public function getAdministrateurPseudo(): string
    {
        return $this->administrateurPseudo;
    }

    public function getDomaine(): DomaineJournal
    {
        return $this->domaine;
    }

    public function getAction(): ActionJournal
    {
        return $this->action;
    }

    public function getCible(): string
    {
        return $this->cible;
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
}
