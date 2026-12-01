<?php

namespace App\Controller;

use App\Api\RegleMetierException;
use App\Entity\Utilisateur;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\HttpKernel\Exception\AccessDeniedHttpException;
use Symfony\Component\HttpKernel\Exception\BadRequestHttpException;
use Symfony\Component\HttpKernel\Exception\NotFoundHttpException;
use Symfony\Component\Validator\ConstraintViolationListInterface;
use Symfony\Component\Validator\Validator\ValidatorInterface;
use Symfony\Contracts\Translation\TranslatorInterface;

/**
 * Outils communs aux contrôleurs de l'API JSON.
 *
 * Règle du contrat : ce qu'une personne ne peut pas voir répond 404 (introuvable()), jamais 403 ;
 * le 403 (interdit()) est réservé à ce qu'elle voit sans avoir le droit d'agir dessus.
 */
abstract class ApiController extends AbstractController
{
    public static function getSubscribedServices(): array
    {
        return parent::getSubscribedServices() + [
            'translator' => TranslatorInterface::class,
            'validator' => ValidatorInterface::class,
        ];
    }

    /**
     * Message de l'API dans la langue de la requête. Le texte français sert de clé.
     *
     * @param array<string, string|int> $parametres
     */
    protected function traduire(string $message, array $parametres = []): string
    {
        return $this->container->get('translator')->trans($message, $parametres);
    }

    /**
     * @return array<string, mixed>
     */
    protected function lireJson(Request $request): array
    {
        if ('' === $request->getContent()) {
            return [];
        }
        try {
            return $request->toArray();
        } catch (\Throwable) {
            throw new BadRequestHttpException('Le corps de la requête doit être un objet JSON.');
        }
    }

    protected function moi(): Utilisateur
    {
        $utilisateur = $this->getUser();
        if (!$utilisateur instanceof Utilisateur) {
            throw $this->createAccessDeniedException();
        }

        return $utilisateur;
    }

    protected function moiOuVisiteur(): ?Utilisateur
    {
        $utilisateur = $this->getUser();

        return $utilisateur instanceof Utilisateur ? $utilisateur : null;
    }

    protected function introuvable(string $message = 'Cette ressource est introuvable.'): NotFoundHttpException
    {
        return new NotFoundHttpException($message);
    }

    protected function interdit(string $message = 'Tu n\'as pas le droit de faire cela.'): AccessDeniedHttpException
    {
        return new AccessDeniedHttpException($message);
    }

    /**
     * Règle métier violée : réponse 422 avec un message (et, si besoin, le champ concerné).
     *
     * @param array<string, string|int> $parametres
     */
    protected function regle(string $message, ?string $champ = null, array $parametres = []): RegleMetierException
    {
        return new RegleMetierException($message, $champ, $parametres);
    }

    /**
     * Valide une entité ou un objet et lève une erreur 422 avec les messages par champ.
     *
     * @param array<string, string> $correspondances renomme un chemin de propriété en nom de champ
     */
    protected function valider(object $objet, array $correspondances = []): void
    {
        $messages = $this->messagesParChamp($this->container->get('validator')->validate($objet), $correspondances);
        if ([] !== $messages) {
            throw RegleMetierException::champs($messages);
        }
    }

    /**
     * @param array<string, string> $correspondances
     *
     * @return array<string, string>
     */
    protected function messagesParChamp(ConstraintViolationListInterface $violations, array $correspondances = []): array
    {
        $messages = [];
        foreach ($violations as $violation) {
            $chemin = $violation->getPropertyPath();
            $champ = $correspondances[$chemin] ?? ('' === $chemin ? 'general' : $chemin);
            $messages[$champ] ??= (string) $violation->getMessage();
        }

        return $messages;
    }

    protected function cree(mixed $donnees): JsonResponse
    {
        return $this->json($donnees, Response::HTTP_CREATED);
    }

    protected function vide(): JsonResponse
    {
        return new JsonResponse(null, Response::HTTP_NO_CONTENT);
    }

    protected static function texte(mixed $valeur): ?string
    {
        if (!\is_string($valeur)) {
            return null;
        }
        $valeur = trim($valeur);

        return '' === $valeur ? null : $valeur;
    }

    protected static function entier(mixed $valeur): ?int
    {
        return is_numeric($valeur) ? (int) $valeur : null;
    }

    protected static function page(Request $request): int
    {
        return max(1, (int) $request->query->get('page', 1));
    }
}
