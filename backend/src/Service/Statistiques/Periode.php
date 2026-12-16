<?php

namespace App\Service\Statistiques;

/**
 * Période d'un tableau de bord : les 7, 30 ou 90 derniers jours (aujourd'hui compris),
 * comparés aux 7, 30 ou 90 jours d'avant.
 */
final class Periode
{
    public const DUREES = [7, 30, 90];
    private const PAR_DEFAUT = 30;

    public readonly \DateTimeImmutable $debut;
    public readonly \DateTimeImmutable $debutPrecedente;

    private function __construct(public readonly int $jours)
    {
        $aujourdhui = new \DateTimeImmutable('today');
        $this->debut = $aujourdhui->modify('-'.($jours - 1).' days');
        $this->debutPrecedente = $this->debut->modify('-'.$jours.' days');
    }

    /** Durée demandée dans l'URL ; 30 jours si elle est absente ou inconnue */
    public static function depuis(mixed $valeur): self
    {
        $jours = is_numeric($valeur) ? (int) $valeur : 0;

        return new self(\in_array($jours, self::DUREES, true) ? $jours : self::PAR_DEFAUT);
    }

    /**
     * Paramètres SQL des requêtes comparées.
     *
     * @return array{debut: string, avant: string}
     */
    public function parametres(): array
    {
        return ['debut' => $this->debut->format('Y-m-d H:i:s'), 'avant' => $this->debutPrecedente->format('Y-m-d H:i:s')];
    }

    /**
     * Points d'une courbe : un par jour, ou un par semaine sur 90 jours. Les jours sans donnée valent 0.
     *
     * @param array<string, int|string> $parJour nombre par jour (AAAA-MM-JJ)
     *
     * @return list<array{debut: string, fin: string, valeur: int}>
     */
    public function courbe(array $parJour): array
    {
        $pas = 90 === $this->jours ? 7 : 1;
        $points = [];
        // On part d'aujourd'hui : c'est la tranche la plus ancienne qui est plus courte si le compte ne tombe pas juste
        for ($fin = $this->jours - 1; $fin >= 0; $fin -= $pas) {
            $premier = max(0, $fin - $pas + 1);
            $valeur = 0;
            for ($jour = $premier; $jour <= $fin; ++$jour) {
                $valeur += (int) ($parJour[$this->debut->modify('+'.$jour.' days')->format('Y-m-d')] ?? 0);
            }
            $points[] = [
                'debut' => $this->debut->modify('+'.$premier.' days')->format('Y-m-d'),
                'fin' => $this->debut->modify('+'.$fin.' days')->format('Y-m-d'),
                'valeur' => $valeur,
            ];
        }

        return array_reverse($points);
    }

    /**
     * @return array{jours: int, debut: string}
     */
    public function presenter(): array
    {
        return ['jours' => $this->jours, 'debut' => $this->debut->format('Y-m-d')];
    }
}
