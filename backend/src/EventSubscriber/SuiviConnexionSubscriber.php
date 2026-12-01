<?php

namespace App\EventSubscriber;

use App\Entity\Utilisateur;
use App\Security\VerificateurCompte;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\SecurityBundle\Security;
use Symfony\Component\EventDispatcher\EventSubscriberInterface;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\HttpKernel\Event\RequestEvent;
use Symfony\Component\HttpKernel\KernelEvents;
use Symfony\Component\Security\Http\Event\LoginSuccessEvent;
use Symfony\Contracts\Translation\TranslatorInterface;

/**
 * Suivi des comptes :
 * - la date de dernière connexion est enregistrée à chaque connexion ;
 * - un membre bloqué ou banni alors qu'il est connecté est déconnecté dès sa requête suivante (401) ;
 * - un mineur dont le rattachement n'est pas accepté ne peut que consulter (403 sur toute écriture,
 *   sauf celles de son rattachement et de son compte).
 */
final class SuiviConnexionSubscriber implements EventSubscriberInterface
{
    /** Écritures permises à un mineur en attente de rattachement */
    private const ECRITURES_PERMISES_LECTURE_SEULE = '#^/api/(deconnexion|moi(/rattachement|/mot-de-passe|/avatar)?|notifications/lecture)$#';

    public function __construct(
        private readonly EntityManagerInterface $em,
        private readonly Security $security,
        private readonly TranslatorInterface $traducteur,
    ) {
    }

    public static function getSubscribedEvents(): array
    {
        return [
            LoginSuccessEvent::class => 'surConnexion',
            // Après le pare-feu (priorité 8), qui a chargé l'utilisateur de la session
            KernelEvents::REQUEST => ['verifierCompte', 0],
        ];
    }

    public function surConnexion(LoginSuccessEvent $event): void
    {
        $utilisateur = $event->getUser();
        if ($utilisateur instanceof Utilisateur) {
            $utilisateur->setDerniereConnexionAt(new \DateTimeImmutable());
            $this->em->flush();
        }
    }

    public function verifierCompte(RequestEvent $event): void
    {
        $requete = $event->getRequest();
        $chemin = $requete->getPathInfo();
        if (!$event->isMainRequest() || !str_starts_with($chemin, '/api/')) {
            return;
        }

        $utilisateur = $this->security->getUser();
        if (!$utilisateur instanceof Utilisateur) {
            return;
        }

        if (null !== $message = VerificateurCompte::message($utilisateur)) {
            $this->security->logout(false);
            $event->setResponse(new JsonResponse(['message' => $this->traducteur->trans($message)], Response::HTTP_UNAUTHORIZED));

            return;
        }

        if ($utilisateur->estEnLectureSeule() && !$requete->isMethodSafe() && !preg_match(self::ECRITURES_PERMISES_LECTURE_SEULE, $chemin)) {
            $event->setResponse(new JsonResponse(
                ['message' => $this->traducteur->trans('Ton compte est en lecture seule tant qu\'un adulte n\'a pas accepté ton rattachement.')],
                Response::HTTP_FORBIDDEN,
            ));
        }
    }
}
