<?php

namespace App\Repository;

use App\Entity\Utilisateur;
use App\Enum\StatutCompte;
use Doctrine\Bundle\DoctrineBundle\Repository\ServiceEntityRepository;
use Doctrine\ORM\QueryBuilder;
use Doctrine\Persistence\ManagerRegistry;
use Symfony\Component\Security\Core\Exception\UnsupportedUserException;
use Symfony\Component\Security\Core\User\PasswordAuthenticatedUserInterface;
use Symfony\Component\Security\Core\User\PasswordUpgraderInterface;

/**
 * @extends ServiceEntityRepository<Utilisateur>
 */
class UtilisateurRepository extends ServiceEntityRepository implements PasswordUpgraderInterface
{
    public function __construct(ManagerRegistry $registry)
    {
        parent::__construct($registry, Utilisateur::class);
    }

    /**
     * Ré-hache automatiquement le mot de passe quand l'algorithme évolue.
     */
    public function upgradePassword(PasswordAuthenticatedUserInterface $user, string $newHashedPassword): void
    {
        if (!$user instanceof Utilisateur) {
            throw new UnsupportedUserException(\sprintf('Instances of "%s" are not supported.', $user::class));
        }

        $user->setMotDePasse($newHashedPassword);
        $this->getEntityManager()->flush();
    }

    public function parPseudo(?string $pseudo): ?Utilisateur
    {
        $pseudo = mb_strtolower(ltrim(trim((string) $pseudo), '@'));

        return '' === $pseudo ? null : $this->findOneBy(['pseudo' => $pseudo]);
    }

    /**
     * Recherche de profils actifs par nom d'utilisateur (ceux qui commencent par le texte d'abord).
     */
    public function requeteRecherche(string $texte): QueryBuilder
    {
        $echappe = addcslashes(mb_strtolower(ltrim(trim($texte), '@')), '%_');

        return $this->createQueryBuilder('u')
            ->andWhere('u.pseudo LIKE :texte')
            ->andWhere('u.statut = :actif')
            ->setParameter('texte', '%'.$echappe.'%')
            ->setParameter('actif', StatutCompte::ACTIF)
            ->addSelect('CASE WHEN u.pseudo LIKE :debut THEN 0 ELSE 1 END AS HIDDEN priorite')
            ->setParameter('debut', $echappe.'%')
            ->orderBy('priorite', 'ASC')
            ->addOrderBy('u.pseudo', 'ASC');
    }

    /**
     * Liste des comptes pour l'administrateur, les plus récents d'abord.
     */
    public function requeteAdmin(?string $texte): QueryBuilder
    {
        $requete = $this->createQueryBuilder('u')->orderBy('u.createdAt', 'DESC')->addOrderBy('u.id', 'DESC');
        if (null !== $texte && '' !== trim($texte)) {
            $echappe = addcslashes(mb_strtolower(ltrim(trim($texte), '@')), '%_');
            $requete->andWhere('u.pseudo LIKE :texte OR u.email LIKE :texte')->setParameter('texte', '%'.$echappe.'%');
        }

        return $requete;
    }
}
