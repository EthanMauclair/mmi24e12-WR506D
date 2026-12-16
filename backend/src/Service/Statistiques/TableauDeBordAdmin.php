<?php

namespace App\Service\Statistiques;

use App\Api\Presentateur;
use App\Enum\MotifSignalement;
use App\Enum\TypeCible;
use App\Repository\SignalementRepository;
use App\Repository\UtilisateurRepository;

/**
 * Tableau de bord de l'administrateur : inscriptions, membres, contenus, marché et modération de toute l'application.
 */
final class TableauDeBordAdmin
{
    private const NB_COMPTES = 5;

    public function __construct(
        private readonly Mesures $mesures,
        private readonly SignalementRepository $signalements,
        private readonly UtilisateurRepository $utilisateurs,
        private readonly Presentateur $presentateur,
    ) {
    }

    /**
     * @return array<string, mixed>
     */
    public function pour(Periode $periode): array
    {
        $nouveautes = fn (string $source, string $date) => [
            'total' => $this->mesures->total($source),
            'nouveaux' => $this->mesures->comparer($periode, $source, $date),
        ];
        $inscrits = 'utilisateur u WHERE 1 = 1';
        $ventes = "annonce an WHERE an.statut = 'VENDUE'";
        $montant = 'SUM(CASE WHEN % THEN an.prix ELSE 0 END)';

        return [
            'periode' => $periode->presenter(),
            'inscrits' => $nouveautes($inscrits, 'u.created_at') + ['courbe' => $this->mesures->courbe($periode, $inscrits, 'u.created_at')],
            'membres' => $this->membres(),
            'contenus' => [
                'articles' => $nouveautes('article a WHERE 1 = 1', 'a.created_at'),
                'looks' => $nouveautes('look l WHERE 1 = 1', 'l.created_at'),
                'annonces' => $nouveautes('annonce an WHERE 1 = 1', 'an.created_at'),
                'commentaires' => $nouveautes('commentaire c WHERE 1 = 1', 'c.created_at'),
                'messages' => $nouveautes('message m WHERE 1 = 1', 'm.envoye_at'),
            ],
            'marche' => [
                'ventes' => ['total' => $this->mesures->total($ventes), 'periode' => $this->mesures->comparer($periode, $ventes, 'an.vendue_at')],
                'montant' => ['total' => $this->mesures->total($ventes, agregat: 'SUM(an.prix)'), 'periode' => $this->mesures->comparer($periode, $ventes, 'an.vendue_at', $montant)],
            ],
            'moderation' => $this->moderation($periode),
            'aSurveiller' => $this->aSurveiller(),
        ];
    }

    /**
     * @return array<string, int>
     */
    private function membres(): array
    {
        $ligne = $this->mesures->lignes(
            "SELECT SUM(derniere_connexion_at >= :sept) AS actifs7, SUM(derniere_connexion_at >= :trente) AS actifs30,
                SUM(date_naissance <= :majorite) AS adultes, SUM(date_naissance > :majorite) AS mineurs,
                SUM(statut = 'ACTIF') AS actifs, SUM(statut = 'BLOQUE') AS bloques, SUM(statut = 'BANNI') AS bannis
             FROM utilisateur",
            [
                'sept' => (new \DateTimeImmutable('-7 days'))->format('Y-m-d H:i:s'),
                'trente' => (new \DateTimeImmutable('-30 days'))->format('Y-m-d H:i:s'),
                'majorite' => (new \DateTimeImmutable('-18 years'))->format('Y-m-d'),
            ],
        )[0];

        return array_map(intval(...), $ligne);
    }

    /**
     * @return array<string, mixed>
     */
    private function moderation(Periode $periode): array
    {
        $repartition = fn (string $colonne) => array_column($this->mesures->lignes(
            "SELECT s.$colonne AS cle, COUNT(*) AS n FROM signalement s WHERE s.created_at >= :debut GROUP BY s.$colonne",
            ['debut' => $periode->parametres()['debut']],
        ), 'n', 'cle');
        $motifs = $repartition('motif');
        $types = $repartition('cible_type');
        $traites = "signalement s WHERE s.statut = 'TRAITE'";
        $journal = fn (string $domaine, string $action) => $this->mesures->comparer(
            $periode,
            'journal_admin j WHERE j.domaine = :domaine AND j.action = :action',
            'j.created_at',
            parametres: ['domaine' => $domaine, 'action' => $action],
        );
        $nbTraites = $this->mesures->comparer($periode, $traites, 's.traite_at');
        $delai = $this->mesures->comparer($periode, $traites, 's.traite_at', 'AVG(CASE WHEN % THEN TIMESTAMPDIFF(MINUTE, s.created_at, s.traite_at) END) / 60');

        return [
            'aTraiter' => $this->signalements->compterOuverts(),
            'recus' => $this->mesures->comparer($periode, 'signalement s WHERE 1 = 1', 's.created_at'),
            'traites' => $nbTraites,
            // Délai moyen en heures ; null quand rien n'a été traité
            'delaiHeures' => [
                'valeur' => 0 === $nbTraites['valeur'] ? null : $delai['valeur'],
                'precedent' => 0 === $nbTraites['precedent'] ? null : $delai['precedent'],
            ],
            'parMotif' => array_map(static fn (string $m) => ['motif' => $m, 'nombre' => (int) ($motifs[$m] ?? 0)], MotifSignalement::valeurs()),
            'parType' => array_map(static fn (string $t) => ['type' => $t, 'nombre' => (int) ($types[$t] ?? 0)], TypeCible::valeurs()),
            'sanctions' => [
                'contenusSupprimes' => $journal('SIGNALEMENTS', 'SUPPRIME'),
                'comptesBloques' => $journal('COMPTES', 'BLOQUE'),
                'comptesBannis' => $journal('COMPTES', 'BANNI'),
                'comptesSupprimes' => $journal('COMPTES', 'SUPPRIME'),
            ],
        ];
    }

    /**
     * Comptes les plus signalés, hors signalements classés sans suite et comptes déjà bannis.
     *
     * @return list<array<string, mixed>>
     */
    private function aSurveiller(): array
    {
        $lignes = $this->mesures->lignes(
            "SELECT s.membre_signale_id AS id, COUNT(*) AS signalements, SUM(s.statut = 'OUVERT') AS ouverts, MAX(s.created_at) AS dernier
             FROM signalement s JOIN utilisateur u ON u.id = s.membre_signale_id
             WHERE u.statut <> 'BANNI' AND (s.decision IS NULL OR s.decision <> 'CLASSE_SANS_SUITE')
             GROUP BY s.membre_signale_id ORDER BY signalements DESC, dernier DESC LIMIT ".self::NB_COMPTES,
        );
        $membres = [];
        foreach ($this->utilisateurs->findBy(['id' => array_column($lignes, 'id')]) as $membre) {
            $membres[$membre->getId()] = $membre;
        }

        return array_map(fn (array $l) => $this->presentateur->membre($membres[$l['id']]) + [
            'statut' => $membres[$l['id']]->getStatut()->value,
            'signalements' => (int) $l['signalements'],
            'ouverts' => (int) $l['ouverts'],
            'dernierAt' => (new \DateTimeImmutable($l['dernier']))->format(\DATE_ATOM),
        ], $lignes);
    }
}
