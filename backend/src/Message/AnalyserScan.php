<?php

namespace App\Message;

/**
 * Demande d'analyse d'une photo par l'IA, traitée en arrière-plan par le worker.
 */
final class AnalyserScan
{
    public function __construct(
        public readonly string $tacheId,
        /** Langue de l'utilisateur : celle du nom proposé */
        public readonly string $langue,
    ) {
    }
}
