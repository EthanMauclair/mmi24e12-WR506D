<?php

namespace App\Controller;

use App\Entity\Signalement;
use App\Entity\Utilisateur;
use App\Enum\MotifSignalement;
use App\Enum\TypeCible;
use App\Repository\AnnonceRepository;
use App\Repository\CommentaireRepository;
use App\Repository\LookRepository;
use App\Repository\SignalementRepository;
use App\Repository\UtilisateurRepository;
use App\Service\Acces;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\Routing\Attribute\Route;

/**
 * Section 7 du contrat : un membre signale un profil, un look publié, une annonce ou un commentaire.
 * L'administrateur décide ensuite (onglet Signalements du back office).
 */
#[Route('/api/signalements')]
final class SignalementController extends ApiController
{
    #[Route('', name: 'api_signaler', methods: ['POST'])]
    public function signaler(
        Request $request,
        EntityManagerInterface $em,
        SignalementRepository $signalements,
        Acces $acces,
        UtilisateurRepository $utilisateurs,
        LookRepository $looks,
        AnnonceRepository $annonces,
        CommentaireRepository $commentaires,
    ): JsonResponse {
        $moi = $this->moi();
        $donnees = $this->lireJson($request);
        $type = TypeCible::tryFrom((string) ($donnees['cibleType'] ?? ''));
        $cibleId = self::entier($donnees['cibleId'] ?? null);
        if (null === $type || null === $cibleId) {
            throw $this->regle('Indique ce que tu signales.', 'cibleType');
        }

        // Ce que la personne ne voit pas n'existe pas pour elle : 404
        [$membreSignale, $extrait] = match ($type) {
            TypeCible::PROFIL => (function () use ($utilisateurs, $cibleId, $acces, $moi): array {
                $membre = $utilisateurs->find($cibleId);
                if (null === $membre || !$acces->voitProfil($moi, $membre)) {
                    throw $this->introuvable('Ce profil est introuvable.');
                }

                return [$membre, '@'.$membre->getPseudo()];
            })(),
            TypeCible::LOOK => (function () use ($looks, $cibleId, $acces, $moi): array {
                $look = $looks->find($cibleId);
                if (null === $look || !$look->estPublie() || !$acces->voitLook($moi, $look)) {
                    throw $this->introuvable('Ce look est introuvable.');
                }

                return [$look->getCreateur(), (string) $look->getTitre()];
            })(),
            TypeCible::ANNONCE => (function () use ($annonces, $cibleId, $acces, $moi): array {
                $annonce = $annonces->find($cibleId);
                if (null === $annonce || !$acces->voitAnnonce($moi, $annonce)) {
                    throw $this->introuvable('Cette annonce est introuvable.');
                }

                return [$annonce->getVendeur(), $annonce->getArticle()->getTitre().' · '.$annonce->getPrix().' €'];
            })(),
            TypeCible::COMMENTAIRE => (function () use ($commentaires, $cibleId, $acces, $moi): array {
                $commentaire = $commentaires->find($cibleId);
                $visible = null !== $commentaire && (null !== $commentaire->getLook()
                    ? $acces->voitLook($moi, $commentaire->getLook())
                    : $acces->voitArticle($moi, $commentaire->getArticle()));
                if (!$visible) {
                    throw $this->introuvable('Ce commentaire est introuvable.');
                }

                return [$commentaire->getAuteur(), (string) $commentaire->getContenu()];
            })(),
        };

        if ($membreSignale === $moi) {
            throw $this->regle('Tu ne peux pas signaler ton propre contenu.');
        }
        if ($signalements->existeOuvert($moi, $type, $cibleId)) {
            throw $this->regle('Tu as déjà signalé ce contenu : un administrateur va l\'examiner.');
        }

        /** @var Utilisateur $membreSignale */
        $signalement = (new Signalement($moi, $type, $cibleId, $membreSignale, $extrait))
            ->setMotif(MotifSignalement::tryFrom((string) ($donnees['motif'] ?? '')))
            ->setPrecision(self::texte($donnees['precision'] ?? null));
        $this->valider($signalement);
        $em->persist($signalement);
        $em->flush();

        return $this->cree(['id' => $signalement->getId(), 'message' => $this->traduire('Merci, ton signalement a été envoyé à l\'équipe de Penderie.')]);
    }
}
