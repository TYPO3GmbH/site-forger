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
 * The releases of the TYPO3 Core from get.typo3.org, see App\Entity\Typo3Release. The job "Update releases" fills
 * the table.
 */
final class Version20261130170000 extends AbstractMigration
{
    public function getDescription(): string
    {
        return 'Add typo3_release';
    }

    public function up(Schema $schema): void
    {
        $this->abortIf(
            !$this->connection->getDatabasePlatform() instanceof AbstractMySQLPlatform,
            'Migration can only be executed safely on MySQL or MariaDB.',
        );

        $this->addSql(<<<'SQL'
            CREATE TABLE typo3_release (
                version VARCHAR(20) NOT NULL,
                major VARCHAR(10) NOT NULL,
                released_on DATETIME NOT NULL,
                security TINYINT(1) NOT NULL,
                elts TINYINT(1) NOT NULL,
                lts TINYINT(1) NOT NULL,
                fetched_on DATETIME NOT NULL,
                INDEX typo3_release_released_on (released_on),
                INDEX typo3_release_major (major),
                PRIMARY KEY(version)
            ) DEFAULT CHARACTER SET utf8mb4 COLLATE `utf8mb4_unicode_ci` ENGINE = InnoDB
            SQL);
    }

    public function down(Schema $schema): void
    {
        $this->addSql('DROP TABLE typo3_release');
    }
}
