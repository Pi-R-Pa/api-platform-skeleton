<?php

declare(strict_types=1);

namespace DoctrineMigrations;

use Doctrine\DBAL\Schema\Schema;
use Doctrine\Migrations\AbstractMigration;

final class Version20260506100000 extends AbstractMigration
{
    public function getDescription(): string
    {
        return 'Rename users.id column to users.uuid for Identity naming consistency';
    }

    public function up(Schema $schema): void
    {
        $this->addSql('ALTER TABLE users RENAME COLUMN id TO uuid');
        $this->addSql("COMMENT ON COLUMN users.uuid IS '(DC2Type:user_id)'");
    }

    public function down(Schema $schema): void
    {
        $this->addSql('ALTER TABLE users RENAME COLUMN uuid TO id');
        $this->addSql("COMMENT ON COLUMN users.id IS '(DC2Type:user_id)'");
    }
}
