<?php

namespace App\DataFixtures;

use App\Entity\Abonnement;
use App\Entity\Annonce;
use App\Entity\Article;
use App\Entity\Categorie;
use App\Entity\Commentaire;
use App\Entity\Conversation;
use App\Entity\DetailLivre;
use App\Entity\DetailVetement;
use App\Entity\DetailVinyle;
use App\Entity\Evaluation;
use App\Entity\FavoriAnnonce;
use App\Entity\InvitationLogement;
use App\Entity\JournalAdmin;
use App\Entity\LikeLook;
use App\Entity\Logement;
use App\Entity\Look;
use App\Entity\Message;
use App\Entity\Notification;
use App\Entity\Piece;
use App\Entity\Pret;
use App\Entity\Rattachement;
use App\Entity\Signalement;
use App\Entity\Stockage;
use App\Entity\TypePiece;
use App\Entity\TypeStockage;
use App\Entity\Utilisateur;
use App\Entity\Vue;
use App\Enum\ActionJournal;
use App\Enum\DecisionSignalement;
use App\Enum\DomaineJournal;
use App\Enum\EtatArticle;
use App\Enum\FamilleCategorie;
use App\Enum\ModeAjout;
use App\Enum\MotifSignalement;
use App\Enum\StatutArticle;
use App\Enum\StatutCompte;
use App\Enum\TypeCible;
use App\Enum\TypeInvitation;
use App\Enum\TypeNotification;
use App\Enum\TypeVue;
use Doctrine\Bundle\FixturesBundle\Fixture;
use Doctrine\Bundle\FixturesBundle\FixtureGroupInterface;
use Doctrine\Common\DataFixtures\DependentFixtureInterface;
use Doctrine\Persistence\ObjectManager;
use Symfony\Component\PasswordHasher\Hasher\UserPasswordHasherInterface;

/**
 * Données de démonstration, reprises des maquettes (docs/penderie-maquettes) : le logement « Paris, rue des Lilas »
 * de @lea.martin, ses co-habitantes, des looks, des annonces, des prêts, des abonnements,
 * des vues, des favoris, des évaluations et des signalements.
 * Compte principal : lea.martin@exemple.fr. Tous les comptes ont le mot de passe ComptesFixtures::MOT_DE_PASSE.
 */
class DemoFixtures extends Fixture implements FixtureGroupInterface, DependentFixtureInterface
{
    private ObjectManager $manager;

    /** @var list<array{0: Article, 1: array<string, string>}> détails à créer une fois les articles en base */
    private array $details = [];

    /** @var array<string, Utilisateur> */
    private array $membres = [];

    public function __construct(private readonly UserPasswordHasherInterface $hacheur)
    {
    }

    public static function getGroups(): array
    {
        return ['demo'];
    }

    public function getDependencies(): array
    {
        return [ReferentielsFixtures::class, ComptesFixtures::class];
    }

    public function load(ObjectManager $manager): void
    {
        $this->manager = $manager;

        // ---------------------------------------------------------------- Comptes
        foreach ([
            ['lea.martin', 'Léa', '1996-03-12', false, 420],
            ['camille.r', 'Camille', '1994-11-02', false, 300],
            ['julie.b', 'Julie', '1998-06-20', false, 160],
            ['noa.p', 'Noa', '2000-01-08', true, 200],
            ['marie.dupont', 'Marie', '1972-09-30', false, 250],
            ['lea.m', 'Léa', '1999-04-17', false, 140],
            ['mathis.v', 'Mathis', '1997-12-01', false, 20],
            ['sarah.k', 'Sarah', '2001-07-23', false, 15],
            ['sam.d', 'Sam', '2011-05-14', false, 90],
            ['tom.l', 'Tom', '2012-10-03', false, 3],
            ['user4821', 'Alex', '1990-02-02', false, 23],
        ] as [$pseudo, $prenom, $naissance, $prive, $anciennete]) {
            $this->membres[$pseudo] = $this->membre($pseudo, $prenom, $naissance, $prive, $anciennete);
        }
        $m = $this->membres;
        $m['lea.martin']->setBio('Garde-robe capsule, vinyles et romans. Je vends ce que je ne porte plus.')->setPosition('Paris', 48.85341, 2.3488);
        $m['camille.r']->setBio('Laine, lin et beaux manteaux.');
        $m['user4821']->setStatut(StatutCompte::BLOQUE);

        // Mineurs : Sam est rattaché à Marie, la demande de Tom à Léa est en attente
        $this->manager->persist((new Rattachement($m['sam.d'], $m['marie.dupont']))->accepter());
        $this->manager->persist(new Rattachement($m['tom.l'], $m['lea.martin']));

        // ---------------------------------------------------------------- Logements
        $paris = $this->logement('Paris, rue des Lilas', [$m['lea.martin'], $m['camille.r'], $m['julie.b']]);
        $chambre = $this->piece($paris, 'Chambre');
        $armoire = $this->stockage($chambre, 'Armoire');
        $commode = $this->stockage($chambre, 'Commode');
        $etagereChambre = $this->stockage($chambre, 'Étagère');
        $salon = $this->piece($paris, 'Salon');
        $etagereSalon = $this->stockage($salon, 'Étagère');
        $commodeSalon = $this->stockage($salon, 'Commode');
        $bureau = $this->piece($paris, 'Bureau');
        $etagereBureau = $this->stockage($bureau, 'Étagère');

        $mamie = $this->logement('Chez Mamie', [$m['marie.dupont'], $m['sam.d']]);
        $salonMamie = $this->piece($mamie, 'Salon');
        $bibliotheque = $this->stockage($salonMamie, 'Bibliothèque');
        $chambreMamie = $this->piece($mamie, 'Chambre');
        $armoireMamie = $this->stockage($chambreMamie, 'Armoire');

        $lyon = $this->logement('Lyon, Croix-Rousse', [$m['noa.p']]);
        $chambreNoa = $this->piece($lyon, 'Chambre');
        $penderieNoa = $this->stockage($chambreNoa, 'Penderie');

        $bordeaux = $this->logement('Bordeaux, Chartrons', [$m['lea.m']]);
        $dressing = $this->piece($bordeaux, 'Dressing', 'Mon dressing');
        $penderieLea = $this->stockage($dressing, 'Penderie');

        // Marie invite Léa à rejoindre « Chez Mamie » (maquette 28b)
        $invitation = new InvitationLogement($mamie, $m['lea.martin'], TypeInvitation::INVITATION, $m['marie.dupont']);
        $this->manager->persist($invitation);

        // ---------------------------------------------------------------- Articles de Léa
        $lea = $m['lea.martin'];
        $a = [];
        $a['robeLin'] = $this->article($lea, $armoire, 'Robe', 'Robe midi en lin', ['marque' => 'Maison Ardoise', 'couleur' => 'Vert sauge', 'matiere' => 'Lin', 'taille' => '38'], 40, true, 'À repasser avant de la porter. Taille légèrement ample.');
        $a['pullCol'] = $this->article($lea, $armoire, 'Pull', 'Pull col roulé', ['marque' => 'COS', 'couleur' => 'Gris chiné', 'matiere' => 'Laine', 'taille' => 'M'], 38);
        $a['pantalon'] = $this->article($lea, $armoire, 'Pantalon', 'Pantalon taille haute', ['marque' => 'Sézane', 'couleur' => 'Noir', 'matiere' => 'Laine', 'taille' => '38'], 37);
        $a['trench'] = $this->article($lea, $armoire, 'Imperméable', 'Trench beige', ['marque' => 'Atelier Lune', 'couleur' => 'Beige', 'matiere' => 'Coton', 'taille' => '38'], 36);
        $a['robePortefeuille'] = $this->article($lea, $armoire, 'Robe', 'Robe portefeuille', ['couleur' => 'Terracotta', 'matiere' => 'Viscose', 'taille' => '38'], 35);
        $a['pullTorsade'] = $this->article($lea, $armoire, 'Pull', 'Pull torsadé écru', ['couleur' => 'Écru', 'matiere' => 'Laine', 'taille' => 'M'], 34, true);
        $a['pantalonLin'] = $this->article($lea, $armoire, 'Pantalon', 'Pantalon large en lin', ['couleur' => 'Sable', 'matiere' => 'Lin', 'taille' => '38'], 33);
        $a['gilet'] = $this->article($lea, $armoire, 'Gilet', 'Gilet en maille', ['couleur' => 'Crème', 'matiere' => 'Laine', 'taille' => 'M'], 32);
        $a['jean'] = $this->article($lea, $armoire, 'Jean', 'Jean droit brut', ['marque' => 'Levi\'s', 'couleur' => 'Brut', 'matiere' => 'Denim', 'taille' => '28'], 31, true);
        $a['vesteJean'] = $this->article($lea, $armoire, 'Veste', 'Veste en jean', ['couleur' => 'Bleu délavé', 'matiere' => 'Denim', 'taille' => 'S'], 30);
        $a['robeChemise'] = $this->article($lea, $armoire, 'Robe', 'Robe chemise', ['couleur' => 'Bleu ciel', 'matiere' => 'Coton', 'taille' => '38'], 29);
        $a['pullMarin'] = $this->article($lea, $armoire, 'Pull', 'Pull marin rayé', ['couleur' => 'Marine et blanc', 'matiere' => 'Coton', 'taille' => 'M'], 28);
        $a['pantalonCargo'] = $this->article($lea, $armoire, 'Pantalon', 'Pantalon cargo', ['couleur' => 'Kaki', 'matiere' => 'Coton', 'taille' => '38'], 27);
        $a['tshirt'] = $this->article($lea, $commode, 'T-shirt', 'T-shirt blanc', ['marque' => 'Petit Bateau', 'couleur' => 'Blanc', 'matiere' => 'Coton', 'taille' => 'S'], 26);
        $a['top'] = $this->article($lea, $commode, 'Top', 'Top en soie', ['couleur' => 'Bordeaux', 'matiere' => 'Soie', 'taille' => 'S'], 25);
        $a['montre'] = $this->article($lea, $commode, 'Montre', 'Montre cuir cognac', ['marque' => 'Cluse', 'modele' => 'Minuit', 'couleur' => 'Cognac', 'matiere' => 'Cuir'], 24);
        $a['baskets'] = $this->article($lea, $etagereChambre, 'Baskets', 'Baskets blanches', ['marque' => 'Veja', 'couleur' => 'Blanc', 'matiere' => 'Cuir', 'taille' => '38'], 23);
        $a['echarpe'] = $this->article($lea, $etagereChambre, 'Écharpe', 'Écharpe en laine', ['couleur' => 'Bordeaux', 'matiere' => 'Laine'], 22);
        $a['vinyle'] = $this->article($lea, $etagereSalon, 'Vinyle', 'Nuit blanche', ['artiste' => 'Les Heures Claires', 'ean' => '3760000000000'], 21, false, 'Pressage d\'origine, pochette en bon état.', ModeAjout::SCAN_CODE_BARRES);
        $a['livre'] = $this->article($lea, $etagereSalon, 'Livre', 'Le jardin des cendres', ['auteur' => 'Inès Morel'], 20, false, null, ModeAjout::SCAN_CODE_BARRES);
        $a['bd'] = $this->article($lea, $etagereBureau, 'Bande dessinée', 'Les sentiers du nord', ['auteur' => 'Hugo Renard'], 19);
        $a['pullVintage'] = $this->article($lea, $commodeSalon, 'Pull', 'Pull vintage moutarde', ['couleur' => 'Moutarde', 'matiere' => 'Laine', 'taille' => 'M'], 60);
        // Déjà vendus : ils nourrissent la courbe des ventes du tableau de bord
        $a['blazer'] = $this->article($lea, $armoire, 'Veste', 'Blazer gris chiné', ['couleur' => 'Gris', 'matiere' => 'Laine', 'taille' => '38'], 200);
        $a['jupe'] = $this->article($lea, $armoire, 'Robe', 'Robe plissée noire', ['couleur' => 'Noir', 'matiere' => 'Polyester', 'taille' => '38'], 180);
        $a['sac'] = $this->article($lea, $commode, 'Sac', 'Sac bandoulière camel', ['couleur' => 'Camel', 'matiere' => 'Cuir'], 120);

        // ---------------------------------------------------------------- Articles des autres membres
        $camille = $m['camille.r'];
        $c = [];
        $c['manteau'] = $this->article($camille, $armoire, 'Manteau', 'Manteau laine camel', ['marque' => 'Atelier Lune', 'couleur' => 'Camel', 'matiere' => 'Laine', 'taille' => '40'], 50, false, 'Doublure en satin, deux poches intérieures.');
        $c['pullNoir'] = $this->article($camille, $armoire, 'Pull', 'Pull col roulé noir', ['couleur' => 'Noir', 'matiere' => 'Mérinos', 'taille' => 'S'], 45);
        $c['pantalon'] = $this->article($camille, $armoire, 'Pantalon', 'Pantalon de tailleur', ['couleur' => 'Gris anthracite', 'matiere' => 'Laine', 'taille' => '36'], 44);
        $c['impermeable'] = $this->article($camille, $armoire, 'Imperméable', 'Imperméable sable', ['couleur' => 'Sable', 'matiere' => 'Coton ciré', 'taille' => '38'], 43);
        $c['montre'] = $this->article($camille, $commode, 'Montre', 'Montre acier fine', ['marque' => 'Lip', 'modele' => 'Himalaya', 'couleur' => 'Argent', 'matiere' => 'Acier'], 42);
        $c['bottines'] = $this->article($camille, $etagereChambre, 'Bottes', 'Bottines en cuir', ['couleur' => 'Noir', 'matiere' => 'Cuir', 'taille' => '39'], 41);
        $c['robeSoiree'] = $this->article($camille, $armoire, 'Robe', 'Robe de soirée noire', ['couleur' => 'Noir', 'matiere' => 'Crêpe', 'taille' => '36'], 39);

        $julie = $m['julie.b'];
        $j = [];
        $j['robeFleurie'] = $this->article($julie, $commodeSalon, 'Robe', 'Robe fleurie d\'été', ['couleur' => 'Fleuri', 'matiere' => 'Viscose', 'taille' => '36'], 55);
        $j['chemise'] = $this->article($julie, $commodeSalon, 'Chemise', 'Chemise blanche oversize', ['couleur' => 'Blanc', 'matiere' => 'Coton', 'taille' => 'M'], 18);
        $j['pantalon'] = $this->article($julie, $commodeSalon, 'Pantalon', 'Pantalon droit beige', ['couleur' => 'Beige', 'matiere' => 'Lin', 'taille' => '38'], 17);
        $j['pochette'] = $this->article($julie, $commodeSalon, 'Sac', 'Pochette dorée', ['couleur' => 'Doré', 'matiere' => 'Cuir'], 16);
        $j['mocassins'] = $this->article($julie, $commodeSalon, 'Chaussures de ville', 'Mocassins bordeaux', ['couleur' => 'Bordeaux', 'matiere' => 'Cuir', 'taille' => '38'], 15);

        $noa = $m['noa.p'];
        $n = [];
        $n['doudoune'] = $this->article($noa, $penderieNoa, 'Doudoune', 'Doudoune légère', ['couleur' => 'Bleu nuit', 'taille' => 'M'], 30);
        $n['montre'] = $this->article($noa, $penderieNoa, 'Montre', 'Montre acier', ['marque' => 'Seiko', 'couleur' => 'Argent', 'matiere' => 'Acier'], 29);
        $n['horizons'] = $this->article($noa, $penderieNoa, 'Vinyle', 'Horizons', ['artiste' => 'Clair Obscur'], 28);
        $n['sweat'] = $this->article($noa, $penderieNoa, 'Sweat', 'Sweat à capuche gris', ['couleur' => 'Gris', 'matiere' => 'Coton', 'taille' => 'L'], 27);
        $n['jogging'] = $this->article($noa, $penderieNoa, 'Pantalon', 'Jogging noir', ['couleur' => 'Noir', 'matiere' => 'Coton', 'taille' => 'L'], 26);

        $marie = $m['marie.dupont'];
        $mm = [];
        $mm['heuresLentes'] = $this->article($marie, $bibliotheque, 'Livre', 'Les heures lentes', ['auteur' => 'Anne Valois'], 70);
        $mm['trench'] = $this->article($marie, $armoireMamie, 'Imperméable', 'Trench classique', ['marque' => 'Burberry', 'couleur' => 'Beige', 'taille' => '40'], 65);
        $this->article($m['sam.d'], $armoireMamie, 'Sweat', 'Sweat du club de foot', ['couleur' => 'Vert', 'taille' => '14 ans'], 10);

        $leaM = $m['lea.m'];
        $this->article($leaM, $penderieLea, 'Robe', 'Robe pull côtelée', ['couleur' => 'Prune', 'matiere' => 'Laine', 'taille' => 'S'], 14);
        $this->article($leaM, $penderieLea, 'Jean', 'Jean mom', ['couleur' => 'Bleu clair', 'taille' => '36'], 13);

        $manager->flush();
        $this->creerDetails();

        // ---------------------------------------------------------------- Prêts (maquettes 22a, 22b)
        $this->pret($a['vesteJean'], $lea, null, 'Julie B.', '-59 days', 'Pour le mariage de sa sœur');
        $this->pret($a['robeChemise'], $lea, null, 'Mamie Jeanne', '-41 days');
        $this->pret($a['montre'], $lea, $noa, null, '-22 days', 'À rendre quand tu veux', '-5 days');
        $this->pret($a['pullMarin'], $lea, null, 'Léo', '-17 days');
        $this->pret($a['pantalonCargo'], $lea, null, 'Julie B.', '-80 days', 'Pour un week-end', null, '-60 days');
        $this->pret($j['pochette'], $julie, $lea, null, '-1 day', null, '+14 days');

        // ---------------------------------------------------------------- Ventes (maquettes 16 à 20)
        $manteau = $this->annonce($c['manteau'], '85', EtatArticle::TRES_BON_ETAT, '-6 days');
        $annonceRobe = $this->annonce($a['robePortefeuille'], '35', EtatArticle::TRES_BON_ETAT, '-14 days', $julie, '-2 days');
        $this->annonce($n['doudoune'], '55', EtatArticle::BON_ETAT, '-9 days');
        $montreNoa = $this->annonce($n['montre'], '75', EtatArticle::TRES_BON_ETAT, '-3 days');
        $this->annonce($mm['heuresLentes'], '5', EtatArticle::USE, '-12 days');
        $this->annonce($mm['trench'], '70', EtatArticle::TRES_BON_ETAT, '-20 days', $lea, '-4 days');
        $this->annonce($j['robeFleurie'], '22', EtatArticle::BON_ETAT, '-40 days', $noa, '-30 days', '-26 days');
        $this->annonce($n['horizons'], '15', EtatArticle::NEUF, '-35 days', $lea, '-25 days', '-23 days');
        $vendue = $this->annonce($a['pullVintage'], '28', EtatArticle::BON_ETAT, '-50 days', $julie, '-45 days', '-43 days');
        $venteBlazer = $this->annonce($a['blazer'], '45', EtatArticle::TRES_BON_ETAT, '-175 days', $camille, '-168 days', '-165 days');
        $venteJupe = $this->annonce($a['jupe'], '18', EtatArticle::BON_ETAT, '-110 days', $noa, '-100 days', '-97 days');
        $venteSac = $this->annonce($a['sac'], '40', EtatArticle::BON_ETAT, '-20 days', $marie, '-12 days', '-9 days');

        // Évaluations des vendeurs ; Léa n'a pas encore évalué Noa pour « Horizons »
        $this->evaluation($venteBlazer, $camille, 5, 'Blazer impeccable, remis en main propre.', '-164 days');
        $this->evaluation($venteJupe, $noa, 4, null, '-95 days');
        $this->evaluation($vendue, $julie, 5, 'Parfait, comme sur la photo.', '-42 days');
        $this->evaluation($venteSac, $marie, 4, 'Très beau sac, une petite trace non signalée.', '-8 days');

        // Favoris
        $this->favori($camille, $annonceRobe, '-10 days');
        $this->favori($julie, $annonceRobe, '-5 days');
        $this->favori($m['lea.m'], $annonceRobe, '-3 days');
        $this->favori($lea, $montreNoa, '-2 days');
        $this->favori($lea, $manteau, '-1 day');

        // Conversation entre Julie et Léa à propos de la robe portefeuille
        $conversation = (new Conversation())->setAnnonce($annonceRobe)->setAcheteur($julie);
        $conversation->addMessage((new Message())->setExpediteur($julie)->setContenu('Bonjour ! La robe taille-t-elle grand ?')->setLuAt(new \DateTimeImmutable('-2 days')));
        $conversation->addMessage((new Message())->setExpediteur($lea)->setContenu('Bonjour Julie, elle taille normalement. Je te la garde jusqu\'à samedi.'));
        $manager->persist($conversation);

        // ---------------------------------------------------------------- Abonnements (maquettes 27a, 27b)
        $this->abonnement($camille, $lea, true);
        $this->abonnement($julie, $lea);
        $this->abonnement($noa, $lea);
        $this->abonnement($leaM, $lea, true);
        $this->abonnement($marie, $lea);
        $this->abonnement($lea, $camille);
        $this->abonnement($julie, $camille, true);
        $this->abonnement($noa, $camille, true);
        $this->abonnement($leaM, $camille, true);
        $this->abonnement($lea, $julie);
        $this->abonnement($camille, $julie, true);
        $this->abonnement($lea, $noa);
        $this->abonnement($lea, $leaM);
        $this->abonnement($m['mathis.v'], $noa, false, false);
        $this->abonnement($m['sarah.k'], $noa, false, false);

        // ---------------------------------------------------------------- Looks (maquettes 14a, 24, 25)
        $lookDimanche = $this->look($camille, 'Look du dimanche', [$c['pullNoir'], $c['pantalon'], $c['impermeable'], $c['montre']], '-3 days', '-2 hours');
        $this->look($julie, 'Bureau sobre', [$j['chemise'], $j['pantalon'], $j['mocassins']], '-2 days', '-1 day');
        $this->look($noa, 'Week-end en ville', [$n['sweat'], $n['jogging']], '-16 days', '-15 days');
        $lookWeekend = $this->look($lea, 'Week-end en ville', [$a['pullCol'], $a['pantalon'], $a['baskets'], $a['echarpe']], '-17 days', '-16 days');
        $lookPrintemps = $this->look($lea, 'Printemps', [$a['tshirt'], $a['pantalonLin'], $a['baskets']], '-30 days', '-29 days');
        $this->look($lea, 'Bureau sobre', [$a['gilet'], $a['pantalon'], $a['baskets']], '-19 days');
        $this->look($lea, 'Soirée d\'hiver', [$a['top'], $a['pantalon'], $a['echarpe']], '-22 days');
        $repasse = $this->look($lea, 'Look du dimanche', [$a['pullCol'], $a['pantalonLin'], $a['trench']], '-18 days');
        $repasse->repasserEnBrouillon('« Robe portefeuille » est parti en vente et n\'est plus dans ta Collection.');

        foreach ([$lea, $julie, $leaM] as $fan) {
            $manager->persist(new LikeLook($fan, $lookDimanche));
        }
        foreach ([[$camille, $lookWeekend, '-15 days'], [$julie, $lookWeekend, '-12 days'], [$noa, $lookWeekend, '-6 days'], [$leaM, $lookWeekend, '-2 days'], [$camille, $lookPrintemps, '-28 days'], [$julie, $lookPrintemps, '-20 days']] as [$fan, $look, $quand]) {
            $manager->persist((new LikeLook($fan, $look))->setCreatedAt(new \DateTimeImmutable($quand)));
        }
        $this->commentaire($lookWeekend, $camille, 'Les baskets blanches vont avec tout !', '-14 days');
        $this->commentaire($lookWeekend, $leaM, 'Je veux la même écharpe.', '-2 days');
        $this->commentaire($lookDimanche, $julie, 'J\'adore ce combo avec le manteau !', '-2 hours');
        $this->commentaire($lookDimanche, $noa, 'Où as-tu trouvé le pull ?', '-1 hour');
        $this->commentaire($lookDimanche, $leaM, 'Très beau look.', '-30 minutes');
        $spam = $this->commentaire($lookDimanche, $leaM, 'Viens voir mes promos sur mon site, -80 % sur tout !!!', '-20 minutes');
        $this->commentaireArticle($a['pullCol'], $camille, 'Il te va trop bien, ce pull.', '-5 days');

        $manager->flush();

        // ---------------------------------------------------------------- Vues (une par membre, par contenu et par jour)
        $visiteurs = [$camille, $julie, $noa, $marie, $leaM, $m['mathis.v'], $m['sarah.k']];
        $this->vues($visiteurs, $lea, TypeVue::PROFIL, $lea->getId(), 75, 12);
        $this->vues($visiteurs, $lea, TypeVue::LOOK, $lookWeekend->getId(), 16, 20);
        $this->vues($visiteurs, $lea, TypeVue::LOOK, $lookPrintemps->getId(), 29, 8);
        $this->vues($visiteurs, $lea, TypeVue::ANNONCE, $annonceRobe->getId(), 14, 25);
        $this->vues([$lea, $julie, $noa, $leaM], $camille, TypeVue::LOOK, $lookDimanche->getId(), 2, 80);
        $this->vues([$lea, $julie, $leaM], $camille, TypeVue::ANNONCE, $manteau->getId(), 6, 30);
        $this->vues([$lea, $camille, $julie], $noa, TypeVue::ANNONCE, $montreNoa->getId(), 3, 50);

        // ---------------------------------------------------------------- Notifications de Léa (maquette 26)
        $this->notification($lea, TypeNotification::INVITATION_LOGEMENT, $marie, ['invitationId' => $invitation->getId(), 'logementId' => $mamie->getId(), 'logement' => $mamie->getNom()], '-3 hours');
        $this->notification($lea, TypeNotification::PRET_RECU, $julie, ['titre' => 'Pochette dorée'], '-1 day');
        $this->notification($lea, TypeNotification::RATTACHEMENT_DEMANDE, $m['tom.l'], ['rattachementId' => $m['tom.l']->getRattachement()->getId(), 'mineur' => 'tom.l'], '-5 hours');
        $this->notification($lea, TypeNotification::RESERVATION, $julie, ['annonceId' => $annonceRobe->getId(), 'titre' => 'Robe portefeuille'], '-2 days');
        $this->notification($lea, TypeNotification::LOOK_BROUILLON, null, ['lookId' => $repasse->getId(), 'titre' => 'Look du dimanche', 'article' => 'Robe portefeuille'], '-14 days', true);
        $this->notification($lea, TypeNotification::VENTE_CONCLUE, $noa, ['annonceId' => $vendue->getId(), 'titre' => 'Horizons'], '-23 days', true);
        $this->notification($noa, TypeNotification::DEMANDE_ABONNEMENT, $m['mathis.v'], [], '-20 minutes');
        $this->notification($noa, TypeNotification::DEMANDE_ABONNEMENT, $m['sarah.k'], [], '-2 hours');

        // ---------------------------------------------------------------- Signalements et journal de l'administrateur
        $this->signalement($camille, TypeCible::COMMENTAIRE, $spam->getId(), $leaM, (string) $spam->getContenu(), MotifSignalement::SPAM, null);
        $this->signalement($julie, TypeCible::COMMENTAIRE, $spam->getId(), $leaM, (string) $spam->getContenu(), MotifSignalement::SPAM, 'Elle en poste partout.');
        $this->signalement($m['lea.m'], TypeCible::ANNONCE, $montreNoa->getId(), $noa, 'Montre acier · 75.00 €', MotifSignalement::ARNAQUE, 'La photo semble venir d\'un site de vente.');
        $this->signalement($camille, TypeCible::PROFIL, $m['user4821']->getId(), $m['user4821'], '@user4821', MotifSignalement::HARCELEMENT, 'Messages insistants après une vente.');
        $admin = $this->getReference('compte-admin', Utilisateur::class);
        $classe = (new Signalement($noa, TypeCible::PROFIL, $julie->getId(), $julie, '@julie.b'))->setMotif(MotifSignalement::AUTRE)->setCreatedAt(new \DateTimeImmutable('-30 hours'));
        $classe->traiter(DecisionSignalement::CLASSE_SANS_SUITE, $admin);
        $manager->persist($classe);

        foreach ([
            [DomaineJournal::LISTES, ActionJournal::AJOUTE, 'Type de pièce « Dressing »', '-19 days'],
            [DomaineJournal::LISTES, ActionJournal::MODIFIE, 'Type de stockage « Tiroir »', '-15 days'],
            [DomaineJournal::LISTES, ActionJournal::REFUSE, 'Suppression de catégorie « Robe » (encore utilisée)', '-15 days'],
            [DomaineJournal::LISTES, ActionJournal::AJOUTE, 'Catégorie « Veste »', '-14 days'],
            [DomaineJournal::COMPTES, ActionJournal::BLOQUE, 'Compte @user4821', '-8 days'],
        ] as [$domaine, $action, $cible, $quand]) {
            $manager->persist((new JournalAdmin($admin, $domaine, $action, $cible))->setCreatedAt(new \DateTimeImmutable($quand)));
        }

        $manager->flush();
    }

    // ---------------------------------------------------------------- Outils

    private function membre(string $pseudo, string $prenom, string $naissance, bool $prive, int $joursAnciennete): Utilisateur
    {
        $membre = (new Utilisateur())
            ->setPseudo($pseudo)
            ->setPrenom($prenom)
            ->setEmail($pseudo.'@exemple.fr')
            ->setDateNaissance(new \DateTimeImmutable($naissance))
            ->setEstPrive($prive)
            ->setCreatedAt(new \DateTimeImmutable('-'.$joursAnciennete.' days'))
            // Dernière connexion dans les 40 derniers jours, stable d'un chargement à l'autre
            ->setDerniereConnexionAt(new \DateTimeImmutable('-'.min($joursAnciennete, crc32($pseudo) % 40).' days'))
            ->setMotDePasse('');
        $membre->setMotDePasse($this->hacheur->hashPassword($membre, ComptesFixtures::MOT_DE_PASSE));
        $this->manager->persist($membre);

        return $membre;
    }

    /**
     * @param list<Utilisateur> $membres
     */
    private function logement(string $nom, array $membres): Logement
    {
        $logement = (new Logement())->setNom($nom);
        foreach ($membres as $membre) {
            $logement->ajouterMembre($membre);
        }
        $this->manager->persist($logement);

        return $logement;
    }

    private function piece(Logement $logement, string $type, ?string $nom = null): Piece
    {
        $piece = (new Piece())->setType($this->getReference('type-piece-'.$type, TypePiece::class))->setNom($nom);
        $logement->addPiece($piece);

        return $piece;
    }

    private function stockage(Piece $piece, string $type, ?string $nom = null): Stockage
    {
        $stockage = (new Stockage())->setType($this->getReference('type-stockage-'.$type, TypeStockage::class))->setNom($nom);
        $piece->addStockage($stockage);

        return $stockage;
    }

    /**
     * @param array<string, string> $details
     */
    private function article(Utilisateur $proprietaire, Stockage $stockage, string $categorie, string $titre, array $details, int $joursAvant, bool $prive = false, ?string $note = null, ModeAjout $mode = ModeAjout::SCAN_IMAGE): Article
    {
        $article = (new Article())
            ->setProprietaire($proprietaire)
            ->setCategorie($this->getReference('categorie-'.$categorie, Categorie::class))
            ->setTitre($titre)
            ->setNote($note)
            ->setEstPrive($prive)
            ->setModeAjout($mode)
            ->setCreatedAt(new \DateTimeImmutable('-'.$joursAvant.' days'))
            ->ranger($stockage->getPiece(), $stockage);
        $this->manager->persist($article);
        $this->details[] = [$article, $details];

        return $article;
    }

    private function creerDetails(): void
    {
        foreach ($this->details as [$article, $valeurs]) {
            $famille = $article->getCategorie()->getFamille();
            $detail = match ($famille) {
                FamilleCategorie::VETEMENT, FamilleCategorie::ACCESSOIRE => (new DetailVetement($article))
                    ->setMarque($valeurs['marque'] ?? null)->setCouleur($valeurs['couleur'] ?? null)->setMatiere($valeurs['matiere'] ?? null)
                    ->setTaille($valeurs['taille'] ?? null)->setModele($valeurs['modele'] ?? null),
                FamilleCategorie::LIVRE => (new DetailLivre($article))->setAuteur($valeurs['auteur'] ?? null),
                FamilleCategorie::VINYLE => (new DetailVinyle($article))->setArtiste($valeurs['artiste'] ?? null)->setEan($valeurs['ean'] ?? null),
                default => null,
            };
            if (null !== $detail) {
                $this->manager->persist($detail);
            }
        }
        $this->manager->flush();
    }

    private function pret(Article $article, Utilisateur $preteur, ?Utilisateur $emprunteur, ?string $nom, string $depuis, ?string $note = null, ?string $retourPrevu = null, ?string $rendu = null): void
    {
        $pret = (new Pret())->setArticle($article)->setPreteur($preteur)->setNote($note)->setDatePret(new \DateTimeImmutable($depuis.' midnight'));
        null !== $emprunteur ? $pret->setEmprunteur($emprunteur) : $pret->setEmprunteurNom((string) $nom);
        if (null !== $retourPrevu) {
            $pret->setDateRetourPrevue(new \DateTimeImmutable($retourPrevu.' midnight'));
        }
        if (null !== $rendu) {
            $pret->setDateRetourReelle(new \DateTimeImmutable($rendu.' midnight'));
        } else {
            $article->setStatut(StatutArticle::PRETE);
        }
        $this->manager->persist($pret);
    }

    private function annonce(Article $article, string $prix, EtatArticle $etat, string $depuis, ?Utilisateur $acheteur = null, ?string $reservee = null, ?string $vendue = null): Annonce
    {
        $annonce = (new Annonce())->setArticle($article)->setPrix($prix)->setEtat($etat)->setCreatedAt(new \DateTimeImmutable($depuis));
        $article->setStatut(StatutArticle::EN_VENTE);
        if (null !== $acheteur) {
            $annonce->reserver($acheteur);
        }
        if (null !== $vendue) {
            $annonce->marquerVendue();
            $annonce->setVendueAt(new \DateTimeImmutable($vendue));
            $article->setStatut(StatutArticle::VENDU);
        }
        $this->manager->persist($annonce);

        return $annonce;
    }

    private function evaluation(Annonce $annonce, Utilisateur $auteur, int $note, ?string $commentaire, string $quand): void
    {
        $this->manager->persist((new Evaluation($annonce, $auteur, $note, $commentaire))->setCreatedAt(new \DateTimeImmutable($quand)));
    }

    private function favori(Utilisateur $membre, Annonce $annonce, string $quand): void
    {
        $this->manager->persist((new FavoriAnnonce($membre, $annonce))->setCreatedAt(new \DateTimeImmutable($quand)));
    }

    /**
     * Répartit des vues sur les derniers jours ; chaque visiteur passe $chances jours sur 100, toujours les mêmes.
     *
     * @param list<Utilisateur> $visiteurs
     */
    private function vues(array $visiteurs, Utilisateur $proprietaire, TypeVue $type, int $cibleId, int $jours, int $chances): void
    {
        foreach ($visiteurs as $visiteur) {
            for ($jour = 0; $jour < $jours; ++$jour) {
                if (crc32($type->value.$proprietaire->getPseudo().$jours.$visiteur->getPseudo().$jour) % 100 < $chances) {
                    $this->manager->persist(new Vue($visiteur, $proprietaire, $type, $cibleId, new \DateTimeImmutable('-'.$jour.' days midnight')));
                }
            }
        }
    }

    private function abonnement(Utilisateur $abonne, Utilisateur $suivi, bool $ami = false, bool $accepte = true): void
    {
        $abonnement = (new Abonnement())->setAbonne($abonne)->setSuivi($suivi);
        if ($accepte) {
            $abonnement->accepter()->setAccepteAt(new \DateTimeImmutable('-'.(1 + crc32($abonne->getPseudo().$suivi->getPseudo()) % 80).' days'));
        }
        $abonnement->setEstAmi($ami);
        $this->manager->persist($abonnement);
    }

    /**
     * @param list<Article> $articles
     */
    private function look(Utilisateur $createur, string $titre, array $articles, string $creeIl, ?string $publieIl = null): Look
    {
        $look = (new Look())->setCreateur($createur)->setTitre($titre)->setCreatedAt(new \DateTimeImmutable($creeIl));
        foreach (array_unique($articles, \SORT_REGULAR) as $article) {
            $look->addArticle($article);
        }
        if (null !== $publieIl) {
            $look->publier();
            $look->setPublieAt(new \DateTimeImmutable($publieIl));
        }
        $this->manager->persist($look);

        return $look;
    }

    private function commentaire(Look $look, Utilisateur $auteur, string $texte, string $quand): Commentaire
    {
        $commentaire = (new Commentaire())->setLook($look)->setAuteur($auteur)->setContenu($texte)->setCreatedAt(new \DateTimeImmutable($quand));
        $this->manager->persist($commentaire);

        return $commentaire;
    }

    private function commentaireArticle(Article $article, Utilisateur $auteur, string $texte, string $quand): void
    {
        $this->manager->persist((new Commentaire())->setArticle($article)->setAuteur($auteur)->setContenu($texte)->setCreatedAt(new \DateTimeImmutable($quand)));
    }

    /**
     * @param array<string, mixed> $donnees
     */
    private function notification(Utilisateur $destinataire, TypeNotification $type, ?Utilisateur $acteur, array $donnees, string $quand, bool $lue = false): void
    {
        $notification = (new Notification($destinataire, $type, $acteur, $donnees))->setCreatedAt(new \DateTimeImmutable($quand));
        if ($lue) {
            $notification->setLueAt(new \DateTimeImmutable($quand));
        }
        $this->manager->persist($notification);
    }

    private function signalement(Utilisateur $signaleur, TypeCible $type, int $cibleId, Utilisateur $membre, string $extrait, MotifSignalement $motif, ?string $precision): void
    {
        $this->manager->persist((new Signalement($signaleur, $type, $cibleId, $membre, $extrait))->setMotif($motif)->setPrecision($precision));
    }
}
