<?php

declare(strict_types=1);

namespace DoctrineMigrations;

use Doctrine\DBAL\Schema\Schema;
use Doctrine\Migrations\AbstractMigration;

/**
 * Auto-generated Migration: Please modify to your needs!
 */
final class Version20261207095232 extends AbstractMigration
{
    public function getDescription(): string
    {
        return 'M3 : élèves (catégorie, statut de parcours), documents, inscription (remise à valider, heures restantes)';
    }

    public function up(Schema $schema): void
    {
        // this up() migration is auto-generated, please modify it to your needs
        $this->addSql('CREATE TABLE document (id INT AUTO_INCREMENT NOT NULL, type VARCHAR(30) NOT NULL, fichier VARCHAR(255) NOT NULL, nom_original VARCHAR(255) NOT NULL, mime_type VARCHAR(100) DEFAULT NULL, commentaire VARCHAR(255) DEFAULT NULL, valide TINYINT DEFAULT 0 NOT NULL, date_document DATE NOT NULL, created_at DATETIME NOT NULL, eleve_id INT NOT NULL, ajoute_par_id INT DEFAULT NULL, valide_par_id INT DEFAULT NULL, INDEX IDX_D8698A76A6CC7B2 (eleve_id), INDEX IDX_D8698A76DAA76F43 (ajoute_par_id), INDEX IDX_D8698A766AF12ED9 (valide_par_id), PRIMARY KEY (id)) DEFAULT CHARACTER SET utf8mb4');
        $this->addSql('ALTER TABLE document ADD CONSTRAINT FK_D8698A76A6CC7B2 FOREIGN KEY (eleve_id) REFERENCES eleve (id) ON DELETE CASCADE');
        $this->addSql('ALTER TABLE document ADD CONSTRAINT FK_D8698A76DAA76F43 FOREIGN KEY (ajoute_par_id) REFERENCES utilisateur (id) ON DELETE SET NULL');
        $this->addSql('ALTER TABLE document ADD CONSTRAINT FK_D8698A766AF12ED9 FOREIGN KEY (valide_par_id) REFERENCES utilisateur (id) ON DELETE SET NULL');
        $this->addSql('ALTER TABLE eleve ADD statut_parcours VARCHAR(30) DEFAULT \'inscrit\' NOT NULL, ADD categorie_permis_id INT DEFAULT NULL');
        $this->addSql('ALTER TABLE eleve ADD CONSTRAINT FK_ECA105F798CBAD49 FOREIGN KEY (categorie_permis_id) REFERENCES categorie_permis (id)');
        $this->addSql('CREATE INDEX IDX_ECA105F798CBAD49 ON eleve (categorie_permis_id)');
        $this->addSql('ALTER TABLE inscription ADD remise_validee TINYINT DEFAULT 1 NOT NULL, ADD heures_code_restantes INT DEFAULT 0 NOT NULL, ADD heures_conduite_restantes INT DEFAULT 0 NOT NULL, ADD remise_appliquee_id INT DEFAULT NULL, ADD remise_validee_par_id INT DEFAULT NULL, ADD cree_par_id INT DEFAULT NULL');
        $this->addSql('ALTER TABLE inscription ADD CONSTRAINT FK_5E90F6D67A329960 FOREIGN KEY (remise_appliquee_id) REFERENCES remise (id) ON DELETE SET NULL');
        $this->addSql('ALTER TABLE inscription ADD CONSTRAINT FK_5E90F6D6D7EAA433 FOREIGN KEY (remise_validee_par_id) REFERENCES utilisateur (id) ON DELETE SET NULL');
        $this->addSql('ALTER TABLE inscription ADD CONSTRAINT FK_5E90F6D6FC29C013 FOREIGN KEY (cree_par_id) REFERENCES utilisateur (id) ON DELETE SET NULL');
        $this->addSql('CREATE INDEX IDX_5E90F6D67A329960 ON inscription (remise_appliquee_id)');
        $this->addSql('CREATE INDEX IDX_5E90F6D6D7EAA433 ON inscription (remise_validee_par_id)');
        $this->addSql('CREATE INDEX IDX_5E90F6D6FC29C013 ON inscription (cree_par_id)');
    }

    public function down(Schema $schema): void
    {
        // this down() migration is auto-generated, please modify it to your needs
        $this->addSql('ALTER TABLE document DROP FOREIGN KEY FK_D8698A76A6CC7B2');
        $this->addSql('ALTER TABLE document DROP FOREIGN KEY FK_D8698A76DAA76F43');
        $this->addSql('ALTER TABLE document DROP FOREIGN KEY FK_D8698A766AF12ED9');
        $this->addSql('DROP TABLE document');
        $this->addSql('ALTER TABLE eleve DROP FOREIGN KEY FK_ECA105F798CBAD49');
        $this->addSql('DROP INDEX IDX_ECA105F798CBAD49 ON eleve');
        $this->addSql('ALTER TABLE eleve DROP statut_parcours, DROP categorie_permis_id');
        $this->addSql('ALTER TABLE inscription DROP FOREIGN KEY FK_5E90F6D67A329960');
        $this->addSql('ALTER TABLE inscription DROP FOREIGN KEY FK_5E90F6D6D7EAA433');
        $this->addSql('ALTER TABLE inscription DROP FOREIGN KEY FK_5E90F6D6FC29C013');
        $this->addSql('DROP INDEX IDX_5E90F6D67A329960 ON inscription');
        $this->addSql('DROP INDEX IDX_5E90F6D6D7EAA433 ON inscription');
        $this->addSql('DROP INDEX IDX_5E90F6D6FC29C013 ON inscription');
        $this->addSql('ALTER TABLE inscription DROP remise_validee, DROP heures_code_restantes, DROP heures_conduite_restantes, DROP remise_appliquee_id, DROP remise_validee_par_id, DROP cree_par_id');
    }
}
