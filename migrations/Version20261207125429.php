<?php

declare(strict_types=1);

namespace DoctrineMigrations;

use Doctrine\DBAL\Schema\Schema;
use Doctrine\Migrations\AbstractMigration;

/**
 * Auto-generated Migration: Please modify to your needs!
 */
final class Version20261207125429 extends AbstractMigration
{
    public function getDescription(): string
    {
        return 'Prospects : plusieurs permis souhaités (table prospect_categorie_permis), reprise du permis existant';
    }

    public function up(Schema $schema): void
    {
        // this up() migration is auto-generated, please modify it to your needs
        $this->addSql('CREATE TABLE prospect_categorie_permis (prospect_id INT NOT NULL, categorie_permis_id INT NOT NULL, INDEX IDX_B0996C63D182060A (prospect_id), INDEX IDX_B0996C6398CBAD49 (categorie_permis_id), PRIMARY KEY (prospect_id, categorie_permis_id)) DEFAULT CHARACTER SET utf8mb4');
        $this->addSql('ALTER TABLE prospect_categorie_permis ADD CONSTRAINT FK_B0996C63D182060A FOREIGN KEY (prospect_id) REFERENCES prospect (id) ON DELETE CASCADE');
        $this->addSql('ALTER TABLE prospect_categorie_permis ADD CONSTRAINT FK_B0996C6398CBAD49 FOREIGN KEY (categorie_permis_id) REFERENCES categorie_permis (id) ON DELETE CASCADE');
        // Reprise des données : le permis unique déjà saisi devient le premier permis souhaité.
        $this->addSql('INSERT INTO prospect_categorie_permis (prospect_id, categorie_permis_id) SELECT id, categorie_permis_id FROM prospect WHERE categorie_permis_id IS NOT NULL');
        $this->addSql('ALTER TABLE prospect DROP FOREIGN KEY `FK_C9CE8C7D98CBAD49`');
        $this->addSql('DROP INDEX IDX_C9CE8C7D98CBAD49 ON prospect');
        $this->addSql('ALTER TABLE prospect DROP categorie_permis_id');
    }

    public function down(Schema $schema): void
    {
        // Retour à un seul permis : on garde le premier permis souhaité de chaque prospect.
        $this->addSql('ALTER TABLE prospect ADD categorie_permis_id INT DEFAULT NULL');
        $this->addSql('UPDATE prospect p SET categorie_permis_id = (SELECT MIN(pc.categorie_permis_id) FROM prospect_categorie_permis pc WHERE pc.prospect_id = p.id)');
        $this->addSql('ALTER TABLE prospect ADD CONSTRAINT `FK_C9CE8C7D98CBAD49` FOREIGN KEY (categorie_permis_id) REFERENCES categorie_permis (id) ON DELETE SET NULL');
        $this->addSql('CREATE INDEX IDX_C9CE8C7D98CBAD49 ON prospect (categorie_permis_id)');
        $this->addSql('ALTER TABLE prospect_categorie_permis DROP FOREIGN KEY FK_B0996C63D182060A');
        $this->addSql('ALTER TABLE prospect_categorie_permis DROP FOREIGN KEY FK_B0996C6398CBAD49');
        $this->addSql('DROP TABLE prospect_categorie_permis');
    }
}
