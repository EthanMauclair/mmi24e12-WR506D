<?php

namespace App\Repository;

use App\Entity\Abonnement;
use App\Entity\Article;
use App\Entity\Logement;
use App\Entity\Piece;
use App\Entity\Stockage;
use App\Entity\Utilisateur;
use App\Enum\FamilleCategorie;
use App\Enum\StatutAbonnement;
use App\Enum\StatutArticle;
use App\Enum\StatutCompte;
use Doctrine\Bundle\DoctrineBundle\Repository\ServiceEntityRepository;
use Doctrine\ORM\QueryBuilder;
use Doctrine\Persistence\ManagerRegistry;

/**
 * @extends ServiceEntityRepository<Article>
 */
class ArticleRepository extends ServiceEntityRepository
{
    /** Articles affichés dans le logement : les prêtés sont masqués, les vendus n'y sont plus */
    public const VISIBLES_DANS_LOGEMENT = [StatutArticle::RANGE, StatutArticle::EN_VENTE];

    public function __construct(ManagerRegistry $registry)
    {
        parent::__construct($registry, Article::class);
    }

    /**
     * Nombre d'articles visibles par pièce et par stockage d'un logement.
     *
     * @return array{pieces: array<int, int>, stockages: array<int, int>}
     */
    public function compteurs(Logement $logement, ?int $categorieId = null): array
    {
        $requete = $this->createQueryBuilder('a')
            ->select('IDENTITY(a.piece) AS piece, IDENTITY(a.stockage) AS stockage, COUNT(a.id) AS n')
            ->andWhere('a.logement = :logement')
            ->andWhere('a.statut IN (:visibles)')
            ->setParameter('logement', $logement)
            ->setParameter('visibles', self::VISIBLES_DANS_LOGEMENT)
            ->groupBy('a.piece, a.stockage');
        if (null !== $categorieId) {
            $requete->andWhere('a.categorie = :categorie')->setParameter('categorie', $categorieId);
        }

        $compteurs = ['pieces' => [], 'stockages' => []];
        foreach ($requete->getQuery()->getArrayResult() as $ligne) {
            $compteurs['pieces'][(int) $ligne['piece']] = ($compteurs['pieces'][(int) $ligne['piece']] ?? 0) + (int) $ligne['n'];
            if (null !== $ligne['stockage']) {
                $compteurs['stockages'][(int) $ligne['stockage']] = (int) $ligne['n'];
            }
        }

        return $compteurs;
    }

    /**
     * Articles visibles d'une pièce (tous ses stockages compris) ou d'un stockage, les plus récents d'abord.
     */
    public function requeteRangement(Piece|Stockage $lieu, ?int $categorieId = null): QueryBuilder
    {
        $requete = $this->createQueryBuilder('a')
            ->join('a.categorie', 'c')->addSelect('c')
            ->andWhere($lieu instanceof Piece ? 'a.piece = :lieu' : 'a.stockage = :lieu')
            ->andWhere('a.statut IN (:visibles)')
            ->setParameter('lieu', $lieu)
            ->setParameter('visibles', self::VISIBLES_DANS_LOGEMENT)
            ->orderBy('a.createdAt', 'DESC')
            ->addOrderBy('a.id', 'DESC');
        if (null !== $categorieId) {
            $requete->andWhere('a.categorie = :categorie')->setParameter('categorie', $categorieId);
        }

        return $requete;
    }

    /** Articles prêtés de ce lieu, masqués de la liste (« 2 articles prêtés ne sont pas affichés ») */
    public function compterPretes(Piece|Stockage $lieu): int
    {
        return $this->count([$lieu instanceof Piece ? 'piece' : 'stockage' => $lieu, 'statut' => StatutArticle::PRETE]);
    }

    /**
     * « Où est rangé… ? » : articles visibles du logement dont le nom, la catégorie ou un détail correspond.
     *
     * @return list<Article>
     */
    public function rechercher(Logement $logement, string $texte, int $limite = 30): array
    {
        $motif = '%'.addcslashes(trim($texte), '%_').'%';

        return $this->createQueryBuilder('a')
            ->join('a.categorie', 'c')->addSelect('c')
            ->leftJoin('App\Entity\DetailVetement', 'dv', 'WITH', 'dv.article = a')
            ->leftJoin('App\Entity\DetailLivre', 'dl', 'WITH', 'dl.article = a')
            ->leftJoin('App\Entity\DetailVinyle', 'dvi', 'WITH', 'dvi.article = a')
            ->andWhere('a.logement = :logement')
            ->andWhere('a.statut IN (:visibles)')
            ->andWhere('a.titre LIKE :motif OR c.nom LIKE :motif OR dv.marque LIKE :motif OR dv.couleur LIKE :motif OR dl.auteur LIKE :motif OR dvi.artiste LIKE :motif')
            ->setParameter('logement', $logement)
            ->setParameter('visibles', self::VISIBLES_DANS_LOGEMENT)
            ->setParameter('motif', $motif)
            ->orderBy('a.titre', 'ASC')
            ->setMaxResults($limite)
            ->getQuery()
            ->getResult();
    }

    /**
     * Collection d'un profil : ses articles rangés et non privés.
     */
    public function requeteCollection(Utilisateur $membre, ?int $categorieId = null): QueryBuilder
    {
        $requete = $this->createQueryBuilder('a')
            ->join('a.categorie', 'c')->addSelect('c')
            ->andWhere('a.proprietaire = :membre')
            ->andWhere('a.statut = :range')
            ->andWhere('a.estPrive = false')
            ->setParameter('membre', $membre)
            ->setParameter('range', StatutArticle::RANGE)
            ->orderBy('a.createdAt', 'DESC')
            ->addOrderBy('a.id', 'DESC');
        if (null !== $categorieId) {
            $requete->andWhere('a.categorie = :categorie')->setParameter('categorie', $categorieId);
        }

        return $requete;
    }

    /**
     * Fil « Nouveaux articles » : Collection des comptes suivis, du plus récent au plus ancien.
     */
    public function requeteFil(Utilisateur $membre): QueryBuilder
    {
        return $this->createQueryBuilder('a')
            ->join('a.categorie', 'c')->addSelect('c')
            ->join('a.proprietaire', 'p')->addSelect('p')
            ->join(Abonnement::class, 'ab', 'WITH', 'ab.suivi = p AND ab.abonne = :membre AND ab.statut = :accepte')
            ->andWhere('a.statut = :range')
            ->andWhere('a.estPrive = false')
            ->andWhere('p.statut = :actif')
            ->setParameter('membre', $membre)
            ->setParameter('accepte', StatutAbonnement::ACCEPTE)
            ->setParameter('range', StatutArticle::RANGE)
            ->setParameter('actif', StatutCompte::ACTIF)
            ->orderBy('a.createdAt', 'DESC')
            ->addOrderBy('a.id', 'DESC');
    }

    /**
     * Articles qui peuvent entrer dans un look : vêtements et accessoires rangés et non privés du membre.
     *
     * @return list<Article>
     */
    public function pourGenerateur(Utilisateur $membre): array
    {
        return $this->createQueryBuilder('a')
            ->join('a.categorie', 'c')->addSelect('c')
            ->andWhere('a.proprietaire = :membre')
            ->andWhere('a.statut = :range')
            ->andWhere('a.estPrive = false')
            ->andWhere('c.famille IN (:familles)')
            ->setParameter('membre', $membre)
            ->setParameter('range', StatutArticle::RANGE)
            ->setParameter('familles', [FamilleCategorie::VETEMENT, FamilleCategorie::ACCESSOIRE])
            ->getQuery()
            ->getResult();
    }
}
