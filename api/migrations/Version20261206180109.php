<?php

declare(strict_types=1);

namespace DoctrineMigrations;

use Doctrine\DBAL\Schema\Schema;
use Doctrine\Migrations\AbstractMigration;

final class Version20261206180109 extends AbstractMigration
{
    public function getDescription(): string
    {
        return 'Doctrine DBAL 4: JSON columns use the JSON type on MariaDB instead of LONGTEXT with a (DC2Type:json) comment';
    }

    public function up(Schema $schema): void
    {
        $this->addSql('ALTER TABLE items CHANGE stats stats JSON DEFAULT NULL');
        $this->addSql('ALTER TABLE match_details CHANGE match_json match_json JSON NOT NULL');
        $this->addSql('ALTER TABLE match_timeline CHANGE match_json match_json JSON NOT NULL');
    }

    public function down(Schema $schema): void
    {
        $this->addSql('ALTER TABLE items CHANGE stats stats LONGTEXT DEFAULT NULL COMMENT \'(DC2Type:json)\'');
        $this->addSql('ALTER TABLE match_details CHANGE match_json match_json LONGTEXT NOT NULL COMMENT \'(DC2Type:json)\'');
        $this->addSql('ALTER TABLE match_timeline CHANGE match_json match_json LONGTEXT NOT NULL COMMENT \'(DC2Type:json)\'');
    }
}
