<?php

declare(strict_types=1);

namespace DoctrineMigrations;

use Doctrine\DBAL\Schema\Schema;
use Doctrine\Migrations\AbstractMigration;

/**
 * Vues, favoris et évaluations, mesurés par les tableaux de bord. Ne touche pas aux données existantes.
 */
final class Version20261216093147 extends AbstractMigration
{
    public function getDescription(): string
    {
        return 'Vues des contenus, favoris d\'annonces et évaluations des vendeurs';
    }

    public function up(Schema $schema): void
    {
        $this->addSql('CREATE TABLE evaluation (id INT AUTO_INCREMENT NOT NULL, note SMALLINT NOT NULL, commentaire VARCHAR(500) DEFAULT NULL, created_at DATETIME NOT NULL, annonce_id INT DEFAULT NULL, auteur_id INT NOT NULL, vendeur_id INT NOT NULL, UNIQUE INDEX uniq_evaluation_annonce (annonce_id), INDEX IDX_1323A57560BB6FE6 (auteur_id), INDEX IDX_1323A575858C065E (vendeur_id), PRIMARY KEY (id)) DEFAULT CHARACTER SET utf8mb4');
        $this->addSql('CREATE TABLE favori_annonce (id INT AUTO_INCREMENT NOT NULL, created_at DATETIME NOT NULL, utilisateur_id INT NOT NULL, annonce_id INT NOT NULL, UNIQUE INDEX uniq_favori_annonce (utilisateur_id, annonce_id), INDEX IDX_9BD937C2FB88E14F (utilisateur_id), INDEX IDX_9BD937C28805AB2F (annonce_id), PRIMARY KEY (id)) DEFAULT CHARACTER SET utf8mb4');
        $this->addSql('CREATE TABLE vue (id INT AUTO_INCREMENT NOT NULL, type VARCHAR(255) NOT NULL, cible_id INT NOT NULL, jour DATE NOT NULL, visiteur_id INT NOT NULL, proprietaire_id INT NOT NULL, INDEX idx_vue_proprietaire (proprietaire_id, jour), INDEX idx_vue_cible (type, cible_id), UNIQUE INDEX uniq_vue (visiteur_id, type, cible_id, jour), INDEX IDX_C0ADD5947F72333D (visiteur_id), INDEX IDX_C0ADD59476C50E4A (proprietaire_id), PRIMARY KEY (id)) DEFAULT CHARACTER SET utf8mb4');
        $this->addSql('ALTER TABLE evaluation ADD CONSTRAINT FK_1323A5758805AB2F FOREIGN KEY (annonce_id) REFERENCES annonce (id) ON DELETE SET NULL');
        $this->addSql('ALTER TABLE evaluation ADD CONSTRAINT FK_1323A57560BB6FE6 FOREIGN KEY (auteur_id) REFERENCES utilisateur (id) ON DELETE CASCADE');
        $this->addSql('ALTER TABLE evaluation ADD CONSTRAINT FK_1323A575858C065E FOREIGN KEY (vendeur_id) REFERENCES utilisateur (id) ON DELETE CASCADE');
        $this->addSql('ALTER TABLE favori_annonce ADD CONSTRAINT FK_9BD937C2FB88E14F FOREIGN KEY (utilisateur_id) REFERENCES utilisateur (id) ON DELETE CASCADE');
        $this->addSql('ALTER TABLE favori_annonce ADD CONSTRAINT FK_9BD937C28805AB2F FOREIGN KEY (annonce_id) REFERENCES annonce (id) ON DELETE CASCADE');
        $this->addSql('ALTER TABLE vue ADD CONSTRAINT FK_C0ADD5947F72333D FOREIGN KEY (visiteur_id) REFERENCES utilisateur (id) ON DELETE CASCADE');
        $this->addSql('ALTER TABLE vue ADD CONSTRAINT FK_C0ADD59476C50E4A FOREIGN KEY (proprietaire_id) REFERENCES utilisateur (id) ON DELETE CASCADE');
        $this->addSql('ALTER TABLE evaluation ADD CONSTRAINT chk_evaluation_note CHECK (note BETWEEN 1 AND 5)');
        $this->addSql('ALTER TABLE vue ADD CONSTRAINT chk_vue_type CHECK (type IN (\'PROFIL\',\'LOOK\',\'ANNONCE\'))');
        $this->addSql('ALTER TABLE notification DROP CONSTRAINT chk_notification_type');
        $this->addSql('ALTER TABLE notification ADD CONSTRAINT chk_notification_type CHECK (type IN (\'DEMANDE_ABONNEMENT\',\'ABONNEMENT_ACCEPTE\',\'INVITATION_LOGEMENT\',\'DEMANDE_LOGEMENT\',\'RATTACHEMENT_DEMANDE\',\'RATTACHEMENT_ACCEPTE\',\'RATTACHEMENT_REFUSE\',\'PRET_RECU\',\'RESERVATION\',\'RESERVATION_ANNULEE\',\'VENTE_CONCLUE\',\'EVALUATION_RECUE\',\'NOUVEAU_MESSAGE\',\'LOOK_BROUILLON\',\'CONTENU_SUPPRIME\'))');
    }

    public function down(Schema $schema): void
    {
        $this->addSql('DELETE FROM notification WHERE type = \'EVALUATION_RECUE\'');
        $this->addSql('ALTER TABLE notification DROP CONSTRAINT chk_notification_type');
        $this->addSql('ALTER TABLE notification ADD CONSTRAINT chk_notification_type CHECK (type IN (\'DEMANDE_ABONNEMENT\',\'ABONNEMENT_ACCEPTE\',\'INVITATION_LOGEMENT\',\'DEMANDE_LOGEMENT\',\'RATTACHEMENT_DEMANDE\',\'RATTACHEMENT_ACCEPTE\',\'RATTACHEMENT_REFUSE\',\'PRET_RECU\',\'RESERVATION\',\'RESERVATION_ANNULEE\',\'VENTE_CONCLUE\',\'NOUVEAU_MESSAGE\',\'LOOK_BROUILLON\',\'CONTENU_SUPPRIME\'))');
        $this->addSql('ALTER TABLE evaluation DROP FOREIGN KEY FK_1323A5758805AB2F');
        $this->addSql('ALTER TABLE evaluation DROP FOREIGN KEY FK_1323A57560BB6FE6');
        $this->addSql('ALTER TABLE evaluation DROP FOREIGN KEY FK_1323A575858C065E');
        $this->addSql('ALTER TABLE favori_annonce DROP FOREIGN KEY FK_9BD937C2FB88E14F');
        $this->addSql('ALTER TABLE favori_annonce DROP FOREIGN KEY FK_9BD937C28805AB2F');
        $this->addSql('ALTER TABLE vue DROP FOREIGN KEY FK_C0ADD5947F72333D');
        $this->addSql('ALTER TABLE vue DROP FOREIGN KEY FK_C0ADD59476C50E4A');
        $this->addSql('DROP TABLE evaluation');
        $this->addSql('DROP TABLE favori_annonce');
        $this->addSql('DROP TABLE vue');
    }
}
