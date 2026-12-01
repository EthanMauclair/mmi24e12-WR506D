<?php

namespace App\Controller;

use App\Api\Pagination;
use App\Api\Presentateur;
use App\Repository\NotificationRepository;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\Routing\Attribute\Route;

/**
 * Section 7 du contrat : notifications (demande d'abonnement, invitation, prêt reçu, réservation…).
 */
#[Route('/api/notifications')]
final class NotificationController extends ApiController
{
    public function __construct(private readonly NotificationRepository $notifications)
    {
    }

    #[Route('', name: 'api_notifications', methods: ['GET'])]
    public function lister(Request $request, Presentateur $presentateur): JsonResponse
    {
        $moi = $this->moi();

        return $this->json(Pagination::paginer(
            $this->notifications->requeteDe($moi),
            self::page($request),
            fn (array $liste) => array_map($presentateur->notification(...), $liste),
        ) + ['nonLues' => $this->notifications->compterNonLues($moi)]);
    }

    #[Route('/lecture', name: 'api_notifications_lues', methods: ['POST'])]
    public function marquerLues(): JsonResponse
    {
        $this->notifications->marquerLues($this->moi());

        return $this->vide();
    }
}
