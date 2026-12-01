<?php

namespace App\Controller;

use App\Entity\ReinitialisationMotDePasse;
use App\Repository\ReinitialisationMotDePasseRepository;
use App\Repository\UtilisateurRepository;
use Doctrine\ORM\EntityManagerInterface;
use Psr\Log\LoggerInterface;
use Symfony\Component\DependencyInjection\Attribute\Autowire;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Mailer\Exception\TransportExceptionInterface;
use Symfony\Component\Mailer\MailerInterface;
use Symfony\Component\Mime\Email;
use Symfony\Component\PasswordHasher\Hasher\UserPasswordHasherInterface;
use Symfony\Component\RateLimiter\RateLimiterFactoryInterface;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Contracts\Translation\TranslatorInterface;

/**
 * Mot de passe oublié : la réponse est toujours la même, qu'un compte existe ou non.
 * Le lien envoyé par e-mail est valable 1 heure et ne sert qu'une fois.
 */
#[Route('/api/mot-de-passe')]
final class MotDePasseController extends ApiController
{
    #[Route('/oubli', name: 'api_mot_de_passe_oubli', methods: ['POST'])]
    public function oubli(
        Request $request,
        UtilisateurRepository $utilisateurs,
        EntityManagerInterface $em,
        MailerInterface $mailer,
        TranslatorInterface $traducteur,
        LoggerInterface $logger,
        RateLimiterFactoryInterface $motDePasseOubliLimiter,
        #[Autowire(env: 'FRONTEND_URL')] string $urlFront,
    ): JsonResponse {
        $email = mb_strtolower((string) self::texte($this->lireJson($request)['email'] ?? null));
        if (!$motDePasseOubliLimiter->create($request->getClientIp().'-'.$email)->consume()->isAccepted()) {
            return $this->json(['message' => $this->traduire('Trop de demandes. Réessaie dans quelques minutes.')], Response::HTTP_TOO_MANY_REQUESTS);
        }

        $utilisateur = '' === $email ? null : $utilisateurs->findOneBy(['email' => $email]);
        if (null !== $utilisateur && $utilisateur->estActif()) {
            $jeton = bin2hex(random_bytes(32));
            $em->persist(new ReinitialisationMotDePasse($utilisateur, $jeton));
            $em->flush();

            $langue = $utilisateur->getLangue();
            $lien = rtrim($urlFront, '/').'/mot-de-passe/reinitialisation?jeton='.$jeton;
            $courriel = (new Email())
                ->to((string) $utilisateur->getEmail())
                ->subject($traducteur->trans('Réinitialise ton mot de passe Penderie', [], null, $langue))
                ->text($traducteur->trans("Bonjour %prenom%,\n\nPour choisir un nouveau mot de passe, ouvre ce lien (valable 1 heure) :\n%lien%\n\nSi tu n'as rien demandé, ignore cet e-mail : ton mot de passe ne change pas.\n\nL'équipe Penderie", [
                    '%prenom%' => $utilisateur->getPrenom(),
                    '%lien%' => $lien,
                ], null, $langue));
            try {
                $mailer->send($courriel);
            } catch (TransportExceptionInterface $e) {
                // La réponse reste neutre : on ne révèle pas l'existence du compte
                $logger->error('E-mail de réinitialisation non envoyé : {erreur}', ['erreur' => $e->getMessage()]);
            }
        }

        return $this->json(
            ['message' => $this->traduire('Si un compte existe avec cette adresse, un e-mail vient de lui être envoyé.')],
            Response::HTTP_ACCEPTED,
        );
    }

    #[Route('/reinitialisation', name: 'api_mot_de_passe_reinitialisation', methods: ['POST'])]
    public function reinitialisation(
        Request $request,
        ReinitialisationMotDePasseRepository $reinitialisations,
        UserPasswordHasherInterface $hacheur,
        EntityManagerInterface $em,
    ): JsonResponse {
        $donnees = $this->lireJson($request);
        $jeton = (string) ($donnees['jeton'] ?? '');
        $demande = '' === $jeton ? null : $reinitialisations->findOneBy(['jetonHache' => ReinitialisationMotDePasse::hacher($jeton)]);
        if (null === $demande || !$demande->estValide() || !$demande->getUtilisateur()->estActif()) {
            throw $this->regle('Ce lien est invalide ou a expiré. Demande un nouveau lien.', 'jeton');
        }
        $motDePasse = (string) ($donnees['motDePasse'] ?? '');
        if (mb_strlen($motDePasse) < 8) {
            throw $this->regle('Le mot de passe doit contenir au moins 8 caractères.', 'motDePasse');
        }

        $utilisateur = $demande->getUtilisateur();
        $utilisateur->setMotDePasse($hacheur->hashPassword($utilisateur, $motDePasse));
        $demande->utiliser();
        $em->flush();

        return $this->vide();
    }
}
