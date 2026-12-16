<?php

namespace App\Service\Statistiques;

use Doctrine\DBAL\Connection;

/**
 * Requêtes communes aux tableaux de bord : un chiffre de la période face à la période précédente, une courbe, un total.
 * Les fragments SQL sont écrits dans le code, jamais reçus de l'utilisateur.
 */
final class Mesures
{
    public function __construct(private readonly Connection $connexion)
    {
    }

    /**
     * @param string               $source     tables et condition : « annonce an WHERE an.statut = 'VENDUE' »
     * @param string               $date       colonne qui date la ligne
     * @param string               $agregat    agrégat où « % » est remplacé par la condition de période
     * @param array<string, mixed> $parametres
     *
     * @return array{valeur: float|int, precedent: float|int}
     */
    public function comparer(Periode $periode, string $source, string $date, string $agregat = 'SUM(CASE WHEN % THEN 1 ELSE 0 END)', array $parametres = []): array
    {
        $ligne = $this->connexion->fetchAssociative(
            'SELECT '.str_replace('%', "$date >= :debut", $agregat).' AS valeur, '.str_replace('%', "$date < :debut", $agregat).' AS precedent'
            ." FROM $source AND $date >= :avant",
            $parametres + $periode->parametres(),
        );

        return ['valeur' => self::nombre($ligne['valeur'] ?? 0), 'precedent' => self::nombre($ligne['precedent'] ?? 0)];
    }

    /**
     * @param array<string, mixed> $parametres
     *
     * @return list<array{debut: string, fin: string, valeur: int}>
     */
    public function courbe(Periode $periode, string $source, string $date, array $parametres = []): array
    {
        return $periode->courbe($this->connexion->fetchAllKeyValue(
            "SELECT DATE($date) AS jour, COUNT(*) FROM $source AND $date >= :debut GROUP BY jour",
            $parametres + ['debut' => $periode->parametres()['debut']],
        ));
    }

    /**
     * @param array<string, mixed> $parametres
     */
    public function total(string $source, array $parametres = [], string $agregat = 'COUNT(*)'): int|float
    {
        return self::nombre($this->connexion->fetchOne("SELECT $agregat FROM $source", $parametres));
    }

    /**
     * @param array<string, mixed> $parametres
     *
     * @return list<array<string, mixed>>
     */
    public function lignes(string $sql, array $parametres = []): array
    {
        return $this->connexion->fetchAllAssociative($sql, $parametres);
    }

    private static function nombre(mixed $valeur): int|float
    {
        $nombre = (float) ($valeur ?? 0);

        return floor($nombre) === $nombre ? (int) $nombre : round($nombre, 2);
    }
}
