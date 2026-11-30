<?php

declare(strict_types=1);

/*
 * This file is part of the package t3g/forger.
 *
 * For the full copyright and license information, please read the
 * LICENSE file that was distributed with this source code.
 */

namespace App\Repository;

use App\Entity\Typo3Release;
use Doctrine\Bundle\DoctrineBundle\Repository\ServiceEntityRepository;
use Doctrine\Persistence\ManagerRegistry;

/**
 * The releases of the TYPO3 Core from get.typo3.org, see App\Import\Typo3ReleaseSync.
 *
 * @phpstan-type StoredRelease array{
 *     version: string,
 *     major: string,
 *     date: \DateTimeImmutable,
 *     security: bool,
 *     elts: bool,
 *     lts: bool,
 * }
 *
 * @extends ServiceEntityRepository<Typo3Release>
 */
class Typo3ReleaseRepository extends ServiceEntityRepository
{
    private const string DATE_FORMAT = 'Y-m-d H:i:s';

    public function __construct(ManagerRegistry $registry)
    {
        parent::__construct($registry, Typo3Release::class);
    }

    /**
     * The releases from $from on and before $until, the oldest first. The times are those of UTC: the table keeps
     * them so, whatever the time zone of PHP.
     *
     * @return list<StoredRelease>
     */
    public function between(\DateTimeImmutable $from, \DateTimeImmutable $until): array
    {
        $rows = $this->getEntityManager()->getConnection()->fetchAllAssociative(
            'SELECT * FROM typo3_release WHERE released_on >= ? AND released_on < ? ORDER BY released_on, version',
            [self::utc($from), self::utc($until)],
        );

        return array_map(static fn (array $row): array => [
            'version' => (string) $row['version'],
            'major' => (string) $row['major'],
            'date' => new \DateTimeImmutable((string) $row['released_on'], new \DateTimeZone('UTC')),
            'security' => (bool) $row['security'],
            'elts' => (bool) $row['elts'],
            'lts' => (bool) $row['lts'],
        ], $rows);
    }

    /**
     * When get.typo3.org last answered, null before its first answer.
     */
    public function lastFetchedOn(): ?\DateTimeImmutable
    {
        $last = $this->getEntityManager()->getConnection()
            ->fetchOne('SELECT MAX(fetched_on) FROM typo3_release');

        return is_string($last)
            ? new \DateTimeImmutable($last, new \DateTimeZone('UTC'))
            : null;
    }

    /**
     * The major versions with releases stored.
     *
     * @return list<string>
     */
    public function majors(): array
    {
        return array_map(
            strval(...),
            $this->getEntityManager()->getConnection()->fetchFirstColumn('SELECT DISTINCT major FROM typo3_release'),
        );
    }

    /**
     * Replaces the releases of a major version by those get.typo3.org listed now: in one transaction, so a page
     * sees the old ones or the new ones. Only call it with an answer: the releases it lacks are deleted.
     *
     * @param list<StoredRelease> $releases
     */
    public function replaceMajor(string $major, array $releases, \DateTimeImmutable $now): void
    {
        $connection = $this->getEntityManager()->getConnection();
        $connection->transactional(static function () use ($connection, $major, $releases, $now): void {
            $connection->delete('typo3_release', ['major' => $major]);
            foreach ($releases as $release) {
                $connection->insert('typo3_release', [
                    'version' => $release['version'],
                    'major' => $major,
                    'released_on' => self::utc($release['date']),
                    'security' => (int) $release['security'],
                    'elts' => (int) $release['elts'],
                    'lts' => (int) $release['lts'],
                    'fetched_on' => self::utc($now),
                ]);
            }
        });
    }

    /**
     * Doctrine keeps the times in UTC, like the server.
     */
    private static function utc(\DateTimeImmutable $time): string
    {
        return $time->setTimezone(new \DateTimeZone('UTC'))->format(self::DATE_FORMAT);
    }
}
