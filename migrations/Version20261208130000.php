<?php

declare(strict_types=1);

namespace DoctrineMigrations;

use Doctrine\DBAL\Schema\Schema;
use Doctrine\Migrations\AbstractMigration;

final class Version20261208130000 extends AbstractMigration
{
    public function getDescription(): string
    {
        return 'Mon espace : comptes des inscrits en ligne (téléphone + mot de passe), documents déposés avant la création de l\'élève';
    }

    public function up(Schema $schema): void
    {
        $this->addSql('CREATE TABLE compte_candidat (id INT AUTO_INCREMENT NOT NULL, telephone VARCHAR(20) NOT NULL, password VARCHAR(255) NOT NULL, mot_de_passe_provisoire TINYINT DEFAULT 0 NOT NULL, derniere_connexion DATETIME DEFAULT NULL, created_at DATETIME NOT NULL, prospect_id INT NOT NULL, UNIQUE INDEX UNIQ_E805278CD182060A (prospect_id), UNIQUE INDEX UNIQ_CANDIDAT_TELEPHONE (telephone), PRIMARY KEY (id)) DEFAULT CHARACTER SET utf8mb4');
        $this->addSql('ALTER TABLE compte_candidat ADD CONSTRAINT FK_E805278CD182060A FOREIGN KEY (prospect_id) REFERENCES prospect (id) ON DELETE CASCADE');
        $this->addSql('ALTER TABLE document ADD depose_en_ligne TINYINT DEFAULT 0 NOT NULL, ADD prospect_id INT DEFAULT NULL, CHANGE eleve_id eleve_id INT DEFAULT NULL');
        $this->addSql('ALTER TABLE document ADD CONSTRAINT FK_D8698A76D182060A FOREIGN KEY (prospect_id) REFERENCES prospect (id) ON DELETE SET NULL');
        $this->addSql('CREATE INDEX IDX_D8698A76D182060A ON document (prospect_id)');
    }

    public function down(Schema $schema): void
    {
        $this->addSql('ALTER TABLE document DROP FOREIGN KEY FK_D8698A76D182060A');
        $this->addSql('DROP INDEX IDX_D8698A76D182060A ON document');
        // Les pièces déposées en ligne sans élève ne peuvent pas survivre au retour en arrière.
        $this->addSql('DELETE FROM document WHERE eleve_id IS NULL');
        $this->addSql('ALTER TABLE document DROP depose_en_ligne, DROP prospect_id, CHANGE eleve_id eleve_id INT NOT NULL');
        $this->addSql('DROP TABLE compte_candidat');
    }
}
