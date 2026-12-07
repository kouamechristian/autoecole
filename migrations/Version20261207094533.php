<?php

declare(strict_types=1);

namespace DoctrineMigrations;

use Doctrine\DBAL\Schema\Schema;
use Doctrine\Migrations\AbstractMigration;

/**
 * Auto-generated Migration: Please modify to your needs!
 */
final class Version20261207094533 extends AbstractMigration
{
    public function getDescription(): string
    {
        return 'M4 : catégories de permis, remises, forfait rattaché à une catégorie';
    }

    public function up(Schema $schema): void
    {
        // this up() migration is auto-generated, please modify it to your needs
        $this->addSql('CREATE TABLE categorie_permis (id INT AUTO_INCREMENT NOT NULL, code VARCHAR(10) NOT NULL, libelle VARCHAR(150) NOT NULL, age_minimum INT DEFAULT 18 NOT NULL, conditions LONGTEXT DEFAULT NULL, actif TINYINT DEFAULT 1 NOT NULL, created_at DATETIME NOT NULL, updated_at DATETIME DEFAULT NULL, UNIQUE INDEX UNIQ_911E3E6A77153098 (code), PRIMARY KEY (id)) DEFAULT CHARACTER SET utf8mb4');
        $this->addSql('CREATE TABLE remise (id INT AUTO_INCREMENT NOT NULL, libelle VARCHAR(150) NOT NULL, type VARCHAR(20) NOT NULL, valeur INT NOT NULL, date_debut DATE DEFAULT NULL, date_fin DATE DEFAULT NULL, active TINYINT DEFAULT 1 NOT NULL, created_at DATETIME NOT NULL, updated_at DATETIME DEFAULT NULL, agence_id INT DEFAULT NULL, INDEX IDX_117A95C7D725330D (agence_id), PRIMARY KEY (id)) DEFAULT CHARACTER SET utf8mb4');
        $this->addSql('ALTER TABLE remise ADD CONSTRAINT FK_117A95C7D725330D FOREIGN KEY (agence_id) REFERENCES agence (id)');
        $this->addSql('ALTER TABLE forfait ADD prix_heure_sup_conduite INT DEFAULT 0 NOT NULL, ADD description LONGTEXT DEFAULT NULL, ADD categorie_permis_id INT NOT NULL, DROP categorie_permis');
        $this->addSql('ALTER TABLE forfait ADD CONSTRAINT FK_BBB5C48298CBAD49 FOREIGN KEY (categorie_permis_id) REFERENCES categorie_permis (id)');
        $this->addSql('CREATE INDEX IDX_BBB5C48298CBAD49 ON forfait (categorie_permis_id)');
    }

    public function down(Schema $schema): void
    {
        // this down() migration is auto-generated, please modify it to your needs
        $this->addSql('ALTER TABLE remise DROP FOREIGN KEY FK_117A95C7D725330D');
        $this->addSql('DROP TABLE categorie_permis');
        $this->addSql('DROP TABLE remise');
        $this->addSql('ALTER TABLE forfait DROP FOREIGN KEY FK_BBB5C48298CBAD49');
        $this->addSql('DROP INDEX IDX_BBB5C48298CBAD49 ON forfait');
        $this->addSql('ALTER TABLE forfait ADD categorie_permis VARCHAR(1) NOT NULL, DROP prix_heure_sup_conduite, DROP description, DROP categorie_permis_id');
    }
}
