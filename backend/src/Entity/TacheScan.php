<?php

namespace App\Entity;

use App\Enum\StatutScan;
use App\Repository\TacheScanRepository;
use Doctrine\ORM\Mapping as ORM;

/**
 * Analyse d'une photo par l'IA, faite en arrière-plan par le worker Symfony Messenger.
 * Son identifiant (UUID v7) est le « numéro de tâche » : il ne doit pas être devinable.
 */
#[ORM\Entity(repositoryClass: TacheScanRepository::class)]
class TacheScan
{
    #[ORM\Id]
    #[ORM\Column(length: 36)]
    private string $id;

    #[ORM\ManyToOne]
    #[ORM\JoinColumn(nullable: false, onDelete: 'CASCADE')]
    private Utilisateur $utilisateur;

    /** Image temporaire, supprimée à l'abandon ; reprise comme photo de l'article à la validation */
    #[ORM\Column(length: 255)]
    private string $cheminImage;

    #[ORM\Column(enumType: StatutScan::class)]
    private StatutScan $statut = StatutScan::EN_COURS;

    /**
     * Champs proposés par l'IA : categorieId, titre, marque, couleur, matiere.
     *
     * @var array<string, mixed>|null
     */
    #[ORM\Column(nullable: true)]
    private ?array $resultat = null;

    #[ORM\Column]
    private \DateTimeImmutable $createdAt;

    #[ORM\Column(nullable: true)]
    private ?\DateTimeImmutable $termineeAt = null;

    public function __construct(Utilisateur $utilisateur, string $cheminImage)
    {
        $this->id = self::uuid7();
        $this->utilisateur = $utilisateur;
        $this->cheminImage = $cheminImage;
        $this->createdAt = new \DateTimeImmutable();
    }

    /**
     * @param array<string, mixed> $resultat
     */
    public function terminer(array $resultat): void
    {
        $this->statut = StatutScan::TERMINE;
        $this->resultat = $resultat;
        $this->termineeAt = new \DateTimeImmutable();
    }

    /**
     * @param string $raison INDISPONIBLE (IA non configurée), LIMITE (quota atteint) ou SANS_REPONSE
     */
    public function echouer(string $raison = 'SANS_REPONSE'): void
    {
        $this->statut = StatutScan::ECHEC;
        $this->resultat = ['raison' => $raison];
        $this->termineeAt = new \DateTimeImmutable();
    }

    /**
     * UUID version 7 (RFC 9562) : horodatage en millisecondes puis 74 bits aléatoires.
     */
    private static function uuid7(): string
    {
        $octets = str_pad(pack('J', (int) (microtime(true) * 1000)), 8, "\0", \STR_PAD_LEFT);
        $octets = substr($octets, 2, 6).random_bytes(10);
        $octets[6] = \chr((\ord($octets[6]) & 0x0F) | 0x70);
        $octets[8] = \chr((\ord($octets[8]) & 0x3F) | 0x80);
        $hex = bin2hex($octets);

        return \sprintf('%s-%s-%s-%s-%s', substr($hex, 0, 8), substr($hex, 8, 4), substr($hex, 12, 4), substr($hex, 16, 4), substr($hex, 20, 12));
    }

    public function getId(): string
    {
        return $this->id;
    }

    public function getUtilisateur(): Utilisateur
    {
        return $this->utilisateur;
    }

    public function getCheminImage(): string
    {
        return $this->cheminImage;
    }

    public function getStatut(): StatutScan
    {
        return $this->statut;
    }

    /**
     * @return array<string, mixed>|null
     */
    public function getResultat(): ?array
    {
        return $this->resultat;
    }

    public function getCreatedAt(): \DateTimeImmutable
    {
        return $this->createdAt;
    }

    public function getTermineeAt(): ?\DateTimeImmutable
    {
        return $this->termineeAt;
    }
}
