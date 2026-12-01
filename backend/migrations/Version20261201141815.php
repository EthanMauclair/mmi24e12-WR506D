<?php

declare(strict_types=1);

namespace DoctrineMigrations;

use Doctrine\DBAL\Schema\Schema;
use Doctrine\Migrations\AbstractMigration;

/**
 * Migration unique du modèle de données v2 (docs/modele-donnees.md).
 */
final class Version20261201141815 extends AbstractMigration
{
    public function getDescription(): string
    {
        return 'Modèle de données v2 : contrat d\'API et nouvelles maquettes (base repartie de zéro)';
    }

    public function up(Schema $schema): void
    {
        $this->addSql('CREATE TABLE abonnement (id INT AUTO_INCREMENT NOT NULL, statut VARCHAR(255) NOT NULL, est_ami TINYINT DEFAULT 0 NOT NULL, created_at DATETIME NOT NULL, accepte_at DATETIME DEFAULT NULL, abonne_id INT NOT NULL, suivi_id INT NOT NULL, UNIQUE INDEX uniq_abonnement (abonne_id, suivi_id), INDEX IDX_351268BBC325A696 (abonne_id), INDEX IDX_351268BB7FEA59C0 (suivi_id), PRIMARY KEY (id)) DEFAULT CHARACTER SET utf8mb4');
        $this->addSql('CREATE TABLE annonce (id INT AUTO_INCREMENT NOT NULL, prix NUMERIC(8, 2) NOT NULL, etat VARCHAR(255) NOT NULL, statut VARCHAR(255) DEFAULT \'EN_VENTE\' NOT NULL, created_at DATETIME NOT NULL, reservee_at DATETIME DEFAULT NULL, vendue_at DATETIME DEFAULT NULL, retiree_at DATETIME DEFAULT NULL, article_id INT NOT NULL, acheteur_id INT DEFAULT NULL, INDEX idx_annonce_statut (statut), INDEX IDX_F65593E57294869C (article_id), INDEX IDX_F65593E596A7BB5F (acheteur_id), PRIMARY KEY (id)) DEFAULT CHARACTER SET utf8mb4');
        $this->addSql('CREATE TABLE article (id INT AUTO_INCREMENT NOT NULL, titre VARCHAR(150) NOT NULL, note VARCHAR(1000) DEFAULT NULL, est_prive TINYINT DEFAULT 0 NOT NULL, statut VARCHAR(255) DEFAULT \'RANGE\' NOT NULL, mode_ajout VARCHAR(255) NOT NULL, created_at DATETIME NOT NULL, updated_at DATETIME NOT NULL, logement_id INT NOT NULL, proprietaire_id INT NOT NULL, piece_id INT NOT NULL, stockage_id INT DEFAULT NULL, categorie_id INT NOT NULL, INDEX idx_article_statut (statut), INDEX IDX_23A0E6658ABF955 (logement_id), INDEX IDX_23A0E6676C50E4A (proprietaire_id), INDEX IDX_23A0E66C40FCFA8 (piece_id), INDEX IDX_23A0E66DAA83D7F (stockage_id), INDEX IDX_23A0E66BCF5E72D (categorie_id), PRIMARY KEY (id)) DEFAULT CHARACTER SET utf8mb4');
        $this->addSql('CREATE TABLE categorie (id INT AUTO_INCREMENT NOT NULL, nom VARCHAR(80) NOT NULL, famille VARCHAR(255) NOT NULL, zone_tenue VARCHAR(255) DEFAULT NULL, climat VARCHAR(255) DEFAULT \'TOUS\' NOT NULL, UNIQUE INDEX uniq_categorie_nom (nom), PRIMARY KEY (id)) DEFAULT CHARACTER SET utf8mb4');
        $this->addSql('CREATE TABLE commentaire (id INT AUTO_INCREMENT NOT NULL, contenu VARCHAR(1000) NOT NULL, created_at DATETIME NOT NULL, auteur_id INT NOT NULL, article_id INT DEFAULT NULL, look_id INT DEFAULT NULL, INDEX IDX_67F068BC60BB6FE6 (auteur_id), INDEX IDX_67F068BC7294869C (article_id), INDEX IDX_67F068BC469DC8DC (look_id), PRIMARY KEY (id)) DEFAULT CHARACTER SET utf8mb4');
        $this->addSql('CREATE TABLE conversation (id INT AUTO_INCREMENT NOT NULL, created_at DATETIME NOT NULL, annonce_id INT NOT NULL, acheteur_id INT NOT NULL, UNIQUE INDEX uniq_conversation (annonce_id, acheteur_id), INDEX IDX_8A8E26E98805AB2F (annonce_id), INDEX IDX_8A8E26E996A7BB5F (acheteur_id), PRIMARY KEY (id)) DEFAULT CHARACTER SET utf8mb4');
        $this->addSql('CREATE TABLE detail_livre (auteur VARCHAR(150) DEFAULT NULL, isbn VARCHAR(13) DEFAULT NULL, article_id INT NOT NULL, PRIMARY KEY (article_id)) DEFAULT CHARACTER SET utf8mb4');
        $this->addSql('CREATE TABLE detail_vetement (marque VARCHAR(80) DEFAULT NULL, couleur VARCHAR(50) DEFAULT NULL, matiere VARCHAR(50) DEFAULT NULL, taille VARCHAR(20) DEFAULT NULL, modele VARCHAR(80) DEFAULT NULL, article_id INT NOT NULL, PRIMARY KEY (article_id)) DEFAULT CHARACTER SET utf8mb4');
        $this->addSql('CREATE TABLE detail_vinyle (artiste VARCHAR(150) DEFAULT NULL, ean VARCHAR(13) DEFAULT NULL, article_id INT NOT NULL, PRIMARY KEY (article_id)) DEFAULT CHARACTER SET utf8mb4');
        $this->addSql('CREATE TABLE invitation_logement (id INT AUTO_INCREMENT NOT NULL, type VARCHAR(255) NOT NULL, created_at DATETIME NOT NULL, logement_id INT NOT NULL, utilisateur_id INT NOT NULL, auteur_id INT DEFAULT NULL, UNIQUE INDEX uniq_invitation_logement (logement_id, utilisateur_id), INDEX IDX_D0E93CCA58ABF955 (logement_id), INDEX IDX_D0E93CCAFB88E14F (utilisateur_id), INDEX IDX_D0E93CCA60BB6FE6 (auteur_id), PRIMARY KEY (id)) DEFAULT CHARACTER SET utf8mb4');
        $this->addSql('CREATE TABLE journal_admin (id INT AUTO_INCREMENT NOT NULL, administrateur_pseudo VARCHAR(30) NOT NULL, domaine VARCHAR(255) NOT NULL, action VARCHAR(255) NOT NULL, cible VARCHAR(255) NOT NULL, created_at DATETIME NOT NULL, administrateur_id INT DEFAULT NULL, INDEX idx_journal_date (created_at), INDEX IDX_6BD53E5C7EE5403C (administrateur_id), PRIMARY KEY (id)) DEFAULT CHARACTER SET utf8mb4');
        $this->addSql('CREATE TABLE like_look (id INT AUTO_INCREMENT NOT NULL, created_at DATETIME NOT NULL, utilisateur_id INT NOT NULL, look_id INT NOT NULL, UNIQUE INDEX uniq_like_look (utilisateur_id, look_id), INDEX IDX_F24F087CFB88E14F (utilisateur_id), INDEX IDX_F24F087C469DC8DC (look_id), PRIMARY KEY (id)) DEFAULT CHARACTER SET utf8mb4');
        $this->addSql('CREATE TABLE logement (id INT AUTO_INCREMENT NOT NULL, nom VARCHAR(100) NOT NULL, code_invitation VARCHAR(32) NOT NULL, created_at DATETIME NOT NULL, UNIQUE INDEX uniq_logement_code_invitation (code_invitation), PRIMARY KEY (id)) DEFAULT CHARACTER SET utf8mb4');
        $this->addSql('CREATE TABLE look (id INT AUTO_INCREMENT NOT NULL, titre VARCHAR(100) NOT NULL, statut VARCHAR(255) DEFAULT \'BROUILLON\' NOT NULL, motif_brouillon VARCHAR(255) DEFAULT NULL, created_at DATETIME NOT NULL, publie_at DATETIME DEFAULT NULL, createur_id INT NOT NULL, INDEX IDX_2B3AD40273A201E5 (createur_id), PRIMARY KEY (id)) DEFAULT CHARACTER SET utf8mb4');
        $this->addSql('CREATE TABLE look_article (look_id INT NOT NULL, article_id INT NOT NULL, INDEX IDX_782BF5EE469DC8DC (look_id), INDEX IDX_782BF5EE7294869C (article_id), PRIMARY KEY (look_id, article_id)) DEFAULT CHARACTER SET utf8mb4');
        $this->addSql('CREATE TABLE membre_logement (id INT AUTO_INCREMENT NOT NULL, role VARCHAR(255) NOT NULL, created_at DATETIME NOT NULL, logement_id INT NOT NULL, utilisateur_id INT NOT NULL, UNIQUE INDEX uniq_membre_logement (logement_id, utilisateur_id), INDEX IDX_459FAC6458ABF955 (logement_id), INDEX IDX_459FAC64FB88E14F (utilisateur_id), PRIMARY KEY (id)) DEFAULT CHARACTER SET utf8mb4');
        $this->addSql('CREATE TABLE message (id INT AUTO_INCREMENT NOT NULL, contenu LONGTEXT NOT NULL, envoye_at DATETIME NOT NULL, lu_at DATETIME DEFAULT NULL, conversation_id INT NOT NULL, expediteur_id INT NOT NULL, INDEX IDX_B6BD307F9AC0396 (conversation_id), INDEX IDX_B6BD307F10335F61 (expediteur_id), PRIMARY KEY (id)) DEFAULT CHARACTER SET utf8mb4');
        $this->addSql('CREATE TABLE notification (id INT AUTO_INCREMENT NOT NULL, type VARCHAR(255) NOT NULL, donnees JSON NOT NULL, created_at DATETIME NOT NULL, lue_at DATETIME DEFAULT NULL, destinataire_id INT NOT NULL, acteur_id INT DEFAULT NULL, INDEX idx_notification_destinataire (destinataire_id, created_at), INDEX IDX_BF5476CAA4F84F6E (destinataire_id), INDEX IDX_BF5476CADA6F574A (acteur_id), PRIMARY KEY (id)) DEFAULT CHARACTER SET utf8mb4');
        $this->addSql('CREATE TABLE photo_article (id INT AUTO_INCREMENT NOT NULL, chemin VARCHAR(255) NOT NULL, est_image_scan TINYINT DEFAULT 0 NOT NULL, position SMALLINT DEFAULT 0 NOT NULL, created_at DATETIME NOT NULL, article_id INT NOT NULL, INDEX IDX_37DA19EB7294869C (article_id), PRIMARY KEY (id)) DEFAULT CHARACTER SET utf8mb4');
        $this->addSql('CREATE TABLE piece (id INT AUTO_INCREMENT NOT NULL, nom VARCHAR(50) DEFAULT NULL, created_at DATETIME NOT NULL, logement_id INT NOT NULL, type_id INT NOT NULL, INDEX IDX_44CA0B2358ABF955 (logement_id), INDEX IDX_44CA0B23C54C8C93 (type_id), PRIMARY KEY (id)) DEFAULT CHARACTER SET utf8mb4');
        $this->addSql('CREATE TABLE pret (id INT AUTO_INCREMENT NOT NULL, emprunteur_nom VARCHAR(100) NOT NULL, note VARCHAR(500) DEFAULT NULL, date_pret DATE NOT NULL, date_retour_prevue DATE DEFAULT NULL, date_retour_reelle DATE DEFAULT NULL, article_id INT NOT NULL, preteur_id INT NOT NULL, emprunteur_id INT DEFAULT NULL, INDEX IDX_52ECE9797294869C (article_id), INDEX IDX_52ECE9797A87D939 (preteur_id), INDEX IDX_52ECE979F0840037 (emprunteur_id), PRIMARY KEY (id)) DEFAULT CHARACTER SET utf8mb4');
        $this->addSql('CREATE TABLE rattachement (id INT AUTO_INCREMENT NOT NULL, statut VARCHAR(255) NOT NULL, created_at DATETIME NOT NULL, acceptee_at DATETIME DEFAULT NULL, mineur_id INT NOT NULL, adulte_id INT NOT NULL, UNIQUE INDEX UNIQ_483F71896E357B16 (mineur_id), INDEX IDX_483F7189A17C42B9 (adulte_id), PRIMARY KEY (id)) DEFAULT CHARACTER SET utf8mb4');
        $this->addSql('CREATE TABLE reinitialisation_mot_de_passe (id INT AUTO_INCREMENT NOT NULL, jeton_hache VARCHAR(64) NOT NULL, expire_at DATETIME NOT NULL, utilise_at DATETIME DEFAULT NULL, created_at DATETIME NOT NULL, utilisateur_id INT NOT NULL, UNIQUE INDEX uniq_reinitialisation_jeton (jeton_hache), INDEX IDX_3F694751FB88E14F (utilisateur_id), PRIMARY KEY (id)) DEFAULT CHARACTER SET utf8mb4');
        $this->addSql('CREATE TABLE signalement (id INT AUTO_INCREMENT NOT NULL, cible_type VARCHAR(255) NOT NULL, cible_id INT NOT NULL, extrait VARCHAR(255) NOT NULL, motif VARCHAR(255) NOT NULL, precision_motif VARCHAR(500) DEFAULT NULL, statut VARCHAR(255) DEFAULT \'OUVERT\' NOT NULL, decision VARCHAR(255) DEFAULT NULL, created_at DATETIME NOT NULL, traite_at DATETIME DEFAULT NULL, signaleur_id INT DEFAULT NULL, membre_signale_id INT DEFAULT NULL, traite_par_id INT DEFAULT NULL, INDEX idx_signalement_cible (cible_type, cible_id), INDEX IDX_F4B55114C5687B3E (signaleur_id), INDEX IDX_F4B551145FBB18B0 (membre_signale_id), INDEX IDX_F4B55114167FABE8 (traite_par_id), PRIMARY KEY (id)) DEFAULT CHARACTER SET utf8mb4');
        $this->addSql('CREATE TABLE stockage (id INT AUTO_INCREMENT NOT NULL, nom VARCHAR(50) DEFAULT NULL, created_at DATETIME NOT NULL, piece_id INT NOT NULL, type_id INT NOT NULL, INDEX IDX_CABCB492C40FCFA8 (piece_id), INDEX IDX_CABCB492C54C8C93 (type_id), PRIMARY KEY (id)) DEFAULT CHARACTER SET utf8mb4');
        $this->addSql('CREATE TABLE tache_scan (id VARCHAR(36) NOT NULL, chemin_image VARCHAR(255) NOT NULL, statut VARCHAR(255) NOT NULL, resultat JSON DEFAULT NULL, created_at DATETIME NOT NULL, terminee_at DATETIME DEFAULT NULL, utilisateur_id INT NOT NULL, INDEX IDX_B680D7E8FB88E14F (utilisateur_id), PRIMARY KEY (id)) DEFAULT CHARACTER SET utf8mb4');
        $this->addSql('CREATE TABLE type_piece (id INT AUTO_INCREMENT NOT NULL, nom VARCHAR(50) NOT NULL, position SMALLINT DEFAULT 0 NOT NULL, UNIQUE INDEX uniq_type_piece_nom (nom), PRIMARY KEY (id)) DEFAULT CHARACTER SET utf8mb4');
        $this->addSql('CREATE TABLE type_stockage (id INT AUTO_INCREMENT NOT NULL, nom VARCHAR(50) NOT NULL, position SMALLINT DEFAULT 0 NOT NULL, UNIQUE INDEX uniq_type_stockage_nom (nom), PRIMARY KEY (id)) DEFAULT CHARACTER SET utf8mb4');
        $this->addSql('CREATE TABLE utilisateur (id INT AUTO_INCREMENT NOT NULL, email VARCHAR(180) NOT NULL, roles JSON NOT NULL, mot_de_passe VARCHAR(255) NOT NULL, prenom VARCHAR(50) NOT NULL, pseudo VARCHAR(30) NOT NULL, date_naissance DATE NOT NULL, avatar VARCHAR(255) DEFAULT NULL, bio VARCHAR(500) DEFAULT NULL, est_prive TINYINT DEFAULT 0 NOT NULL, langue VARCHAR(2) DEFAULT \'fr\' NOT NULL, ville VARCHAR(100) DEFAULT NULL, latitude NUMERIC(8, 5) DEFAULT NULL, longitude NUMERIC(8, 5) DEFAULT NULL, statut VARCHAR(255) DEFAULT \'ACTIF\' NOT NULL, conditions_acceptees_at DATETIME NOT NULL, created_at DATETIME NOT NULL, derniere_connexion_at DATETIME DEFAULT NULL, UNIQUE INDEX uniq_utilisateur_email (email), UNIQUE INDEX uniq_utilisateur_pseudo (pseudo), PRIMARY KEY (id)) DEFAULT CHARACTER SET utf8mb4');
        $this->addSql('CREATE TABLE messenger_messages (id BIGINT AUTO_INCREMENT NOT NULL, body LONGTEXT NOT NULL, headers LONGTEXT NOT NULL, queue_name VARCHAR(190) NOT NULL, created_at DATETIME NOT NULL, available_at DATETIME NOT NULL, delivered_at DATETIME DEFAULT NULL, INDEX IDX_75EA56E0FB7336F0E3BD61CE16BA31DBBF396750 (queue_name, available_at, delivered_at, id), PRIMARY KEY (id))');
        $this->addSql('ALTER TABLE abonnement ADD CONSTRAINT FK_351268BBC325A696 FOREIGN KEY (abonne_id) REFERENCES utilisateur (id) ON DELETE CASCADE');
        $this->addSql('ALTER TABLE abonnement ADD CONSTRAINT FK_351268BB7FEA59C0 FOREIGN KEY (suivi_id) REFERENCES utilisateur (id) ON DELETE CASCADE');
        $this->addSql('ALTER TABLE annonce ADD CONSTRAINT FK_F65593E57294869C FOREIGN KEY (article_id) REFERENCES article (id) ON DELETE CASCADE');
        $this->addSql('ALTER TABLE annonce ADD CONSTRAINT FK_F65593E596A7BB5F FOREIGN KEY (acheteur_id) REFERENCES utilisateur (id) ON DELETE SET NULL');
        $this->addSql('ALTER TABLE article ADD CONSTRAINT FK_23A0E6658ABF955 FOREIGN KEY (logement_id) REFERENCES logement (id) ON DELETE CASCADE');
        $this->addSql('ALTER TABLE article ADD CONSTRAINT FK_23A0E6676C50E4A FOREIGN KEY (proprietaire_id) REFERENCES utilisateur (id) ON DELETE CASCADE');
        $this->addSql('ALTER TABLE article ADD CONSTRAINT FK_23A0E66C40FCFA8 FOREIGN KEY (piece_id) REFERENCES piece (id) ON DELETE CASCADE');
        $this->addSql('ALTER TABLE article ADD CONSTRAINT FK_23A0E66DAA83D7F FOREIGN KEY (stockage_id) REFERENCES stockage (id) ON DELETE SET NULL');
        $this->addSql('ALTER TABLE article ADD CONSTRAINT FK_23A0E66BCF5E72D FOREIGN KEY (categorie_id) REFERENCES categorie (id) ON DELETE RESTRICT');
        $this->addSql('ALTER TABLE commentaire ADD CONSTRAINT FK_67F068BC60BB6FE6 FOREIGN KEY (auteur_id) REFERENCES utilisateur (id) ON DELETE CASCADE');
        $this->addSql('ALTER TABLE commentaire ADD CONSTRAINT FK_67F068BC7294869C FOREIGN KEY (article_id) REFERENCES article (id) ON DELETE CASCADE');
        $this->addSql('ALTER TABLE commentaire ADD CONSTRAINT FK_67F068BC469DC8DC FOREIGN KEY (look_id) REFERENCES look (id) ON DELETE CASCADE');
        $this->addSql('ALTER TABLE conversation ADD CONSTRAINT FK_8A8E26E98805AB2F FOREIGN KEY (annonce_id) REFERENCES annonce (id) ON DELETE CASCADE');
        $this->addSql('ALTER TABLE conversation ADD CONSTRAINT FK_8A8E26E996A7BB5F FOREIGN KEY (acheteur_id) REFERENCES utilisateur (id) ON DELETE CASCADE');
        $this->addSql('ALTER TABLE detail_livre ADD CONSTRAINT FK_D19384C07294869C FOREIGN KEY (article_id) REFERENCES article (id) ON DELETE CASCADE');
        $this->addSql('ALTER TABLE detail_vetement ADD CONSTRAINT FK_CA6AAF147294869C FOREIGN KEY (article_id) REFERENCES article (id) ON DELETE CASCADE');
        $this->addSql('ALTER TABLE detail_vinyle ADD CONSTRAINT FK_9E18214B7294869C FOREIGN KEY (article_id) REFERENCES article (id) ON DELETE CASCADE');
        $this->addSql('ALTER TABLE invitation_logement ADD CONSTRAINT FK_D0E93CCA58ABF955 FOREIGN KEY (logement_id) REFERENCES logement (id) ON DELETE CASCADE');
        $this->addSql('ALTER TABLE invitation_logement ADD CONSTRAINT FK_D0E93CCAFB88E14F FOREIGN KEY (utilisateur_id) REFERENCES utilisateur (id) ON DELETE CASCADE');
        $this->addSql('ALTER TABLE invitation_logement ADD CONSTRAINT FK_D0E93CCA60BB6FE6 FOREIGN KEY (auteur_id) REFERENCES utilisateur (id) ON DELETE SET NULL');
        $this->addSql('ALTER TABLE journal_admin ADD CONSTRAINT FK_6BD53E5C7EE5403C FOREIGN KEY (administrateur_id) REFERENCES utilisateur (id) ON DELETE SET NULL');
        $this->addSql('ALTER TABLE like_look ADD CONSTRAINT FK_F24F087CFB88E14F FOREIGN KEY (utilisateur_id) REFERENCES utilisateur (id) ON DELETE CASCADE');
        $this->addSql('ALTER TABLE like_look ADD CONSTRAINT FK_F24F087C469DC8DC FOREIGN KEY (look_id) REFERENCES look (id) ON DELETE CASCADE');
        $this->addSql('ALTER TABLE look ADD CONSTRAINT FK_2B3AD40273A201E5 FOREIGN KEY (createur_id) REFERENCES utilisateur (id) ON DELETE CASCADE');
        $this->addSql('ALTER TABLE look_article ADD CONSTRAINT FK_782BF5EE469DC8DC FOREIGN KEY (look_id) REFERENCES look (id) ON DELETE CASCADE');
        $this->addSql('ALTER TABLE look_article ADD CONSTRAINT FK_782BF5EE7294869C FOREIGN KEY (article_id) REFERENCES article (id) ON DELETE CASCADE');
        $this->addSql('ALTER TABLE membre_logement ADD CONSTRAINT FK_459FAC6458ABF955 FOREIGN KEY (logement_id) REFERENCES logement (id) ON DELETE CASCADE');
        $this->addSql('ALTER TABLE membre_logement ADD CONSTRAINT FK_459FAC64FB88E14F FOREIGN KEY (utilisateur_id) REFERENCES utilisateur (id) ON DELETE CASCADE');
        $this->addSql('ALTER TABLE message ADD CONSTRAINT FK_B6BD307F9AC0396 FOREIGN KEY (conversation_id) REFERENCES conversation (id) ON DELETE CASCADE');
        $this->addSql('ALTER TABLE message ADD CONSTRAINT FK_B6BD307F10335F61 FOREIGN KEY (expediteur_id) REFERENCES utilisateur (id) ON DELETE CASCADE');
        $this->addSql('ALTER TABLE notification ADD CONSTRAINT FK_BF5476CAA4F84F6E FOREIGN KEY (destinataire_id) REFERENCES utilisateur (id) ON DELETE CASCADE');
        $this->addSql('ALTER TABLE notification ADD CONSTRAINT FK_BF5476CADA6F574A FOREIGN KEY (acteur_id) REFERENCES utilisateur (id) ON DELETE SET NULL');
        $this->addSql('ALTER TABLE photo_article ADD CONSTRAINT FK_37DA19EB7294869C FOREIGN KEY (article_id) REFERENCES article (id) ON DELETE CASCADE');
        $this->addSql('ALTER TABLE piece ADD CONSTRAINT FK_44CA0B2358ABF955 FOREIGN KEY (logement_id) REFERENCES logement (id) ON DELETE CASCADE');
        $this->addSql('ALTER TABLE piece ADD CONSTRAINT FK_44CA0B23C54C8C93 FOREIGN KEY (type_id) REFERENCES type_piece (id) ON DELETE RESTRICT');
        $this->addSql('ALTER TABLE pret ADD CONSTRAINT FK_52ECE9797294869C FOREIGN KEY (article_id) REFERENCES article (id) ON DELETE CASCADE');
        $this->addSql('ALTER TABLE pret ADD CONSTRAINT FK_52ECE9797A87D939 FOREIGN KEY (preteur_id) REFERENCES utilisateur (id) ON DELETE CASCADE');
        $this->addSql('ALTER TABLE pret ADD CONSTRAINT FK_52ECE979F0840037 FOREIGN KEY (emprunteur_id) REFERENCES utilisateur (id) ON DELETE SET NULL');
        $this->addSql('ALTER TABLE rattachement ADD CONSTRAINT FK_483F71896E357B16 FOREIGN KEY (mineur_id) REFERENCES utilisateur (id) ON DELETE CASCADE');
        $this->addSql('ALTER TABLE rattachement ADD CONSTRAINT FK_483F7189A17C42B9 FOREIGN KEY (adulte_id) REFERENCES utilisateur (id) ON DELETE CASCADE');
        $this->addSql('ALTER TABLE reinitialisation_mot_de_passe ADD CONSTRAINT FK_3F694751FB88E14F FOREIGN KEY (utilisateur_id) REFERENCES utilisateur (id) ON DELETE CASCADE');
        $this->addSql('ALTER TABLE signalement ADD CONSTRAINT FK_F4B55114C5687B3E FOREIGN KEY (signaleur_id) REFERENCES utilisateur (id) ON DELETE SET NULL');
        $this->addSql('ALTER TABLE signalement ADD CONSTRAINT FK_F4B551145FBB18B0 FOREIGN KEY (membre_signale_id) REFERENCES utilisateur (id) ON DELETE SET NULL');
        $this->addSql('ALTER TABLE signalement ADD CONSTRAINT FK_F4B55114167FABE8 FOREIGN KEY (traite_par_id) REFERENCES utilisateur (id) ON DELETE SET NULL');
        $this->addSql('ALTER TABLE stockage ADD CONSTRAINT FK_CABCB492C40FCFA8 FOREIGN KEY (piece_id) REFERENCES piece (id) ON DELETE CASCADE');
        $this->addSql('ALTER TABLE stockage ADD CONSTRAINT FK_CABCB492C54C8C93 FOREIGN KEY (type_id) REFERENCES type_stockage (id) ON DELETE RESTRICT');
        $this->addSql('ALTER TABLE tache_scan ADD CONSTRAINT FK_B680D7E8FB88E14F FOREIGN KEY (utilisateur_id) REFERENCES utilisateur (id) ON DELETE CASCADE');

        // Contraintes CHECK (modele-donnees.md, section 5) : une par colonne enum, puis les règles métier
        $this->addSql('ALTER TABLE abonnement ADD CONSTRAINT chk_abonnement_statut CHECK (statut IN (\'EN_ATTENTE\',\'ACCEPTE\'))');
        $this->addSql('ALTER TABLE annonce ADD CONSTRAINT chk_annonce_etat CHECK (etat IN (\'NEUF\',\'TRES_BON_ETAT\',\'BON_ETAT\',\'USE\'))');
        $this->addSql('ALTER TABLE annonce ADD CONSTRAINT chk_annonce_statut CHECK (statut IN (\'EN_VENTE\',\'RESERVEE\',\'VENDUE\',\'RETIREE\'))');
        $this->addSql('ALTER TABLE article ADD CONSTRAINT chk_article_statut CHECK (statut IN (\'RANGE\',\'PRETE\',\'EN_VENTE\',\'VENDU\'))');
        $this->addSql('ALTER TABLE article ADD CONSTRAINT chk_article_mode_ajout CHECK (mode_ajout IN (\'SCAN_IMAGE\',\'SCAN_CODE_BARRES\',\'MANUEL\'))');
        $this->addSql('ALTER TABLE categorie ADD CONSTRAINT chk_categorie_famille CHECK (famille IN (\'VETEMENT\',\'ACCESSOIRE\',\'LIVRE\',\'VINYLE\',\'AUTRE\'))');
        $this->addSql('ALTER TABLE categorie ADD CONSTRAINT chk_categorie_zone_tenue CHECK (zone_tenue IN (\'HAUT\',\'BAS\',\'UNE_PIECE\',\'COUCHE_EXTERIEURE\',\'CHAUSSURES\',\'ACCESSOIRE\'))');
        $this->addSql('ALTER TABLE categorie ADD CONSTRAINT chk_categorie_climat CHECK (climat IN (\'TOUS\',\'CHAUD\',\'FROID\',\'PLUIE\'))');
        $this->addSql('ALTER TABLE invitation_logement ADD CONSTRAINT chk_invitation_logement_type CHECK (type IN (\'INVITATION\',\'DEMANDE\'))');
        $this->addSql('ALTER TABLE journal_admin ADD CONSTRAINT chk_journal_admin_domaine CHECK (domaine IN (\'COMPTES\',\'LISTES\',\'SIGNALEMENTS\'))');
        $this->addSql('ALTER TABLE journal_admin ADD CONSTRAINT chk_journal_admin_action CHECK (action IN (\'AJOUTE\',\'MODIFIE\',\'SUPPRIME\',\'REFUSE\',\'BLOQUE\',\'DEBLOQUE\',\'BANNI\',\'CONSULTE\',\'CLASSE\'))');
        $this->addSql('ALTER TABLE look ADD CONSTRAINT chk_look_statut CHECK (statut IN (\'BROUILLON\',\'PUBLIE\'))');
        $this->addSql('ALTER TABLE membre_logement ADD CONSTRAINT chk_membre_logement_role CHECK (role IN (\'ADULTE\',\'MINEUR\'))');
        $this->addSql('ALTER TABLE notification ADD CONSTRAINT chk_notification_type CHECK (type IN (\'DEMANDE_ABONNEMENT\',\'ABONNEMENT_ACCEPTE\',\'INVITATION_LOGEMENT\',\'DEMANDE_LOGEMENT\',\'RATTACHEMENT_DEMANDE\',\'RATTACHEMENT_ACCEPTE\',\'RATTACHEMENT_REFUSE\',\'PRET_RECU\',\'RESERVATION\',\'RESERVATION_ANNULEE\',\'VENTE_CONCLUE\',\'NOUVEAU_MESSAGE\',\'LOOK_BROUILLON\',\'CONTENU_SUPPRIME\'))');
        $this->addSql('ALTER TABLE rattachement ADD CONSTRAINT chk_rattachement_statut CHECK (statut IN (\'EN_ATTENTE\',\'ACCEPTEE\'))');
        $this->addSql('ALTER TABLE signalement ADD CONSTRAINT chk_signalement_cible_type CHECK (cible_type IN (\'PROFIL\',\'LOOK\',\'ANNONCE\',\'COMMENTAIRE\'))');
        $this->addSql('ALTER TABLE signalement ADD CONSTRAINT chk_signalement_motif CHECK (motif IN (\'CONTENU_INAPPROPRIE\',\'HARCELEMENT\',\'ARNAQUE\',\'SPAM\',\'AUTRE\'))');
        $this->addSql('ALTER TABLE signalement ADD CONSTRAINT chk_signalement_statut CHECK (statut IN (\'OUVERT\',\'TRAITE\'))');
        $this->addSql('ALTER TABLE signalement ADD CONSTRAINT chk_signalement_decision CHECK (decision IN (\'CLASSE_SANS_SUITE\',\'CONTENU_SUPPRIME\',\'CONTENU_SUPPRIME_AUTEUR_BLOQUE\',\'CONTENU_SUPPRIME_AUTEUR_BANNI\',\'COMPTE_BLOQUE\',\'COMPTE_BANNI\',\'COMPTE_SUPPRIME\'))');
        $this->addSql('ALTER TABLE tache_scan ADD CONSTRAINT chk_tache_scan_statut CHECK (statut IN (\'EN_COURS\',\'TERMINE\',\'ECHEC\'))');
        $this->addSql('ALTER TABLE utilisateur ADD CONSTRAINT chk_utilisateur_statut CHECK (statut IN (\'ACTIF\',\'BLOQUE\',\'BANNI\'))');
        $this->addSql('ALTER TABLE utilisateur ADD CONSTRAINT chk_utilisateur_langue CHECK (langue IN (\'fr\',\'en\',\'pt\'))');
        $this->addSql('ALTER TABLE annonce ADD CONSTRAINT chk_annonce_prix CHECK (prix > 0)');
        $this->addSql('ALTER TABLE pret ADD CONSTRAINT chk_pret_retour_prevue CHECK (date_retour_prevue IS NULL OR date_retour_prevue >= date_pret)');
        $this->addSql('ALTER TABLE pret ADD CONSTRAINT chk_pret_retour_reelle CHECK (date_retour_reelle IS NULL OR date_retour_reelle >= date_pret)');
        $this->addSql('ALTER TABLE abonnement ADD CONSTRAINT chk_abonnement_ami CHECK (est_ami = 0 OR statut = \'ACCEPTE\')');
        $this->addSql('ALTER TABLE categorie ADD CONSTRAINT chk_categorie_zone CHECK (zone_tenue IS NOT NULL OR famille NOT IN (\'VETEMENT\',\'ACCESSOIRE\'))');
    }

    public function down(Schema $schema): void
    {
        $this->addSql('ALTER TABLE abonnement DROP FOREIGN KEY FK_351268BBC325A696');
        $this->addSql('ALTER TABLE abonnement DROP FOREIGN KEY FK_351268BB7FEA59C0');
        $this->addSql('ALTER TABLE annonce DROP FOREIGN KEY FK_F65593E57294869C');
        $this->addSql('ALTER TABLE annonce DROP FOREIGN KEY FK_F65593E596A7BB5F');
        $this->addSql('ALTER TABLE article DROP FOREIGN KEY FK_23A0E6658ABF955');
        $this->addSql('ALTER TABLE article DROP FOREIGN KEY FK_23A0E6676C50E4A');
        $this->addSql('ALTER TABLE article DROP FOREIGN KEY FK_23A0E66C40FCFA8');
        $this->addSql('ALTER TABLE article DROP FOREIGN KEY FK_23A0E66DAA83D7F');
        $this->addSql('ALTER TABLE article DROP FOREIGN KEY FK_23A0E66BCF5E72D');
        $this->addSql('ALTER TABLE commentaire DROP FOREIGN KEY FK_67F068BC60BB6FE6');
        $this->addSql('ALTER TABLE commentaire DROP FOREIGN KEY FK_67F068BC7294869C');
        $this->addSql('ALTER TABLE commentaire DROP FOREIGN KEY FK_67F068BC469DC8DC');
        $this->addSql('ALTER TABLE conversation DROP FOREIGN KEY FK_8A8E26E98805AB2F');
        $this->addSql('ALTER TABLE conversation DROP FOREIGN KEY FK_8A8E26E996A7BB5F');
        $this->addSql('ALTER TABLE detail_livre DROP FOREIGN KEY FK_D19384C07294869C');
        $this->addSql('ALTER TABLE detail_vetement DROP FOREIGN KEY FK_CA6AAF147294869C');
        $this->addSql('ALTER TABLE detail_vinyle DROP FOREIGN KEY FK_9E18214B7294869C');
        $this->addSql('ALTER TABLE invitation_logement DROP FOREIGN KEY FK_D0E93CCA58ABF955');
        $this->addSql('ALTER TABLE invitation_logement DROP FOREIGN KEY FK_D0E93CCAFB88E14F');
        $this->addSql('ALTER TABLE invitation_logement DROP FOREIGN KEY FK_D0E93CCA60BB6FE6');
        $this->addSql('ALTER TABLE journal_admin DROP FOREIGN KEY FK_6BD53E5C7EE5403C');
        $this->addSql('ALTER TABLE like_look DROP FOREIGN KEY FK_F24F087CFB88E14F');
        $this->addSql('ALTER TABLE like_look DROP FOREIGN KEY FK_F24F087C469DC8DC');
        $this->addSql('ALTER TABLE look DROP FOREIGN KEY FK_2B3AD40273A201E5');
        $this->addSql('ALTER TABLE look_article DROP FOREIGN KEY FK_782BF5EE469DC8DC');
        $this->addSql('ALTER TABLE look_article DROP FOREIGN KEY FK_782BF5EE7294869C');
        $this->addSql('ALTER TABLE membre_logement DROP FOREIGN KEY FK_459FAC6458ABF955');
        $this->addSql('ALTER TABLE membre_logement DROP FOREIGN KEY FK_459FAC64FB88E14F');
        $this->addSql('ALTER TABLE message DROP FOREIGN KEY FK_B6BD307F9AC0396');
        $this->addSql('ALTER TABLE message DROP FOREIGN KEY FK_B6BD307F10335F61');
        $this->addSql('ALTER TABLE notification DROP FOREIGN KEY FK_BF5476CAA4F84F6E');
        $this->addSql('ALTER TABLE notification DROP FOREIGN KEY FK_BF5476CADA6F574A');
        $this->addSql('ALTER TABLE photo_article DROP FOREIGN KEY FK_37DA19EB7294869C');
        $this->addSql('ALTER TABLE piece DROP FOREIGN KEY FK_44CA0B2358ABF955');
        $this->addSql('ALTER TABLE piece DROP FOREIGN KEY FK_44CA0B23C54C8C93');
        $this->addSql('ALTER TABLE pret DROP FOREIGN KEY FK_52ECE9797294869C');
        $this->addSql('ALTER TABLE pret DROP FOREIGN KEY FK_52ECE9797A87D939');
        $this->addSql('ALTER TABLE pret DROP FOREIGN KEY FK_52ECE979F0840037');
        $this->addSql('ALTER TABLE rattachement DROP FOREIGN KEY FK_483F71896E357B16');
        $this->addSql('ALTER TABLE rattachement DROP FOREIGN KEY FK_483F7189A17C42B9');
        $this->addSql('ALTER TABLE reinitialisation_mot_de_passe DROP FOREIGN KEY FK_3F694751FB88E14F');
        $this->addSql('ALTER TABLE signalement DROP FOREIGN KEY FK_F4B55114C5687B3E');
        $this->addSql('ALTER TABLE signalement DROP FOREIGN KEY FK_F4B551145FBB18B0');
        $this->addSql('ALTER TABLE signalement DROP FOREIGN KEY FK_F4B55114167FABE8');
        $this->addSql('ALTER TABLE stockage DROP FOREIGN KEY FK_CABCB492C40FCFA8');
        $this->addSql('ALTER TABLE stockage DROP FOREIGN KEY FK_CABCB492C54C8C93');
        $this->addSql('ALTER TABLE tache_scan DROP FOREIGN KEY FK_B680D7E8FB88E14F');
        $this->addSql('DROP TABLE abonnement');
        $this->addSql('DROP TABLE annonce');
        $this->addSql('DROP TABLE article');
        $this->addSql('DROP TABLE categorie');
        $this->addSql('DROP TABLE commentaire');
        $this->addSql('DROP TABLE conversation');
        $this->addSql('DROP TABLE detail_livre');
        $this->addSql('DROP TABLE detail_vetement');
        $this->addSql('DROP TABLE detail_vinyle');
        $this->addSql('DROP TABLE invitation_logement');
        $this->addSql('DROP TABLE journal_admin');
        $this->addSql('DROP TABLE like_look');
        $this->addSql('DROP TABLE logement');
        $this->addSql('DROP TABLE look');
        $this->addSql('DROP TABLE look_article');
        $this->addSql('DROP TABLE membre_logement');
        $this->addSql('DROP TABLE message');
        $this->addSql('DROP TABLE notification');
        $this->addSql('DROP TABLE photo_article');
        $this->addSql('DROP TABLE piece');
        $this->addSql('DROP TABLE pret');
        $this->addSql('DROP TABLE rattachement');
        $this->addSql('DROP TABLE reinitialisation_mot_de_passe');
        $this->addSql('DROP TABLE signalement');
        $this->addSql('DROP TABLE stockage');
        $this->addSql('DROP TABLE tache_scan');
        $this->addSql('DROP TABLE type_piece');
        $this->addSql('DROP TABLE type_stockage');
        $this->addSql('DROP TABLE utilisateur');
        $this->addSql('DROP TABLE messenger_messages');
    }
}
