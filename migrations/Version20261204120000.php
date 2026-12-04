<?php

declare(strict_types=1);

/*
 * This file is part of the package t3g/forger.
 *
 * For the full copyright and license information, please read the
 * LICENSE file that was distributed with this source code.
 */

namespace DoctrineMigrations;

use Doctrine\DBAL\Platforms\AbstractMySQLPlatform;
use Doctrine\DBAL\Schema\Schema;
use Doctrine\Migrations\AbstractMigration;

/**
 * The pinned boards, see App\Enum\BoardTypeEnum::PINNED: their pins, the people who pin to them, and no query.
 */
final class Version20261204120000 extends AbstractMigration
{
    public function getDescription(): string
    {
        return 'Add sprint_board_pin and sprint_board_pinner, make the query of sprint_board optional';
    }

    public function up(Schema $schema): void
    {
        $this->abortIf(
            !$this->connection->getDatabasePlatform() instanceof AbstractMySQLPlatform,
            'Migration can only be executed safely on MySQL or MariaDB.',
        );

        $this->addSql(<<<'SQL'
            CREATE TABLE sprint_board_pin (
                id INT AUTO_INCREMENT NOT NULL,
                type VARCHAR(10) NOT NULL,
                number INT NOT NULL,
                position INT NOT NULL,
                pinned_by VARCHAR(255) NOT NULL,
                pinned_at DATETIME NOT NULL,
                board_id INT NOT NULL,
                UNIQUE INDEX sprint_board_pin_unique (board_id, type, number),
                INDEX IDX_FCC4B8D8E7EC5785 (board_id),
                PRIMARY KEY (id)
            ) DEFAULT CHARACTER SET utf8mb4 COLLATE `utf8mb4_unicode_ci` ENGINE = InnoDB
            SQL);
        $this->addSql(<<<'SQL'
            CREATE TABLE sprint_board_pinner (
                id INT AUTO_INCREMENT NOT NULL,
                username VARCHAR(255) NOT NULL,
                created_at DATETIME NOT NULL,
                board_id INT NOT NULL,
                UNIQUE INDEX sprint_board_pinner_unique (board_id, username),
                INDEX IDX_2806F6A7E7EC5785 (board_id),
                PRIMARY KEY (id)
            ) DEFAULT CHARACTER SET utf8mb4 COLLATE `utf8mb4_unicode_ci` ENGINE = InnoDB
            SQL);
        $this->addSql('ALTER TABLE sprint_board_pin ADD CONSTRAINT FK_FCC4B8D8E7EC5785'
            . ' FOREIGN KEY (board_id) REFERENCES sprint_board (id) ON DELETE CASCADE');
        $this->addSql('ALTER TABLE sprint_board_pinner ADD CONSTRAINT FK_2806F6A7E7EC5785'
            . ' FOREIGN KEY (board_id) REFERENCES sprint_board (id) ON DELETE CASCADE');
        $this->addSql('ALTER TABLE sprint_board CHANGE query query LONGTEXT DEFAULT NULL');
    }

    public function down(Schema $schema): void
    {
        $this->abortIf(
            !$this->connection->getDatabasePlatform() instanceof AbstractMySQLPlatform,
            'Migration can only be executed safely on MySQL or MariaDB.',
        );

        $this->addSql('DROP TABLE sprint_board_pin');
        $this->addSql('DROP TABLE sprint_board_pinner');
        // A pinned board has no query: it goes with its pins
        $this->addSql("DELETE FROM sprint_board WHERE type = 'pinned'");
        $this->addSql('ALTER TABLE sprint_board CHANGE query query LONGTEXT NOT NULL');
    }
}
