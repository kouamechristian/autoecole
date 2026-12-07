<?php

declare(strict_types=1);

namespace DoctrineMigrations;

use Doctrine\DBAL\Schema\Schema;
use Doctrine\Migrations\AbstractMigration;

/**
 * Auto-generated Migration: Please modify to your needs!
 */
final class Version20261207104739 extends AbstractMigration
{
    public function getDescription(): string
    {
        return 'Paiements : annulation des reçus (motif, auteur, date)';
    }

    public function up(Schema $schema): void
    {
        // this up() migration is auto-generated, please modify it to your needs
        $this->addSql('ALTER TABLE paiement ADD annule TINYINT DEFAULT 0 NOT NULL, ADD motif_annulation VARCHAR(255) DEFAULT NULL, ADD annule_le DATETIME DEFAULT NULL, ADD annule_par_id INT DEFAULT NULL');
        $this->addSql('ALTER TABLE paiement ADD CONSTRAINT FK_B1DC7A1EF376B95 FOREIGN KEY (annule_par_id) REFERENCES utilisateur (id)');
        $this->addSql('CREATE INDEX IDX_B1DC7A1EF376B95 ON paiement (annule_par_id)');
    }

    public function down(Schema $schema): void
    {
        // this down() migration is auto-generated, please modify it to your needs
        $this->addSql('ALTER TABLE paiement DROP FOREIGN KEY FK_B1DC7A1EF376B95');
        $this->addSql('DROP INDEX IDX_B1DC7A1EF376B95 ON paiement');
        $this->addSql('ALTER TABLE paiement DROP annule, DROP motif_annulation, DROP annule_le, DROP annule_par_id');
    }
}
