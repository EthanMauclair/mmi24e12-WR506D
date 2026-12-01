<?php

namespace App\EventSubscriber;

use App\Api\RegleMetierException;
use Symfony\Component\EventDispatcher\EventSubscriberInterface;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\HttpKernel\Event\ExceptionEvent;
use Symfony\Component\HttpKernel\Exception\HttpExceptionInterface;
use Symfony\Component\HttpKernel\KernelEvents;
use Symfony\Contracts\Translation\TranslatorInterface;

/**
 * Toute erreur HTTP de l'API est renvoyée en JSON : { message, violations? }, dans la langue de la requête.
 */
final class ErreurApiSubscriber implements EventSubscriberInterface
{
    /** Messages par défaut quand l'exception n'en porte pas */
    private const MESSAGES = [
        400 => 'La demande est mal formée.',
        401 => 'Tu dois être connecté.',
        403 => 'Tu n\'as pas le droit de faire cela.',
        404 => 'Cette ressource est introuvable.',
        405 => 'Cette méthode n\'est pas permise.',
        422 => 'Certaines informations sont invalides.',
        429 => 'Trop de demandes. Réessaie dans quelques minutes.',
    ];

    public function __construct(private readonly TranslatorInterface $traducteur)
    {
    }

    public static function getSubscribedEvents(): array
    {
        return [KernelEvents::EXCEPTION => ['surErreur', 0]];
    }

    public function surErreur(ExceptionEvent $event): void
    {
        if (!str_starts_with($event->getRequest()->getPathInfo(), '/api/')) {
            return;
        }
        $exception = $event->getThrowable();
        if (!$exception instanceof HttpExceptionInterface) {
            return;
        }

        $code = $exception->getStatusCode();
        $message = $exception->getMessage();
        // Messages techniques de Symfony (« No route found… », « "App\Entity\…" object not found… ») : remplacés
        if ('' === $message || str_contains($message, '"') || str_starts_with($message, 'No route')) {
            $message = self::MESSAGES[$code] ?? 'Une erreur est survenue.';
        }

        $parametres = $exception instanceof RegleMetierException ? $exception->getParametres() : [];
        $corps = ['message' => $this->traducteur->trans($message, $parametres)];
        if ($exception instanceof RegleMetierException && [] !== $exception->getViolations()) {
            $corps['violations'] = array_map(
                fn (string $texte) => $this->traducteur->trans($texte, $parametres),
                $exception->getViolations(),
            );
        }

        $event->setResponse(new JsonResponse($corps, $code, $exception->getHeaders()));
    }
}
