<?php

namespace App\Service\Meteo;

/**
 * Le service de météo ou de recherche de ville ne répond pas.
 */
final class MeteoIndisponibleException extends \RuntimeException
{
    public function __construct()
    {
        parent::__construct('Impossible de récupérer la météo.');
    }
}
