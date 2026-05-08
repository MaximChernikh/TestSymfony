<?php

declare(strict_types=1);

namespace DoctrineMigrations;

use Doctrine\DBAL\Schema\Schema;
use Doctrine\Migrations\AbstractMigration;

final class Version20260508120000 extends AbstractMigration
{
    public function getDescription(): string
    {
        return 'Создание таблицы organization для кэширования ответов DaData по ИНН';
    }

    public function up(Schema $schema): void
    {
        $this->addSql(<<<'SQL'
            CREATE TABLE organization (
                id INT AUTO_INCREMENT NOT NULL,
                inn VARCHAR(12) NOT NULL,
                name VARCHAR(255) NOT NULL,
                is_active TINYINT(1) NOT NULL,
                okved_code VARCHAR(16) DEFAULT NULL,
                okved_name VARCHAR(512) DEFAULT NULL,
                created_at DATETIME NOT NULL COMMENT '(DC2Type:datetime_immutable)',
                updated_at DATETIME NOT NULL COMMENT '(DC2Type:datetime_immutable)',
                UNIQUE INDEX uniq_organization_inn (inn),
                PRIMARY KEY(id)
            ) DEFAULT CHARACTER SET utf8mb4 COLLATE `utf8mb4_unicode_ci` ENGINE = InnoDB
        SQL);
    }

    public function down(Schema $schema): void
    {
        $this->addSql('DROP TABLE organization');
    }
}
