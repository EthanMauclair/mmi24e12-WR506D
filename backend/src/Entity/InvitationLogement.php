<?php

namespace App\Entity;

use App\Enum\TypeInvitation;
use App\Repository\InvitationLogementRepository;
use Doctrine\ORM\Mapping as ORM;

/**
 * INVITATION : un membre adulte invite quelqu'un, qui accepte ou refuse.
 * DEMANDE : quelqu'un demande à rejoindre par le lien d'invitation ; un adulte du logement accepte ou refuse.
 * Acceptée, elle devient un MembreLogement puis est supprimée ; refusée, elle est supprimée.
 */
#[ORM\Entity(repositoryClass: InvitationLogementRepository::class)]
#[ORM\UniqueConstraint(name: 'uniq_invitation_logement', columns: ['logement_id', 'utilisateur_id'])]
class InvitationLogement
{
    #[ORM\Id]
    #[ORM\GeneratedValue]
    #[ORM\Column]
    private ?int $id = null;

    #[ORM\ManyToOne(inversedBy: 'invitations')]
    #[ORM\JoinColumn(nullable: false, onDelete: 'CASCADE')]
    private Logement $logement;

    /** La personne invitée, ou celle qui demande à rejoindre */
    #[ORM\ManyToOne]
    #[ORM\JoinColumn(nullable: false, onDelete: 'CASCADE')]
    private Utilisateur $utilisateur;

    /** Le membre qui invite (null pour une demande) */
    #[ORM\ManyToOne]
    #[ORM\JoinColumn(nullable: true, onDelete: 'SET NULL')]
    private ?Utilisateur $auteur = null;

    #[ORM\Column(enumType: TypeInvitation::class)]
    private TypeInvitation $type;

    #[ORM\Column]
    private \DateTimeImmutable $createdAt;

    public function __construct(Logement $logement, Utilisateur $utilisateur, TypeInvitation $type, ?Utilisateur $auteur = null)
    {
        $this->logement = $logement;
        $this->utilisateur = $utilisateur;
        $this->type = $type;
        $this->auteur = $auteur;
        $this->createdAt = new \DateTimeImmutable();
        $logement->getInvitations()->add($this);
    }

    public function getId(): ?int
    {
        return $this->id;
    }

    public function getLogement(): Logement
    {
        return $this->logement;
    }

    public function getUtilisateur(): Utilisateur
    {
        return $this->utilisateur;
    }

    public function getAuteur(): ?Utilisateur
    {
        return $this->auteur;
    }

    public function getType(): TypeInvitation
    {
        return $this->type;
    }

    public function getCreatedAt(): \DateTimeImmutable
    {
        return $this->createdAt;
    }
}
