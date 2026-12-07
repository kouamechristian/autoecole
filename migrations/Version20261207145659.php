<?php

declare(strict_types=1);

namespace DoctrineMigrations;

use Doctrine\DBAL\Schema\Schema;
use Doctrine\Migrations\AbstractMigration;

/**
 * Auto-generated Migration: Please modify to your needs!
 */
final class Version20261207145659 extends AbstractMigration
{
    public function getDescription(): string
    {
        return 'Prospects : plusieurs formules (une par permis), table prospect_forfait, reprise de la formule existante';
    }

    public function up(Schema $schema): void
    {
        // this up() migration is auto-generated, please modify it to your needs
        $this->addSql('CREATE TABLE prospect_forfait (prospect_id INT NOT NULL, forfait_id INT NOT NULL, INDEX IDX_78F9D456D182060A (prospect_id), INDEX IDX_78F9D456906D5F2C (forfait_id), PRIMARY KEY (prospect_id, forfait_id)) DEFAULT CHARACTER SET utf8mb4');
        $this->addSql('ALTER TABLE prospect_forfait ADD CONSTRAINT FK_78F9D456D182060A FOREIGN KEY (prospect_id) REFERENCES prospect (id) ON DELETE CASCADE');
        $this->addSql('ALTER TABLE prospect_forfait ADD CONSTRAINT FK_78F9D456906D5F2C FOREIGN KEY (forfait_id) REFERENCES forfait (id) ON DELETE CASCADE');
        // Reprise des données : la formule unique déjà saisie devient la première formule souhaitée.
        $this->addSql('INSERT INTO prospect_forfait (prospect_id, forfait_id) SELECT id, forfait_id FROM prospect WHERE forfait_id IS NOT NULL');
        $this->addSql('ALTER TABLE prospect DROP FOREIGN KEY `FK_C9CE8C7D906D5F2C`');
        $this->addSql('DROP INDEX IDX_C9CE8C7D906D5F2C ON prospect');
        $this->addSql('ALTER TABLE prospect DROP forfait_id');
    }

    public function down(Schema $schema): void
    {
        // Retour à une seule formule : on garde la première formule de chaque prospect.
        $this->addSql('ALTER TABLE prospect ADD forfait_id INT DEFAULT NULL');
        $this->addSql('UPDATE prospect p SET forfait_id = (SELECT MIN(pf.forfait_id) FROM prospect_forfait pf WHERE pf.prospect_id = p.id)');
        $this->addSql('ALTER TABLE prospect ADD CONSTRAINT `FK_C9CE8C7D906D5F2C` FOREIGN KEY (forfait_id) REFERENCES forfait (id) ON DELETE SET NULL');
        $this->addSql('CREATE INDEX IDX_C9CE8C7D906D5F2C ON prospect (forfait_id)');
        $this->addSql('ALTER TABLE prospect_forfait DROP FOREIGN KEY FK_78F9D456D182060A');
        $this->addSql('ALTER TABLE prospect_forfait DROP FOREIGN KEY FK_78F9D456906D5F2C');
        $this->addSql('DROP TABLE prospect_forfait');
    }
}
