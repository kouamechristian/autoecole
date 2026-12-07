<?php

declare(strict_types=1);

namespace DoctrineMigrations;

use Doctrine\DBAL\Schema\Schema;
use Doctrine\Migrations\AbstractMigration;

/**
 * Auto-generated Migration: Please modify to your needs!
 */
final class Version20261207095750 extends AbstractMigration
{
    public function getDescription(): string
    {
        return 'M2 : prospects et préinscriptions';
    }

    public function up(Schema $schema): void
    {
        // this up() migration is auto-generated, please modify it to your needs
        $this->addSql('CREATE TABLE prospect (id INT AUTO_INCREMENT NOT NULL, nom VARCHAR(100) NOT NULL, prenom VARCHAR(150) NOT NULL, telephone VARCHAR(30) NOT NULL, email VARCHAR(180) DEFAULT NULL, source VARCHAR(20) NOT NULL, statut VARCHAR(20) NOT NULL, notes LONGTEXT DEFAULT NULL, date_rappel DATE DEFAULT NULL, created_at DATETIME NOT NULL, updated_at DATETIME DEFAULT NULL, agence_id INT NOT NULL, categorie_permis_id INT DEFAULT NULL, forfait_id INT DEFAULT NULL, eleve_id INT DEFAULT NULL, cree_par_id INT DEFAULT NULL, INDEX idx_prospect_statut (statut), INDEX IDX_C9CE8C7DD725330D (agence_id), INDEX IDX_C9CE8C7D98CBAD49 (categorie_permis_id), INDEX IDX_C9CE8C7D906D5F2C (forfait_id), INDEX IDX_C9CE8C7DA6CC7B2 (eleve_id), INDEX IDX_C9CE8C7DFC29C013 (cree_par_id), PRIMARY KEY (id)) DEFAULT CHARACTER SET utf8mb4');
        $this->addSql('ALTER TABLE prospect ADD CONSTRAINT FK_C9CE8C7DD725330D FOREIGN KEY (agence_id) REFERENCES agence (id)');
        $this->addSql('ALTER TABLE prospect ADD CONSTRAINT FK_C9CE8C7D98CBAD49 FOREIGN KEY (categorie_permis_id) REFERENCES categorie_permis (id) ON DELETE SET NULL');
        $this->addSql('ALTER TABLE prospect ADD CONSTRAINT FK_C9CE8C7D906D5F2C FOREIGN KEY (forfait_id) REFERENCES forfait (id) ON DELETE SET NULL');
        $this->addSql('ALTER TABLE prospect ADD CONSTRAINT FK_C9CE8C7DA6CC7B2 FOREIGN KEY (eleve_id) REFERENCES eleve (id) ON DELETE SET NULL');
        $this->addSql('ALTER TABLE prospect ADD CONSTRAINT FK_C9CE8C7DFC29C013 FOREIGN KEY (cree_par_id) REFERENCES utilisateur (id) ON DELETE SET NULL');
    }

    public function down(Schema $schema): void
    {
        // this down() migration is auto-generated, please modify it to your needs
        $this->addSql('ALTER TABLE prospect DROP FOREIGN KEY FK_C9CE8C7DD725330D');
        $this->addSql('ALTER TABLE prospect DROP FOREIGN KEY FK_C9CE8C7D98CBAD49');
        $this->addSql('ALTER TABLE prospect DROP FOREIGN KEY FK_C9CE8C7D906D5F2C');
        $this->addSql('ALTER TABLE prospect DROP FOREIGN KEY FK_C9CE8C7DA6CC7B2');
        $this->addSql('ALTER TABLE prospect DROP FOREIGN KEY FK_C9CE8C7DFC29C013');
        $this->addSql('DROP TABLE prospect');
    }
}
