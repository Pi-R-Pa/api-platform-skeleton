<?php

declare(strict_types=1);

namespace DoctrineMigrations;

use Doctrine\DBAL\Schema\Schema;
use Doctrine\Migrations\AbstractMigration;

final class Version20260430143000 extends AbstractMigration
{
    public function getDescription(): string
    {
        return 'Create users and refresh_tokens tables for Identity bounded context';
    }

    public function up(Schema $schema): void
    {
        $this->addSql('CREATE TABLE users (
            id UUID NOT NULL,
            email VARCHAR(180) NOT NULL,
            password VARCHAR(255) NOT NULL DEFAULT \'\',
            email_verified BOOLEAN NOT NULL DEFAULT FALSE,
            verification_token VARCHAR(64) NOT NULL DEFAULT \'\',
            google_id VARCHAR(255) DEFAULT NULL,
            microsoft_id VARCHAR(255) DEFAULT NULL,
            created_at TIMESTAMP(0) WITHOUT TIME ZONE NOT NULL DEFAULT NOW(),
            updated_at TIMESTAMP(0) WITHOUT TIME ZONE NOT NULL DEFAULT NOW(),
            PRIMARY KEY(id)
        )');
        $this->addSql('CREATE UNIQUE INDEX UNIQ_USERS_EMAIL ON users (email)');
        $this->addSql('CREATE INDEX IDX_USERS_GOOGLE_ID ON users (google_id)');
        $this->addSql('CREATE INDEX IDX_USERS_MICROSOFT_ID ON users (microsoft_id)');
        $this->addSql('CREATE INDEX IDX_USERS_VERIFICATION_TOKEN ON users (verification_token)');
        $this->addSql('COMMENT ON COLUMN users.id IS \'(DC2Type:user_id)\'');
        $this->addSql('COMMENT ON COLUMN users.email IS \'(DC2Type:email_vo)\'');
        $this->addSql('COMMENT ON COLUMN users.password IS \'(DC2Type:hashed_password)\'');
        $this->addSql('COMMENT ON COLUMN users.verification_token IS \'(DC2Type:verification_token)\'');
        $this->addSql('COMMENT ON COLUMN users.created_at IS \'(DC2Type:datetime_immutable)\'');
        $this->addSql('COMMENT ON COLUMN users.updated_at IS \'(DC2Type:datetime_immutable)\'');

        $this->addSql('CREATE TABLE refresh_tokens (
            id SERIAL NOT NULL,
            refresh_token VARCHAR(128) NOT NULL,
            username VARCHAR(255) NOT NULL,
            valid TIMESTAMP(0) WITHOUT TIME ZONE NOT NULL,
            PRIMARY KEY(id)
        )');
        $this->addSql('CREATE UNIQUE INDEX UNIQ_REFRESH_TOKENS_TOKEN ON refresh_tokens (refresh_token)');
    }

    public function down(Schema $schema): void
    {
        $this->addSql('DROP TABLE refresh_tokens');
        $this->addSql('DROP TABLE users');
    }
}
