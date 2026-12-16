<?php

namespace App\Repository;

use App\Entity\Annonce;
use App\Entity\Article;
use App\Entity\FavoriAnnonce;
use App\Entity\Utilisateur;
use App\Enum\StatutAnnonce;
use App\Enum\StatutCompte;
use Doctrine\Bundle\DoctrineBundle\Repository\ServiceEntityRepository;
use Doctrine\ORM\QueryBuilder;
use Doctrine\Persistence\ManagerRegistry;

/**
 * @extends ServiceEntityRepository<Annonce>
 */
class AnnonceRepository extends ServiceEntityRepository
{
    public const ACTIVES = [StatutAnnonce::EN_VENTE, StatutAnnonce::RESERVEE];

    public function __construct(ManagerRegistry $registry)
    {
        parent::__construct($registry, Annonce::class);
    }

    /**
     * Indique si l'article de l'annonce a déjà une autre annonce en vente ou réservée.
     */
    public function existeAutreAnnonceActive(Annonce $annonce): bool
    {
        $qb = $this->createQueryBuilder('a')
            ->select('COUNT(a.id)')
            ->andWhere('a.article = :article')
            ->andWhere('a.statut IN (:statuts)')
            ->setParameter('article', $annonce->getArticle())
            ->setParameter('statuts', self::ACTIVES);

        if (null !== $annonce->getId()) {
            $qb->andWhere('a.id != :id')->setParameter('id', $annonce->getId());
        }

        return (int) $qb->getQuery()->getSingleScalarResult() > 0;
    }

    public function active(Article $article): ?Annonce
    {
        return $this->findOneBy(['article' => $article, 'statut' => self::ACTIVES]);
    }

    /**
     * Marché : annonces en vente ou réservées de comptes actifs, les plus récentes d'abord.
     */
    public function requeteMarche(?int $categorieId, ?string $recherche): QueryBuilder
    {
        $requete = $this->createQueryBuilder('an')
            ->join('an.article', 'a')->addSelect('a')
            ->join('a.categorie', 'c')->addSelect('c')
            ->join('a.proprietaire', 'v')->addSelect('v')
            ->andWhere('an.statut IN (:actives)')
            ->andWhere('v.statut = :actif')
            ->setParameter('actives', self::ACTIVES)
            ->setParameter('actif', StatutCompte::ACTIF)
            ->orderBy('an.createdAt', 'DESC')
            ->addOrderBy('an.id', 'DESC');
        if (null !== $categorieId) {
            $requete->andWhere('a.categorie = :categorie')->setParameter('categorie', $categorieId);
        }
        if (null !== $recherche && '' !== trim($recherche)) {
            $requete->andWhere('a.titre LIKE :texte OR c.nom LIKE :texte')
                ->setParameter('texte', '%'.addcslashes(trim($recherche), '%_').'%');
        }

        return $requete;
    }

    /**
     * Rubrique « En vente » d'un profil.
     */
    public function requeteEnVente(Utilisateur $vendeur, ?int $categorieId): QueryBuilder
    {
        $requete = $this->createQueryBuilder('an')
            ->join('an.article', 'a')->addSelect('a')
            ->andWhere('a.proprietaire = :vendeur')
            ->andWhere('an.statut IN (:actives)')
            ->setParameter('vendeur', $vendeur)
            ->setParameter('actives', self::ACTIVES)
            ->orderBy('an.createdAt', 'DESC');
        if (null !== $categorieId) {
            $requete->andWhere('a.categorie = :categorie')->setParameter('categorie', $categorieId);
        }

        return $requete;
    }

    /**
     * Mes ventes : annonces en cours (en vente ou réservées), ou historique des ventes conclues.
     */
    public function requeteMesVentes(Utilisateur $vendeur, bool $historique): QueryBuilder
    {
        return $this->createQueryBuilder('an')
            ->join('an.article', 'a')->addSelect('a')
            ->andWhere('a.proprietaire = :vendeur')
            ->andWhere('an.statut IN (:statuts)')
            ->setParameter('vendeur', $vendeur)
            ->setParameter('statuts', $historique ? [StatutAnnonce::VENDUE] : self::ACTIVES)
            ->orderBy($historique ? 'an.vendueAt' : 'an.createdAt', 'DESC')
            ->addOrderBy('an.id', 'DESC');
    }

    /**
     * Annonces gardées en favori, encore disponibles, la dernière ajoutée d'abord.
     */
    public function requeteMesFavoris(Utilisateur $membre): QueryBuilder
    {
        return $this->createQueryBuilder('an')
            ->join('an.article', 'a')->addSelect('a')
            ->join('a.proprietaire', 'v')->addSelect('v')
            ->join(FavoriAnnonce::class, 'f', 'WITH', 'f.annonce = an AND f.utilisateur = :membre')
            ->andWhere('an.statut IN (:actives)')
            ->andWhere('v.statut = :actif')
            ->setParameter('membre', $membre)
            ->setParameter('actives', self::ACTIVES)
            ->setParameter('actif', StatutCompte::ACTIF)
            ->orderBy('f.createdAt', 'DESC')
            ->addOrderBy('f.id', 'DESC');
    }

    /**
     * Mes achats : mes réservations en cours et mes achats conclus.
     */
    public function requeteMesAchats(Utilisateur $acheteur): QueryBuilder
    {
        return $this->createQueryBuilder('an')
            ->join('an.article', 'a')->addSelect('a')
            ->andWhere('an.acheteur = :acheteur')
            ->andWhere('an.statut IN (:statuts)')
            ->setParameter('acheteur', $acheteur)
            ->setParameter('statuts', [StatutAnnonce::RESERVEE, StatutAnnonce::VENDUE])
            ->addSelect('CASE WHEN an.statut = :reservee THEN 0 ELSE 1 END AS HIDDEN ordre')
            ->setParameter('reservee', StatutAnnonce::RESERVEE)
            ->orderBy('ordre', 'ASC')
            ->addOrderBy('an.reserveeAt', 'DESC');
    }
}
