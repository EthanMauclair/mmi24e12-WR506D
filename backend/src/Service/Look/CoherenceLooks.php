<?php

namespace App\Service\Look;

use App\Entity\Article;
use App\Entity\Look;
use App\Enum\TypeNotification;
use App\Repository\LookRepository;
use App\Service\Notifieur;
use Symfony\Contracts\Translation\TranslatorInterface;

/**
 * Règle de cohérence du contrat : un look est toujours fait d'articles rangés et non privés.
 * Quand un article passe en vente, en prêt, en privé ou est supprimé, il sort de ses looks,
 * et un look publié repasse en brouillon avec un motif ; son auteur est notifié.
 */
final class CoherenceLooks
{
    public function __construct(
        private readonly LookRepository $looks,
        private readonly Notifieur $notifieur,
        private readonly TranslatorInterface $traducteur,
    ) {
    }

    /** L'article est mis en vente */
    public function articleEnVente(Article $article): void
    {
        $this->retirer($article, '« %titre% » est parti en vente et n\'est plus dans ta Collection.');
    }

    public function articlePrete(Article $article): void
    {
        $this->retirer($article, '« %titre% » a été prêté et n\'est plus dans ta Collection.');
    }

    public function articlePrive(Article $article): void
    {
        $this->retirer($article, '« %titre% » est devenu privé et n\'est plus dans ta Collection.');
    }

    public function articleSupprime(Article $article): void
    {
        $this->retirer($article, '« %titre% » a été supprimé.');
    }

    private function retirer(Article $article, string $motif): void
    {
        foreach ($this->looks->contenant($article) as $look) {
            $look->removeArticle($article);
            if (!$look->estPublie()) {
                continue;
            }
            // Le motif est enregistré dans la langue de l'auteur du look
            $texte = $this->traducteur->trans($motif, ['%titre%' => $article->getTitre()], null, $look->getCreateur()->getLangue());
            $look->repasserEnBrouillon($texte);
            $this->notifieur->notifier($look->getCreateur(), TypeNotification::LOOK_BROUILLON, null, [
                'lookId' => $look->getId(),
                'titre' => $look->getTitre(),
                'article' => $article->getTitre(),
            ]);
        }
    }

    /**
     * Articles d'un look qui ne sont plus disponibles (vérification avant publication).
     *
     * @return list<Article>
     */
    public static function indisponibles(Look $look): array
    {
        return array_values(array_filter($look->getArticles()->toArray(), static fn (Article $a) => !$a->estDansCollection()));
    }
}
