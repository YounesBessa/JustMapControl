<?php

declare(strict_types=1);

namespace DoctrineMigrations;

use Doctrine\DBAL\Schema\Schema;
use Doctrine\Migrations\AbstractMigration;

final class Version20261206120000 extends AbstractMigration
{
    public function getDescription(): string
    {
        return 'Riot ID support: accountId and summonerId are no longer returned by Riot, revisionDate needs BIGINT';
    }

    public function up(Schema $schema): void
    {
        $this->addSql('ALTER TABLE account CHANGE account_id account_id VARCHAR(255) DEFAULT NULL, CHANGE revision_date revision_date BIGINT NOT NULL');
        $this->addSql('ALTER TABLE matchs CHANGE summoner_id summoner_id VARCHAR(255) DEFAULT NULL');
    }

    public function down(Schema $schema): void
    {
        $this->addSql('ALTER TABLE account CHANGE account_id account_id VARCHAR(255) NOT NULL, CHANGE revision_date revision_date INT NOT NULL');
        $this->addSql('ALTER TABLE matchs CHANGE summoner_id summoner_id VARCHAR(255) NOT NULL');
    }
}
