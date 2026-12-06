<?php

declare(strict_types=1);

namespace DoctrineMigrations;

use Doctrine\DBAL\Schema\Schema;
use Doctrine\Migrations\AbstractMigration;

/**
 * Auto-generated Migration: Please modify to your needs!
 */
final class Version20221129134031 extends AbstractMigration
{
    public function getDescription(): string
    {
        return '';
    }

    public function up(Schema $schema): void
    {
        // Version20220929132401/132710 and Version20220930074552 already create these two tables
        // with the same definition: only create the ones that are missing, so that the
        // migrations also run on an empty database.
        if (!$schema->hasTable('match_details')) {
            $this->addSql('CREATE TABLE match_details (id INT AUTO_INCREMENT NOT NULL, match_id VARCHAR(255) NOT NULL, match_json LONGTEXT NOT NULL COMMENT \'(DC2Type:json)\', PRIMARY KEY(id)) DEFAULT CHARACTER SET utf8mb4 COLLATE `utf8mb4_unicode_ci` ENGINE = InnoDB');
        }
        if (!$schema->hasTable('spell')) {
            $this->addSql('CREATE TABLE spell (id INT AUTO_INCREMENT NOT NULL, idname VARCHAR(255) NOT NULL, name VARCHAR(255) NOT NULL, description VARCHAR(255) NOT NULL, id_key INT NOT NULL, image_full VARCHAR(255) NOT NULL, PRIMARY KEY(id)) DEFAULT CHARACTER SET utf8mb4 COLLATE `utf8mb4_unicode_ci` ENGINE = InnoDB');
        }
    }

    public function down(Schema $schema): void
    {
        // The tables are dropped by the down() of the earlier migrations that create them.
    }
}
