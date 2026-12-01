<?php

namespace App\Api;

use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\HttpKernel\Exception\HttpException;

/**
 * Règle métier ou validation violée : réponse 422.
 * Le corps contient un message général et, par champ, le message à afficher sous le champ.
 */
final class RegleMetierException extends HttpException
{
    /** @var array<string, string> */
    private array $violations = [];

    /** @var array<string, string|int> */
    private array $parametres;

    /**
     * @param array<string, string|int> $parametres
     */
    public function __construct(string $message, ?string $champ = null, array $parametres = [])
    {
        parent::__construct(Response::HTTP_UNPROCESSABLE_ENTITY, $message);
        $this->parametres = $parametres;
        if (null !== $champ) {
            $this->violations[$champ] = $message;
        }
    }

    /**
     * @param array<string, string> $violations messages déjà traduits par le validateur
     */
    public static function champs(array $violations): self
    {
        $exception = new self('Certaines informations sont invalides.');
        $exception->violations = $violations;

        return $exception;
    }

    /**
     * @return array<string, string>
     */
    public function getViolations(): array
    {
        return $this->violations;
    }

    /**
     * @return array<string, string|int>
     */
    public function getParametres(): array
    {
        return $this->parametres;
    }
}
