<?php

declare(strict_types=1);

namespace DoctrineMigrations;

use Doctrine\DBAL\Schema\Schema;
use Doctrine\Migrations\AbstractMigration;

/**
 * Auto-generated Migration: Please modify to your needs!
 */
final class Version20261224184233 extends AbstractMigration
{
    public function getDescription(): string
    {
        return '';
    }

    public function up(Schema $schema): void
    {
        // this up() migration is auto-generated, please modify it to your needs
        $this->addSql('CREATE TABLE audit_log (id INT AUTO_INCREMENT NOT NULL, methode VARCHAR(10) NOT NULL, chemin VARCHAR(255) NOT NULL, statut_http SMALLINT NOT NULL, ip VARCHAR(45) DEFAULT NULL, created_at DATETIME NOT NULL, acteur_id INT DEFAULT NULL, INDEX idx_audit_date (created_at), INDEX IDX_F6E1C0F5DA6F574A (acteur_id), PRIMARY KEY (id)) DEFAULT CHARACTER SET utf8mb4');
        $this->addSql('CREATE TABLE avis (id INT AUTO_INCREMENT NOT NULL, note SMALLINT NOT NULL, commentaire LONGTEXT DEFAULT NULL, created_at DATETIME NOT NULL, updated_at DATETIME NOT NULL, is_deleted TINYINT DEFAULT 0 NOT NULL, reservation_id INT NOT NULL, etablissement_id INT NOT NULL, auteur_id INT NOT NULL, UNIQUE INDEX UNIQ_8F91ABF0B83297E7 (reservation_id), INDEX idx_avis_etab (etablissement_id), INDEX IDX_8F91ABF060BB6FE6 (auteur_id), PRIMARY KEY (id)) DEFAULT CHARACTER SET utf8mb4');
        $this->addSql('CREATE TABLE favori (id INT AUTO_INCREMENT NOT NULL, created_at DATETIME NOT NULL, user_id INT NOT NULL, etablissement_id INT NOT NULL, UNIQUE INDEX uniq_favori (user_id, etablissement_id), INDEX IDX_EF85A2CCA76ED395 (user_id), INDEX IDX_EF85A2CCFF631228 (etablissement_id), PRIMARY KEY (id)) DEFAULT CHARACTER SET utf8mb4');
        $this->addSql('ALTER TABLE audit_log ADD CONSTRAINT FK_F6E1C0F5DA6F574A FOREIGN KEY (acteur_id) REFERENCES users (id) ON DELETE SET NULL');
        $this->addSql('ALTER TABLE avis ADD CONSTRAINT FK_8F91ABF0B83297E7 FOREIGN KEY (reservation_id) REFERENCES reservation (id) ON DELETE CASCADE');
        $this->addSql('ALTER TABLE avis ADD CONSTRAINT FK_8F91ABF0FF631228 FOREIGN KEY (etablissement_id) REFERENCES etablissement (id) ON DELETE CASCADE');
        $this->addSql('ALTER TABLE avis ADD CONSTRAINT FK_8F91ABF060BB6FE6 FOREIGN KEY (auteur_id) REFERENCES users (id)');
        $this->addSql('ALTER TABLE favori ADD CONSTRAINT FK_EF85A2CCA76ED395 FOREIGN KEY (user_id) REFERENCES users (id) ON DELETE CASCADE');
        $this->addSql('ALTER TABLE favori ADD CONSTRAINT FK_EF85A2CCFF631228 FOREIGN KEY (etablissement_id) REFERENCES etablissement (id) ON DELETE CASCADE');
        $this->addSql('ALTER TABLE etablissement ADD description LONGTEXT DEFAULT NULL');
        $this->addSql('ALTER TABLE reservation ADD frais_foodloop DOUBLE PRECISION DEFAULT 0 NOT NULL, ADD qr_token VARCHAR(64) DEFAULT NULL');
        $this->addSql('CREATE UNIQUE INDEX UNIQ_42C849551AE26361 ON reservation (qr_token)');
        $this->addSql('ALTER TABLE users ADD tentatives_reinitialisation SMALLINT DEFAULT 0 NOT NULL, ADD contrat_version VARCHAR(20) DEFAULT NULL, ADD contrat_accepte_le DATETIME DEFAULT NULL, ADD avatar VARCHAR(255) DEFAULT NULL');
    }

    public function down(Schema $schema): void
    {
        // this down() migration is auto-generated, please modify it to your needs
        $this->addSql('ALTER TABLE audit_log DROP FOREIGN KEY FK_F6E1C0F5DA6F574A');
        $this->addSql('ALTER TABLE avis DROP FOREIGN KEY FK_8F91ABF0B83297E7');
        $this->addSql('ALTER TABLE avis DROP FOREIGN KEY FK_8F91ABF0FF631228');
        $this->addSql('ALTER TABLE avis DROP FOREIGN KEY FK_8F91ABF060BB6FE6');
        $this->addSql('ALTER TABLE favori DROP FOREIGN KEY FK_EF85A2CCA76ED395');
        $this->addSql('ALTER TABLE favori DROP FOREIGN KEY FK_EF85A2CCFF631228');
        $this->addSql('DROP TABLE audit_log');
        $this->addSql('DROP TABLE avis');
        $this->addSql('DROP TABLE favori');
        $this->addSql('ALTER TABLE etablissement DROP description');
        $this->addSql('DROP INDEX UNIQ_42C849551AE26361 ON reservation');
        $this->addSql('ALTER TABLE reservation DROP frais_foodloop, DROP qr_token');
        $this->addSql('ALTER TABLE users DROP tentatives_reinitialisation, DROP contrat_version, DROP contrat_accepte_le, DROP avatar');
    }
}
