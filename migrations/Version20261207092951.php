<?php

declare(strict_types=1);

namespace DoctrineMigrations;

use Doctrine\DBAL\Schema\Schema;
use Doctrine\Migrations\AbstractMigration;

/**
 * Auto-generated Migration: Please modify to your needs!
 */
final class Version20261207092951 extends AbstractMigration
{
    public function getDescription(): string
    {
        return '';
    }

    public function up(Schema $schema): void
    {
        // this up() migration is auto-generated, please modify it to your needs
        $this->addSql('CREATE TABLE agence (id INT AUTO_INCREMENT NOT NULL, nom VARCHAR(150) NOT NULL, code VARCHAR(20) NOT NULL, adresse VARCHAR(255) DEFAULT NULL, ville VARCHAR(100) DEFAULT NULL, telephone VARCHAR(30) DEFAULT NULL, email VARCHAR(180) DEFAULT NULL, actif TINYINT DEFAULT 1 NOT NULL, created_at DATETIME NOT NULL, updated_at DATETIME DEFAULT NULL, UNIQUE INDEX UNIQ_64C19AA977153098 (code), PRIMARY KEY (id)) DEFAULT CHARACTER SET utf8mb4');
        $this->addSql('CREATE TABLE eleve (id INT AUTO_INCREMENT NOT NULL, matricule VARCHAR(30) NOT NULL, nom VARCHAR(100) NOT NULL, prenom VARCHAR(150) NOT NULL, sexe VARCHAR(1) NOT NULL, date_naissance DATE NOT NULL, lieu_naissance VARCHAR(100) DEFAULT NULL, telephone VARCHAR(30) NOT NULL, email VARCHAR(180) DEFAULT NULL, adresse VARCHAR(255) DEFAULT NULL, type_piece VARCHAR(50) DEFAULT NULL, numero_piece VARCHAR(50) DEFAULT NULL, photo VARCHAR(255) DEFAULT NULL, created_at DATETIME NOT NULL, updated_at DATETIME DEFAULT NULL, agence_id INT NOT NULL, UNIQUE INDEX UNIQ_ECA105F712B2DC9C (matricule), INDEX idx_eleve_nom (nom, prenom), INDEX IDX_ECA105F7D725330D (agence_id), PRIMARY KEY (id)) DEFAULT CHARACTER SET utf8mb4');
        $this->addSql('CREATE TABLE examen (id INT AUTO_INCREMENT NOT NULL, type VARCHAR(20) NOT NULL, date_examen DATETIME NOT NULL, centre VARCHAR(150) DEFAULT NULL, resultat VARCHAR(20) NOT NULL, observations LONGTEXT DEFAULT NULL, created_at DATETIME NOT NULL, updated_at DATETIME DEFAULT NULL, inscription_id INT NOT NULL, INDEX IDX_514C8FEC5DAC5993 (inscription_id), PRIMARY KEY (id)) DEFAULT CHARACTER SET utf8mb4');
        $this->addSql('CREATE TABLE forfait (id INT AUTO_INCREMENT NOT NULL, libelle VARCHAR(150) NOT NULL, categorie_permis VARCHAR(1) NOT NULL, nb_heures_code INT DEFAULT 0 NOT NULL, nb_heures_conduite INT DEFAULT 0 NOT NULL, prix INT NOT NULL, actif TINYINT DEFAULT 1 NOT NULL, created_at DATETIME NOT NULL, updated_at DATETIME DEFAULT NULL, agence_id INT DEFAULT NULL, INDEX IDX_BBB5C482D725330D (agence_id), PRIMARY KEY (id)) DEFAULT CHARACTER SET utf8mb4');
        $this->addSql('CREATE TABLE inscription (id INT AUTO_INCREMENT NOT NULL, date_inscription DATE NOT NULL, montant_total INT NOT NULL, remise INT DEFAULT 0 NOT NULL, statut VARCHAR(20) NOT NULL, created_at DATETIME NOT NULL, updated_at DATETIME DEFAULT NULL, agence_id INT NOT NULL, eleve_id INT NOT NULL, forfait_id INT NOT NULL, moniteur_referent_id INT DEFAULT NULL, INDEX IDX_5E90F6D6D725330D (agence_id), INDEX IDX_5E90F6D6A6CC7B2 (eleve_id), INDEX IDX_5E90F6D6906D5F2C (forfait_id), INDEX IDX_5E90F6D68C207270 (moniteur_referent_id), PRIMARY KEY (id)) DEFAULT CHARACTER SET utf8mb4');
        $this->addSql('CREATE TABLE paiement (id INT AUTO_INCREMENT NOT NULL, montant INT NOT NULL, date_paiement DATETIME NOT NULL, mode VARCHAR(20) NOT NULL, reference VARCHAR(100) DEFAULT NULL, numero_recu VARCHAR(30) NOT NULL, created_at DATETIME NOT NULL, agence_id INT NOT NULL, inscription_id INT NOT NULL, encaisse_par_id INT NOT NULL, UNIQUE INDEX UNIQ_B1DC7A1E95E172BE (numero_recu), INDEX idx_paiement_date (date_paiement), INDEX IDX_B1DC7A1ED725330D (agence_id), INDEX IDX_B1DC7A1E5DAC5993 (inscription_id), INDEX IDX_B1DC7A1EA4FBCD6F (encaisse_par_id), PRIMARY KEY (id)) DEFAULT CHARACTER SET utf8mb4');
        $this->addSql('CREATE TABLE seance (id INT AUTO_INCREMENT NOT NULL, type VARCHAR(20) NOT NULL, debut DATETIME NOT NULL, fin DATETIME NOT NULL, statut VARCHAR(20) NOT NULL, vehicule VARCHAR(50) DEFAULT NULL, commentaire LONGTEXT DEFAULT NULL, created_at DATETIME NOT NULL, updated_at DATETIME DEFAULT NULL, inscription_id INT NOT NULL, moniteur_id INT DEFAULT NULL, INDEX idx_seance_debut (debut), INDEX IDX_DF7DFD0E5DAC5993 (inscription_id), INDEX IDX_DF7DFD0EA234A5D3 (moniteur_id), PRIMARY KEY (id)) DEFAULT CHARACTER SET utf8mb4');
        $this->addSql('CREATE TABLE utilisateur (id INT AUTO_INCREMENT NOT NULL, email VARCHAR(180) NOT NULL, roles JSON NOT NULL, password VARCHAR(255) NOT NULL, nom VARCHAR(100) NOT NULL, prenom VARCHAR(100) NOT NULL, telephone VARCHAR(30) DEFAULT NULL, actif TINYINT DEFAULT 1 NOT NULL, created_at DATETIME NOT NULL, updated_at DATETIME DEFAULT NULL, agence_id INT DEFAULT NULL, UNIQUE INDEX UNIQ_IDENTIFIER_EMAIL (email), INDEX IDX_1D1C63B3D725330D (agence_id), PRIMARY KEY (id)) DEFAULT CHARACTER SET utf8mb4');
        $this->addSql('CREATE TABLE messenger_messages (id BIGINT AUTO_INCREMENT NOT NULL, body LONGTEXT NOT NULL, headers LONGTEXT NOT NULL, queue_name VARCHAR(190) NOT NULL, created_at DATETIME NOT NULL, available_at DATETIME NOT NULL, delivered_at DATETIME DEFAULT NULL, INDEX IDX_75EA56E0FB7336F0E3BD61CE16BA31DBBF396750 (queue_name, available_at, delivered_at, id), PRIMARY KEY (id))');
        $this->addSql('ALTER TABLE eleve ADD CONSTRAINT FK_ECA105F7D725330D FOREIGN KEY (agence_id) REFERENCES agence (id)');
        $this->addSql('ALTER TABLE examen ADD CONSTRAINT FK_514C8FEC5DAC5993 FOREIGN KEY (inscription_id) REFERENCES inscription (id)');
        $this->addSql('ALTER TABLE forfait ADD CONSTRAINT FK_BBB5C482D725330D FOREIGN KEY (agence_id) REFERENCES agence (id)');
        $this->addSql('ALTER TABLE inscription ADD CONSTRAINT FK_5E90F6D6D725330D FOREIGN KEY (agence_id) REFERENCES agence (id)');
        $this->addSql('ALTER TABLE inscription ADD CONSTRAINT FK_5E90F6D6A6CC7B2 FOREIGN KEY (eleve_id) REFERENCES eleve (id)');
        $this->addSql('ALTER TABLE inscription ADD CONSTRAINT FK_5E90F6D6906D5F2C FOREIGN KEY (forfait_id) REFERENCES forfait (id)');
        $this->addSql('ALTER TABLE inscription ADD CONSTRAINT FK_5E90F6D68C207270 FOREIGN KEY (moniteur_referent_id) REFERENCES utilisateur (id)');
        $this->addSql('ALTER TABLE paiement ADD CONSTRAINT FK_B1DC7A1ED725330D FOREIGN KEY (agence_id) REFERENCES agence (id)');
        $this->addSql('ALTER TABLE paiement ADD CONSTRAINT FK_B1DC7A1E5DAC5993 FOREIGN KEY (inscription_id) REFERENCES inscription (id)');
        $this->addSql('ALTER TABLE paiement ADD CONSTRAINT FK_B1DC7A1EA4FBCD6F FOREIGN KEY (encaisse_par_id) REFERENCES utilisateur (id)');
        $this->addSql('ALTER TABLE seance ADD CONSTRAINT FK_DF7DFD0E5DAC5993 FOREIGN KEY (inscription_id) REFERENCES inscription (id)');
        $this->addSql('ALTER TABLE seance ADD CONSTRAINT FK_DF7DFD0EA234A5D3 FOREIGN KEY (moniteur_id) REFERENCES utilisateur (id)');
        $this->addSql('ALTER TABLE utilisateur ADD CONSTRAINT FK_1D1C63B3D725330D FOREIGN KEY (agence_id) REFERENCES agence (id)');
    }

    public function down(Schema $schema): void
    {
        // this down() migration is auto-generated, please modify it to your needs
        $this->addSql('ALTER TABLE eleve DROP FOREIGN KEY FK_ECA105F7D725330D');
        $this->addSql('ALTER TABLE examen DROP FOREIGN KEY FK_514C8FEC5DAC5993');
        $this->addSql('ALTER TABLE forfait DROP FOREIGN KEY FK_BBB5C482D725330D');
        $this->addSql('ALTER TABLE inscription DROP FOREIGN KEY FK_5E90F6D6D725330D');
        $this->addSql('ALTER TABLE inscription DROP FOREIGN KEY FK_5E90F6D6A6CC7B2');
        $this->addSql('ALTER TABLE inscription DROP FOREIGN KEY FK_5E90F6D6906D5F2C');
        $this->addSql('ALTER TABLE inscription DROP FOREIGN KEY FK_5E90F6D68C207270');
        $this->addSql('ALTER TABLE paiement DROP FOREIGN KEY FK_B1DC7A1ED725330D');
        $this->addSql('ALTER TABLE paiement DROP FOREIGN KEY FK_B1DC7A1E5DAC5993');
        $this->addSql('ALTER TABLE paiement DROP FOREIGN KEY FK_B1DC7A1EA4FBCD6F');
        $this->addSql('ALTER TABLE seance DROP FOREIGN KEY FK_DF7DFD0E5DAC5993');
        $this->addSql('ALTER TABLE seance DROP FOREIGN KEY FK_DF7DFD0EA234A5D3');
        $this->addSql('ALTER TABLE utilisateur DROP FOREIGN KEY FK_1D1C63B3D725330D');
        $this->addSql('DROP TABLE agence');
        $this->addSql('DROP TABLE eleve');
        $this->addSql('DROP TABLE examen');
        $this->addSql('DROP TABLE forfait');
        $this->addSql('DROP TABLE inscription');
        $this->addSql('DROP TABLE paiement');
        $this->addSql('DROP TABLE seance');
        $this->addSql('DROP TABLE utilisateur');
        $this->addSql('DROP TABLE messenger_messages');
    }
}
