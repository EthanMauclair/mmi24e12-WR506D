<?php

namespace App\Service\Statistiques;

use App\Api\Presentateur;
use App\Entity\Utilisateur;
use App\Repository\EvaluationRepository;
use App\Repository\LookRepository;

/**
 * Tableau de bord personnel, calculé à partir des seules données du membre :
 * son audience (profil et looks) et sa boutique (annonces, ventes et achats).
 */
final class TableauDeBord
{
    private const NB_LOOKS = 3;
    private const NB_ANNONCES = 5;
    private const NB_MOIS = 12;

    public function __construct(
        private readonly Mesures $mesures,
        private readonly EvaluationRepository $evaluations,
        private readonly LookRepository $looks,
        private readonly Presentateur $presentateur,
    ) {
    }

    /**
     * @return array<string, mixed>
     */
    public function pour(Utilisateur $membre, Periode $periode): array
    {
        return [
            'periode' => $periode->presenter(),
            'audience' => $this->audience($membre, $periode),
            'boutique' => $this->boutique($membre, $periode),
        ];
    }

    /**
     * @return array<string, mixed>
     */
    private function audience(Utilisateur $membre, Periode $periode): array
    {
        $moi = ['moi' => $membre->getId()];
        $abonnes = "abonnement ab WHERE ab.suivi_id = :moi AND ab.statut = 'ACCEPTE'";
        $jaime = $this->mesures->comparer($periode, 'like_look lk JOIN look l ON l.id = lk.look_id WHERE l.createur_id = :moi AND lk.utilisateur_id <> :moi', 'lk.created_at', parametres: $moi);
        $commentaires = $this->mesures->comparer($periode, 'commentaire c JOIN look l ON l.id = c.look_id WHERE l.createur_id = :moi AND c.auteur_id <> :moi', 'c.created_at', parametres: $moi);
        // La jointure écarte les vues de looks supprimés depuis, dont les j'aime ont disparu aussi
        $vuesLooks = $this->mesures->comparer($periode, "vue v JOIN look l ON l.id = v.cible_id AND v.type = 'LOOK' WHERE l.createur_id = :moi", 'v.jour', parametres: $moi);
        $interactions = ['valeur' => $jaime['valeur'] + $commentaires['valeur'], 'precedent' => $jaime['precedent'] + $commentaires['precedent']];
        $taux = static fn (string $cle): ?float => 0 === $vuesLooks[$cle] ? null : round(100 * $interactions[$cle] / $vuesLooks[$cle], 1);

        return [
            'abonnes' => [
                'total' => $this->mesures->total($abonnes, $moi),
                'nouveaux' => $this->mesures->comparer($periode, $abonnes, 'ab.accepte_at', parametres: $moi),
                'courbe' => $this->mesures->courbe($periode, $abonnes, 'ab.accepte_at', $moi),
            ],
            'vuesProfil' => $this->mesures->comparer($periode, "vue v WHERE v.proprietaire_id = :moi AND v.type = 'PROFIL'", 'v.jour', parametres: $moi),
            'comptesTouches' => $this->mesures->comparer($periode, 'vue v WHERE v.proprietaire_id = :moi', 'v.jour', 'COUNT(DISTINCT CASE WHEN % THEN v.visiteur_id END)', $moi),
            'interactions' => $interactions + ['jaime' => $jaime['valeur'], 'commentaires' => $commentaires['valeur']],
            'vuesLooks' => $vuesLooks,
            'tauxEngagement' => ['valeur' => $taux('valeur'), 'precedent' => $taux('precedent')],
            'meilleursLooks' => $this->meilleursLooks($membre, $periode),
        ];
    }

    /**
     * Looks publiés qui ont fait réagir pendant la période, les plus aimés et commentés d'abord.
     *
     * @return list<array<string, mixed>>
     */
    private function meilleursLooks(Utilisateur $membre, Periode $periode): array
    {
        $lignes = $this->mesures->lignes(
            "SELECT * FROM (
                SELECT l.id,
                    (SELECT COUNT(*) FROM like_look lk WHERE lk.look_id = l.id AND lk.utilisateur_id <> :moi AND lk.created_at >= :debut) AS jaime,
                    (SELECT COUNT(*) FROM commentaire c WHERE c.look_id = l.id AND c.auteur_id <> :moi AND c.created_at >= :debut) AS commentaires,
                    (SELECT COUNT(*) FROM vue v WHERE v.type = 'LOOK' AND v.cible_id = l.id AND v.jour >= :debut) AS vues
                FROM look l WHERE l.createur_id = :moi AND l.statut = 'PUBLIE'
             ) t WHERE jaime + commentaires + vues > 0 ORDER BY jaime + commentaires DESC, vues DESC, id DESC LIMIT ".self::NB_LOOKS,
            ['moi' => $membre->getId(), 'debut' => $periode->parametres()['debut']],
        );
        $looks = [];
        foreach ($this->presentateur->looks($this->looks->findBy(['id' => array_column($lignes, 'id')]), $membre) as $look) {
            $looks[$look['id']] = $look;
        }

        return array_map(static fn (array $l) => [
            'id' => (int) $l['id'],
            'titre' => $looks[$l['id']]['titre'],
            'articles' => \array_slice($looks[$l['id']]['articles'], 0, 4),
            'jaime' => (int) $l['jaime'],
            'commentaires' => (int) $l['commentaires'],
            'vues' => (int) $l['vues'],
        ], $lignes);
    }

    /**
     * @return array<string, mixed>
     */
    private function boutique(Utilisateur $membre, Periode $periode): array
    {
        $moi = ['moi' => $membre->getId()];
        $miennes = 'annonce an JOIN article a ON a.id = an.article_id WHERE a.proprietaire_id = :moi';
        $vendues = $miennes." AND an.statut = 'VENDUE'";
        $achats = "annonce an WHERE an.acheteur_id = :moi AND an.statut = 'VENDUE'";
        $montant = 'SUM(CASE WHEN % THEN an.prix ELSE 0 END)';
        $parStatut = array_column($this->mesures->lignes("SELECT an.statut, COUNT(*) AS n FROM $miennes GROUP BY an.statut", $moi), 'n', 'statut');

        return [
            'ventes' => [
                'montant' => $this->mesures->comparer($periode, $vendues, 'an.vendue_at', $montant, $moi),
                'nombre' => $this->mesures->comparer($periode, $vendues, 'an.vendue_at', parametres: $moi),
                'parMois' => $this->ventesParMois($vendues, $moi),
            ],
            'annonces' => [
                'enLigne' => (int) ($parStatut['EN_VENTE'] ?? 0),
                'reservees' => (int) ($parStatut['RESERVEE'] ?? 0),
                'vendues' => (int) ($parStatut['VENDUE'] ?? 0),
            ],
            'vues' => $this->mesures->comparer($periode, "vue v WHERE v.proprietaire_id = :moi AND v.type = 'ANNONCE'", 'v.jour', parametres: $moi),
            'acheteursInteresses' => $this->mesures->comparer($periode, 'conversation co JOIN annonce an ON an.id = co.annonce_id JOIN article a ON a.id = an.article_id WHERE a.proprietaire_id = :moi', 'co.created_at', parametres: $moi),
            'favoris' => $this->mesures->comparer($periode, 'favori_annonce f JOIN annonce an ON an.id = f.annonce_id JOIN article a ON a.id = an.article_id WHERE a.proprietaire_id = :moi', 'f.created_at', parametres: $moi),
            'parAnnonce' => $this->parAnnonce($membre, $periode),
            'evaluations' => $this->evaluations->resume($membre),
            'achats' => [
                'nombre' => $this->mesures->comparer($periode, $achats, 'an.vendue_at', parametres: $moi),
                'montant' => $this->mesures->comparer($periode, $achats, 'an.vendue_at', $montant, $moi),
            ],
        ];
    }

    /**
     * Mes annonces en cours, les plus vues pendant la période d'abord.
     *
     * @return list<array<string, mixed>>
     */
    private function parAnnonce(Utilisateur $membre, Periode $periode): array
    {
        $lignes = $this->mesures->lignes(
            "SELECT an.id, a.titre, an.statut,
                (SELECT COUNT(*) FROM vue v WHERE v.type = 'ANNONCE' AND v.cible_id = an.id AND v.jour >= :debut) AS vues,
                (SELECT COUNT(*) FROM favori_annonce f WHERE f.annonce_id = an.id AND f.created_at >= :debut) AS favoris,
                (SELECT COUNT(*) FROM conversation co WHERE co.annonce_id = an.id AND co.created_at >= :debut) AS interesses
             FROM annonce an JOIN article a ON a.id = an.article_id
             WHERE a.proprietaire_id = :moi AND an.statut IN ('EN_VENTE', 'RESERVEE')
             ORDER BY vues DESC, favoris DESC, interesses DESC, an.id DESC LIMIT ".self::NB_ANNONCES,
            ['moi' => $membre->getId(), 'debut' => $periode->parametres()['debut']],
        );

        return array_map(static fn (array $l) => [
            'id' => (int) $l['id'],
            'titre' => $l['titre'],
            'statut' => $l['statut'],
            'vues' => (int) $l['vues'],
            'favoris' => (int) $l['favoris'],
            'acheteursInteresses' => (int) $l['interesses'],
        ], $lignes);
    }

    /**
     * Montant des ventes des douze derniers mois, quelle que soit la période choisie.
     *
     * @param array<string, mixed> $parametres
     *
     * @return list<array{mois: string, montant: float, nombre: int}>
     */
    private function ventesParMois(string $vendues, array $parametres): array
    {
        $premier = (new \DateTimeImmutable('first day of this month midnight'))->modify('-'.(self::NB_MOIS - 1).' months');
        $lignes = $this->mesures->lignes(
            "SELECT DATE_FORMAT(an.vendue_at, '%Y-%m') AS mois, SUM(an.prix) AS montant, COUNT(*) AS nombre FROM $vendues AND an.vendue_at >= :premier GROUP BY mois",
            $parametres + ['premier' => $premier->format('Y-m-d H:i:s')],
        );
        $parMois = array_column($lignes, null, 'mois');

        return array_map(static function (int $n) use ($premier, $parMois) {
            $mois = $premier->modify('+'.$n.' months')->format('Y-m');

            return ['mois' => $mois, 'montant' => (float) ($parMois[$mois]['montant'] ?? 0), 'nombre' => (int) ($parMois[$mois]['nombre'] ?? 0)];
        }, range(0, self::NB_MOIS - 1));
    }
}
