<?php

namespace App\Entity;

use App\Enum\TypeVue;
use Doctrine\DBAL\Types\Types;
use Doctrine\ORM\Mapping as ORM;

/**
 * Passage d'un membre sur le profil, un look ou une annonce d'un autre : une seule vue par membre,
 * par contenu et par jour. Écrite par Service\Statistiques\CompteurVues, lue par les tableaux de bord.
 */
#[ORM\Entity]
#[ORM\UniqueConstraint(name: 'uniq_vue', columns: ['visiteur_id', 'type', 'cible_id', 'jour'])]
#[ORM\Index(name: 'idx_vue_proprietaire', columns: ['proprietaire_id', 'jour'])]
#[ORM\Index(name: 'idx_vue_cible', columns: ['type', 'cible_id'])]
class Vue
{
    #[ORM\Id]
    #[ORM\GeneratedValue]
    #[ORM\Column]
    private ?int $id = null;

    #[ORM\ManyToOne]
    #[ORM\JoinColumn(nullable: false, onDelete: 'CASCADE')]
    private Utilisateur $visiteur;

    /** À qui appartient le contenu vu */
    #[ORM\ManyToOne]
    #[ORM\JoinColumn(nullable: false, onDelete: 'CASCADE')]
    private Utilisateur $proprietaire;

    #[ORM\Column(enumType: TypeVue::class)]
    private TypeVue $type;

    /** Identifiant du profil, du look ou de l'annonce */
    #[ORM\Column]
    private int $cibleId;

    #[ORM\Column(type: Types::DATE_IMMUTABLE)]
    private \DateTimeImmutable $jour;

    public function __construct(Utilisateur $visiteur, Utilisateur $proprietaire, TypeVue $type, int $cibleId, \DateTimeImmutable $jour)
    {
        $this->visiteur = $visiteur;
        $this->proprietaire = $proprietaire;
        $this->type = $type;
        $this->cibleId = $cibleId;
        $this->jour = $jour;
    }

    public function getId(): ?int
    {
        return $this->id;
    }

    public function getVisiteur(): Utilisateur
    {
        return $this->visiteur;
    }

    public function getProprietaire(): Utilisateur
    {
        return $this->proprietaire;
    }

    public function getType(): TypeVue
    {
        return $this->type;
    }

    public function getCibleId(): int
    {
        return $this->cibleId;
    }

    public function getJour(): \DateTimeImmutable
    {
        return $this->jour;
    }
}
