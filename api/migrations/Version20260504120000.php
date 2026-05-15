<?php

declare(strict_types=1);

namespace DoctrineMigrations;

use Doctrine\DBAL\Schema\Schema;
use Doctrine\Migrations\AbstractMigration;

final class Version20260504120000 extends AbstractMigration
{
    public function getDescription(): string
    {
        return 'Install PostgreSQL extension pg_stat_statements for Postgres MCP Pro';
    }

    public function up(Schema $schema): void
    {
        // Create pg_stat_statements extension for query statistics
        // Required for performance analysis and query monitoring
        $this->addSql('CREATE EXTENSION IF NOT EXISTS pg_stat_statements');
    }

    public function down(Schema $schema): void
    {
        $this->addSql('DROP EXTENSION IF EXISTS pg_stat_statements');
    }
}
