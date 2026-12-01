<?php

namespace App\Api;

use Doctrine\ORM\QueryBuilder;
use Doctrine\ORM\Tools\Pagination\Paginator;

/**
 * Pagination commune à toutes les listes : pages de 20 éléments.
 * Réponse : { elements, total, page, pages }.
 */
final class Pagination
{
    public const PAR_PAGE = 20;

    /**
     * @template T
     *
     * @param callable(list<mixed>): list<mixed> $presenter met en forme les éléments de la page
     *
     * @return array{elements: list<mixed>, total: int, page: int, pages: int}
     */
    public static function paginer(QueryBuilder $requete, int $page, callable $presenter): array
    {
        $page = max(1, $page);
        $requete->setFirstResult(($page - 1) * self::PAR_PAGE)->setMaxResults(self::PAR_PAGE);
        $paginateur = new Paginator($requete, fetchJoinCollection: false);
        $total = \count($paginateur);

        return [
            'elements' => $presenter(iterator_to_array($paginateur->getIterator(), false)),
            'total' => $total,
            'page' => $page,
            'pages' => max(1, (int) ceil($total / self::PAR_PAGE)),
        ];
    }

    /**
     * Pagination d'une liste déjà en mémoire.
     *
     * @param list<mixed>                         $elements
     * @param callable(list<mixed>): list<mixed>  $presenter
     *
     * @return array{elements: list<mixed>, total: int, page: int, pages: int}
     */
    public static function liste(array $elements, int $page, callable $presenter): array
    {
        $page = max(1, $page);
        $total = \count($elements);

        return [
            'elements' => $presenter(\array_slice($elements, ($page - 1) * self::PAR_PAGE, self::PAR_PAGE)),
            'total' => $total,
            'page' => $page,
            'pages' => max(1, (int) ceil($total / self::PAR_PAGE)),
        ];
    }
}
