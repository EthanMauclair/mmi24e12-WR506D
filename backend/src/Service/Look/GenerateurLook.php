<?php

namespace App\Service\Look;

use App\Entity\Article;
use App\Entity\Utilisateur;
use App\Enum\Climat;
use App\Enum\ZoneTenue;
use App\Repository\ArticleRepository;
use App\Service\Meteo\Meteo;

/**
 * Compose un look avec les articles rangés et non privés du membre, et la météo du jour
 * (règles : modele-donnees.md, section 7).
 */
final class GenerateurLook
{
    private const SEUIL_COUCHE = 15;
    private const SEUIL_FROID = 12;
    private const SEUIL_CHAUD = 22;

    public function __construct(private readonly ArticleRepository $articles)
    {
    }

    /**
     * @return list<Article>|null null s'il n'y a pas assez d'articles (au moins un haut et un bas, ou une pièce unique)
     */
    public function generer(Utilisateur $membre, ?Meteo $meteo): ?array
    {
        $parZone = [];
        foreach ($this->articles->pourGenerateur($membre) as $article) {
            if ($this->convient($article, $meteo)) {
                $parZone[$article->getCategorie()->getZoneTenue()?->value][] = $article;
            }
        }

        $hauts = $parZone[ZoneTenue::HAUT->value] ?? [];
        $bas = $parZone[ZoneTenue::BAS->value] ?? [];
        $unePiece = $parZone[ZoneTenue::UNE_PIECE->value] ?? [];
        $possibleEnDeux = [] !== $hauts && [] !== $bas;
        if (!$possibleEnDeux && [] === $unePiece) {
            return null;
        }

        // Base : une pièce unique, ou un haut et un bas (au hasard quand les deux sont possibles)
        $look = [] !== $unePiece && (!$possibleEnDeux || 0 === random_int(0, 2))
            ? [$this->auHasard($unePiece, $meteo)]
            : [$this->auHasard($hauts, $meteo), $this->auHasard($bas, $meteo)];

        $couches = $parZone[ZoneTenue::COUCHE_EXTERIEURE->value] ?? [];
        if ([] !== $couches && null !== $meteo && ($meteo->temperature < self::SEUIL_COUCHE || $meteo->pluie)) {
            $look[] = $this->auHasard($couches, $meteo);
        }
        foreach ([ZoneTenue::CHAUSSURES, ZoneTenue::ACCESSOIRE] as $zone) {
            if ([] !== ($parZone[$zone->value] ?? [])) {
                $look[] = $this->auHasard($parZone[$zone->value], $meteo);
            }
        }

        return $look;
    }

    /**
     * Climat : sous 12 °C, pas de catégorie « chaud » ; au-dessus de 22 °C, pas de catégorie « froid ».
     */
    private function convient(Article $article, ?Meteo $meteo): bool
    {
        if (null === $meteo) {
            return true;
        }
        $climat = $article->getCategorie()->getClimat();

        return !(($meteo->temperature < self::SEUIL_FROID && Climat::CHAUD === $climat)
            || ($meteo->temperature >= self::SEUIL_CHAUD && Climat::FROID === $climat));
    }

    /**
     * Tirage au hasard, en préférant les catégories adaptées au temps (froid, chaud ou pluie).
     *
     * @param non-empty-list<Article> $candidats
     */
    private function auHasard(array $candidats, ?Meteo $meteo): Article
    {
        if (null !== $meteo) {
            $prefere = match (true) {
                $meteo->pluie => Climat::PLUIE,
                $meteo->temperature < self::SEUIL_FROID => Climat::FROID,
                $meteo->temperature >= self::SEUIL_CHAUD => Climat::CHAUD,
                default => null,
            };
            $adaptes = array_values(array_filter($candidats, static fn (Article $a) => $a->getCategorie()->getClimat() === $prefere));
            if ([] !== $adaptes) {
                $candidats = $adaptes;
            }
        }

        return $candidats[array_rand($candidats)];
    }
}
