<?php

declare(strict_types=1);

namespace DoctrineMigrations;

use Doctrine\DBAL\Schema\Schema;
use Doctrine\Migrations\AbstractMigration;

/**
 * Auto-generated Migration: Please modify to your needs!
 */
final class Version20261202101006 extends AbstractMigration
{
    public function getDescription(): string
    {
        return '';
    }

    public function up(Schema $schema): void
    {
        // this up() migration is auto-generated, please modify it to your needs
        $this->addSql('CREATE TABLE etablissement (id INT AUTO_INCREMENT NOT NULL, nom VARCHAR(150) NOT NULL, type VARCHAR(20) NOT NULL, adresse VARCHAR(255) DEFAULT NULL, latitude DOUBLE PRECISION DEFAULT NULL, longitude DOUBLE PRECISION DEFAULT NULL, horaires LONGTEXT DEFAULT NULL, logo VARCHAR(255) DEFAULT NULL, numero_officiel VARCHAR(30) DEFAULT NULL, justificatif VARCHAR(255) DEFAULT NULL, created_at DATETIME NOT NULL, updated_at DATETIME NOT NULL, is_deleted TINYINT DEFAULT 0 NOT NULL, user_id INT NOT NULL, UNIQUE INDEX UNIQ_20FD592CA76ED395 (user_id), INDEX idx_etab_geo (latitude, longitude), PRIMARY KEY (id)) DEFAULT CHARACTER SET utf8mb4');
        $this->addSql('CREATE TABLE notification (id INT AUTO_INCREMENT NOT NULL, type VARCHAR(20) NOT NULL, titre VARCHAR(150) NOT NULL, message LONGTEXT NOT NULL, is_read TINYINT DEFAULT 0 NOT NULL, data JSON NOT NULL, created_at DATETIME NOT NULL, updated_at DATETIME NOT NULL, is_deleted TINYINT DEFAULT 0 NOT NULL, user_id INT NOT NULL, INDEX idx_notif_user_read (user_id, is_read), INDEX IDX_BF5476CAA76ED395 (user_id), PRIMARY KEY (id)) DEFAULT CHARACTER SET utf8mb4');
        $this->addSql('CREATE TABLE offre (id INT AUTO_INCREMENT NOT NULL, titre VARCHAR(150) NOT NULL, description LONGTEXT DEFAULT NULL, categorie VARCHAR(30) NOT NULL, quantite DOUBLE PRECISION NOT NULL, unite VARCHAR(10) NOT NULL, type VARCHAR(10) NOT NULL, prix DOUBLE PRECISION NOT NULL, valeur_initiale DOUBLE PRECISION DEFAULT NULL, date_publication DATETIME NOT NULL, date_expiration DATETIME NOT NULL, debut_creneau DATETIME NOT NULL, fin_creneau DATETIME NOT NULL, statut VARCHAR(20) NOT NULL, photo VARCHAR(255) DEFAULT NULL, allergenes JSON NOT NULL, reservee_aux_associations TINYINT DEFAULT 0 NOT NULL, alerte_expiration_envoyee TINYINT DEFAULT 0 NOT NULL, created_at DATETIME NOT NULL, updated_at DATETIME NOT NULL, is_deleted TINYINT DEFAULT 0 NOT NULL, etablissement_id INT NOT NULL, INDEX idx_offre_statut_exp (statut, date_expiration), INDEX IDX_AF86866FFF631228 (etablissement_id), PRIMARY KEY (id)) DEFAULT CHARACTER SET utf8mb4');
        $this->addSql('CREATE TABLE reservation (id INT AUTO_INCREMENT NOT NULL, code_retrait VARCHAR(12) NOT NULL, quantite DOUBLE PRECISION NOT NULL, montant DOUBLE PRECISION NOT NULL, statut VARCHAR(20) NOT NULL, date_reservation DATETIME NOT NULL, date_retrait DATETIME DEFAULT NULL, rappel_envoye TINYINT DEFAULT 0 NOT NULL, created_at DATETIME NOT NULL, updated_at DATETIME NOT NULL, is_deleted TINYINT DEFAULT 0 NOT NULL, offre_id INT NOT NULL, beneficiaire_id INT NOT NULL, UNIQUE INDEX UNIQ_42C84955E1232ECD (code_retrait), INDEX idx_resa_statut (statut, date_retrait), INDEX IDX_42C849554CC8505A (offre_id), INDEX IDX_42C849555AF81F68 (beneficiaire_id), PRIMARY KEY (id)) DEFAULT CHARACTER SET utf8mb4');
        $this->addSql('CREATE TABLE signalement (id INT AUTO_INCREMENT NOT NULL, motif VARCHAR(150) NOT NULL, description LONGTEXT DEFAULT NULL, statut VARCHAR(10) NOT NULL, date_traitement DATETIME DEFAULT NULL, created_at DATETIME NOT NULL, updated_at DATETIME NOT NULL, is_deleted TINYINT DEFAULT 0 NOT NULL, offre_id INT NOT NULL, auteur_id INT NOT NULL, INDEX IDX_F4B551144CC8505A (offre_id), INDEX IDX_F4B5511460BB6FE6 (auteur_id), PRIMARY KEY (id)) DEFAULT CHARACTER SET utf8mb4');
        $this->addSql('CREATE TABLE users (id INT AUTO_INCREMENT NOT NULL, email VARCHAR(180) NOT NULL, mot_de_passe VARCHAR(255) NOT NULL, roles JSON NOT NULL, nom VARCHAR(120) NOT NULL, telephone VARCHAR(30) DEFAULT NULL, statut VARCHAR(20) NOT NULL, consentement_rgpd TINYINT DEFAULT 0 NOT NULL, consentement_at DATETIME DEFAULT NULL, token_reinitialisation VARCHAR(64) DEFAULT NULL, token_reinitialisation_expire_le DATETIME DEFAULT NULL, expo_token VARCHAR(255) DEFAULT NULL, created_at DATETIME NOT NULL, updated_at DATETIME NOT NULL, is_deleted TINYINT DEFAULT 0 NOT NULL, UNIQUE INDEX UNIQ_1483A5E9E7927C74 (email), PRIMARY KEY (id)) DEFAULT CHARACTER SET utf8mb4');
        $this->addSql('CREATE TABLE messenger_messages (id BIGINT AUTO_INCREMENT NOT NULL, body LONGTEXT NOT NULL, headers LONGTEXT NOT NULL, queue_name VARCHAR(190) NOT NULL, created_at DATETIME NOT NULL, available_at DATETIME NOT NULL, delivered_at DATETIME DEFAULT NULL, INDEX IDX_75EA56E0FB7336F0E3BD61CE16BA31DBBF396750 (queue_name, available_at, delivered_at, id), PRIMARY KEY (id))');
        $this->addSql('ALTER TABLE etablissement ADD CONSTRAINT FK_20FD592CA76ED395 FOREIGN KEY (user_id) REFERENCES users (id) ON DELETE CASCADE');
        $this->addSql('ALTER TABLE notification ADD CONSTRAINT FK_BF5476CAA76ED395 FOREIGN KEY (user_id) REFERENCES users (id) ON DELETE CASCADE');
        $this->addSql('ALTER TABLE offre ADD CONSTRAINT FK_AF86866FFF631228 FOREIGN KEY (etablissement_id) REFERENCES etablissement (id)');
        $this->addSql('ALTER TABLE reservation ADD CONSTRAINT FK_42C849554CC8505A FOREIGN KEY (offre_id) REFERENCES offre (id)');
        $this->addSql('ALTER TABLE reservation ADD CONSTRAINT FK_42C849555AF81F68 FOREIGN KEY (beneficiaire_id) REFERENCES users (id)');
        $this->addSql('ALTER TABLE signalement ADD CONSTRAINT FK_F4B551144CC8505A FOREIGN KEY (offre_id) REFERENCES offre (id) ON DELETE CASCADE');
        $this->addSql('ALTER TABLE signalement ADD CONSTRAINT FK_F4B5511460BB6FE6 FOREIGN KEY (auteur_id) REFERENCES users (id)');
    }

    public function down(Schema $schema): void
    {
        // this down() migration is auto-generated, please modify it to your needs
        $this->addSql('ALTER TABLE etablissement DROP FOREIGN KEY FK_20FD592CA76ED395');
        $this->addSql('ALTER TABLE notification DROP FOREIGN KEY FK_BF5476CAA76ED395');
        $this->addSql('ALTER TABLE offre DROP FOREIGN KEY FK_AF86866FFF631228');
        $this->addSql('ALTER TABLE reservation DROP FOREIGN KEY FK_42C849554CC8505A');
        $this->addSql('ALTER TABLE reservation DROP FOREIGN KEY FK_42C849555AF81F68');
        $this->addSql('ALTER TABLE signalement DROP FOREIGN KEY FK_F4B551144CC8505A');
        $this->addSql('ALTER TABLE signalement DROP FOREIGN KEY FK_F4B5511460BB6FE6');
        $this->addSql('DROP TABLE etablissement');
        $this->addSql('DROP TABLE notification');
        $this->addSql('DROP TABLE offre');
        $this->addSql('DROP TABLE reservation');
        $this->addSql('DROP TABLE signalement');
        $this->addSql('DROP TABLE users');
        $this->addSql('DROP TABLE messenger_messages');
    }
}
