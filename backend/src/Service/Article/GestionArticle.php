<?php

namespace App\Service\Article;

use App\Api\RegleMetierException;
use App\Entity\Article;
use App\Entity\DetailLivre;
use App\Entity\DetailVetement;
use App\Entity\DetailVinyle;
use App\Enum\FamilleCategorie;
use App\Repository\CategorieRepository;
use App\Service\Look\CoherenceLooks;
use Doctrine\ORM\EntityManagerInterface;

/**
 * Remplit un article depuis les champs modifiables d'une requête : catégorie, nom, détails de sa famille,
 * note, privé. Les champs non modifiables (propriétaire, situation, dates) ne sont jamais lus.
 */
final class GestionArticle
{
    /** @var list<object> détails d'un article pas encore enregistré */
    private array $enAttente = [];

    public function __construct(
        private readonly EntityManagerInterface $em,
        private readonly CategorieRepository $categories,
        private readonly CoherenceLooks $coherenceLooks,
    ) {
    }

    /**
     * Enregistre un nouvel article puis son détail (dont la clé est l'identifiant de l'article).
     */
    public function enregistrerNouveau(Article $article): void
    {
        $this->em->wrapInTransaction(function () use ($article): void {
            $this->em->persist($article);
            $this->em->flush();
            foreach ($this->enAttente as $detail) {
                $this->em->persist($detail);
            }
            $this->enAttente = [];
            $this->em->flush();
        });
    }

    /**
     * @param array<string, mixed> $donnees
     * @param bool                 $creation tous les champs obligatoires doivent être fournis
     */
    public function appliquer(Article $article, array $donnees, bool $creation): void
    {
        if ($creation || \array_key_exists('categorieId', $donnees)) {
            $categorie = is_numeric($donnees['categorieId'] ?? null) ? $this->categories->find((int) $donnees['categorieId']) : null;
            if (null === $categorie) {
                throw new RegleMetierException('Choisis une catégorie.', 'categorieId');
            }
            $article->setCategorie($categorie);
        }
        if ($creation || \array_key_exists('titre', $donnees)) {
            $article->setTitre(\is_string($donnees['titre'] ?? null) ? $donnees['titre'] : '');
        }
        if (\array_key_exists('note', $donnees)) {
            $article->setNote(\is_string($donnees['note']) ? $donnees['note'] : null);
        }
        if (\array_key_exists('estPrive', $donnees)) {
            $prive = (bool) $donnees['estPrive'];
            if ($prive && !$article->isEstPrive() && null !== $article->getId()) {
                $this->coherenceLooks->articlePrive($article);
            }
            $article->setEstPrive($prive);
        }

        $this->appliquerDetails($article, \is_array($donnees['details'] ?? null) ? $donnees['details'] : [], $creation || \array_key_exists('details', $donnees) || \array_key_exists('categorieId', $donnees));
    }

    /**
     * Détails selon la famille de la catégorie. Si la famille change, l'ancien détail est supprimé.
     *
     * @param array<string, mixed> $details
     */
    private function appliquerDetails(Article $article, array $details, bool $aAppliquer): void
    {
        if (!$aAppliquer) {
            return;
        }
        $famille = $article->getCategorie()->getFamille();
        $classe = match ($famille) {
            FamilleCategorie::VETEMENT, FamilleCategorie::ACCESSOIRE => DetailVetement::class,
            FamilleCategorie::LIVRE => DetailLivre::class,
            FamilleCategorie::VINYLE => DetailVinyle::class,
            default => null,
        };

        // Un seul détail par article : on retire ceux d'une autre famille
        $existant = null;
        foreach ([DetailVetement::class, DetailLivre::class, DetailVinyle::class] as $autre) {
            $detail = null === $article->getId() ? null : $this->em->getRepository($autre)->findOneBy(['article' => $article]);
            if (null === $detail) {
                continue;
            }
            if ($autre === $classe) {
                $existant = $detail;
            } else {
                $this->em->remove($detail);
            }
        }
        if (null === $classe) {
            return;
        }
        $detail = $existant ?? new $classe($article);
        // Le détail a pour clé l'identifiant de l'article : il n'est enregistré qu'une fois l'article en base
        if (null === $article->getId()) {
            $this->enAttente[] = $detail;
        } else {
            $this->em->persist($detail);
        }

        $texte = static fn (string $cle) => \is_string($details[$cle] ?? null) ? $details[$cle] : null;
        if ($detail instanceof DetailVetement) {
            $detail->setMarque($texte('marque'))->setCouleur($texte('couleur'))->setMatiere($texte('matiere'));
            $detail->setTaille(FamilleCategorie::VETEMENT === $famille ? $texte('taille') : null);
            $detail->setModele(FamilleCategorie::ACCESSOIRE === $famille ? $texte('modele') : null);
        } elseif ($detail instanceof DetailLivre) {
            $detail->setAuteur($texte('auteur'));
            if (\array_key_exists('isbn', $details)) {
                $detail->setIsbn(self::code($texte('isbn')));
            }
        } elseif ($detail instanceof DetailVinyle) {
            $detail->setArtiste($texte('artiste'));
            if (\array_key_exists('ean', $details)) {
                $detail->setEan(self::code($texte('ean')));
            }
        }
    }

    private static function code(?string $code): ?string
    {
        $code = null === $code ? null : strtoupper((string) preg_replace('/[^0-9Xx]/', '', $code));

        return null === $code || '' === $code || \strlen($code) > 13 ? null : $code;
    }
}
