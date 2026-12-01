<?php

namespace App\Security;

use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Security\Core\Exception\AuthenticationException;
use Symfony\Component\Security\Core\Exception\CustomUserMessageAccountStatusException;
use Symfony\Component\Security\Core\Exception\TooManyLoginAttemptsAuthenticationException;
use Symfony\Component\Security\Http\Authentication\AuthenticationFailureHandlerInterface;
use Symfony\Contracts\Translation\TranslatorInterface;

/**
 * Connexion refusée : 401 (identifiants faux, compte bloqué ou banni), 429 après 5 échecs.
 */
final class ConnexionEchoueeHandler implements AuthenticationFailureHandlerInterface
{
    public function __construct(private readonly TranslatorInterface $traducteur)
    {
    }

    public function onAuthenticationFailure(Request $request, AuthenticationException $exception): Response
    {
        if ($exception instanceof TooManyLoginAttemptsAuthenticationException) {
            return new JsonResponse(
                ['message' => $this->traducteur->trans('Trop de tentatives de connexion. Réessaie dans quelques minutes.')],
                Response::HTTP_TOO_MANY_REQUESTS,
            );
        }

        $message = $exception instanceof CustomUserMessageAccountStatusException
            ? $exception->getMessageKey()
            : 'Adresse e-mail ou mot de passe incorrect.';

        return new JsonResponse(['message' => $this->traducteur->trans($message)], Response::HTTP_UNAUTHORIZED);
    }
}
