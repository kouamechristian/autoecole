<?php

declare(strict_types=1);

namespace DoctrineMigrations;

use Doctrine\DBAL\Schema\Schema;
use Doctrine\Migrations\AbstractMigration;

/**
 * Auto-generated Migration: Please modify to your needs!
 */
final class Version20261207171823 extends AbstractMigration
{
    public function getDescription(): string
    {
        return 'Comptes et agences : mot de passe provisoire, dernière connexion, logo des agences';
    }

    public function up(Schema $schema): void
    {
        // this up() migration is auto-generated, please modify it to your needs
        $this->addSql('ALTER TABLE agence ADD logo VARCHAR(255) DEFAULT NULL');
        $this->addSql('ALTER TABLE utilisateur ADD mot_de_passe_provisoire TINYINT DEFAULT 0 NOT NULL, ADD derniere_connexion DATETIME DEFAULT NULL');
    }

    public function down(Schema $schema): void
    {
        // this down() migration is auto-generated, please modify it to your needs
        $this->addSql('ALTER TABLE agence DROP logo');
        $this->addSql('ALTER TABLE utilisateur DROP mot_de_passe_provisoire, DROP derniere_connexion');
    }
}
