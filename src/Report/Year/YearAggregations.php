<?php

declare(strict_types=1);

/*
 * This file is part of the package t3g/forger.
 *
 * For the full copyright and license information, please read the
 * LICENSE file that was distributed with this source code.
 */

namespace App\Report\Year;

use App\Document\Change;
use App\Document\CommitMessage;
use App\Document\ReviewSubject;
use App\Search\YearReportQuery;

/**
 * Reads the answers to the requests of YearReportQuery: the releases and the security advisories of the changes.
 */
final class YearAggregations
{
    private const string BULLETIN = 'Security-Bulletin';
    private const string REFERENCES = 'Security-References';
    private const string CVE = '/\bCVE-\d{4}-\d+\b/i';
    private const string DATE_FORMAT = 'Y/m/d H:i:s';

    /**
     * The releases of the release changes, the oldest first. A release has security fixes when a security change
     * was merged into its branch on the same day, in the time zone.
     *
     * @param iterable<Change> $releaseChanges
     * @param iterable<Change> $securityChanges
     *
     * @return list<Release>
     */
    public static function releases(
        iterable $releaseChanges,
        iterable $securityChanges,
        \DateTimeZone $zone,
    ): array {
        $securityDays = [];
        foreach ($securityChanges as $change) {
            $securityDays[self::dayKey($change, $zone)] = true;
        }

        $releases = [];
        foreach ($releaseChanges as $change) {
            $date = self::date($change, $zone);
            $release = null === $date ? null : Release::fromSubject(
                $change->subject,
                (string) $change->branch,
                $date,
                $change->id,
            );
            if (null === $release) {
                continue;
            }
            $releases[] = isset($securityDays[self::dayKey($change, $zone)]) ? $release->withSecurity() : $release;
        }

        return $releases;
    }

    /**
     * The advisories the trailers "Security-Bulletin" of the security changes name, the oldest first. A change
     * without the trailer belongs to no advisory.
     *
     * @param iterable<Change> $securityChanges
     *
     * @return list<SecurityAdvisory>
     */
    public static function advisories(iterable $securityChanges, \DateTimeZone $zone): array
    {
        $groups = [];
        foreach ($securityChanges as $change) {
            $date = self::date($change, $zone);
            if (null === $date) {
                continue;
            }
            $trailers = CommitMessage::trailers($change->commitMessage);
            foreach (self::bulletins($trailers) as $id) {
                $groups[$id][] = ['change' => $change, 'date' => $date, 'cves' => self::cves($trailers)];
            }
        }

        $advisories = [];
        foreach ($groups as $id => $group) {
            $first = $group[0];
            $cves = array_values(array_unique(array_merge(...array_column($group, 'cves'))));
            natsort($cves);
            $branches = array_map(static fn (array $entry): string => (string) $entry['change']->branch, $group);
            $advisories[] = new SecurityAdvisory(
                $id,
                ReviewSubject::title($first['change']->subject),
                array_values($cves),
                self::sortedBranches(array_values(array_unique($branches))),
                $first['date'],
                count($group),
            );
        }
        usort(
            $advisories,
            static fn (SecurityAdvisory $a, SecurityAdvisory $b): int => [$a->date, $a->id] <=> [$b->date, $b->id],
        );

        return $advisories;
    }

    /**
     * The changes of each branch, "main" first, then the newest version, then names that are no version.
     *
     * @param array<string, int> $counts by the name of the branch
     *
     * @return array<string, int>
     */
    public static function byBranch(array $counts): array
    {
        $sorted = [];
        foreach (self::sortedBranches(array_map('strval', array_keys($counts))) as $branch) {
            $sorted[$branch] = $counts[$branch];
        }

        return $sorted;
    }

    /**
     * @param list<string> $branches
     *
     * @return list<string>
     */
    public static function sortedBranches(array $branches): array
    {
        usort($branches, static function (string $a, string $b): int {
            $rank = static fn (string $branch): int => match (true) {
                in_array($branch, YearReportQuery::MAIN_BRANCHES, true) => 0,
                1 === preg_match('/^\d/', $branch) => 1,
                default => 2,
            };

            $byRank = $rank($a) <=> $rank($b);

            return 0 !== $byRank ? $byRank : version_compare($b, $a);
        });

        return $branches;
    }

    /**
     * @param list<array{key: string, value: string}> $trailers
     *
     * @return list<string>
     */
    private static function bulletins(array $trailers): array
    {
        $ids = [];
        foreach (self::values($trailers, self::BULLETIN) as $value) {
            foreach (preg_split('/[\s,]+/', $value, -1, PREG_SPLIT_NO_EMPTY) ?: [] as $id) {
                $ids[] = strtoupper($id);
            }
        }

        return array_values(array_unique($ids));
    }

    /**
     * @param list<array{key: string, value: string}> $trailers
     *
     * @return list<string>
     */
    private static function cves(array $trailers): array
    {
        $cves = [];
        foreach (self::values($trailers, self::REFERENCES) as $value) {
            preg_match_all(self::CVE, $value, $matches);
            array_push($cves, ...array_map(strtoupper(...), $matches[0]));
        }

        return $cves;
    }

    /**
     * @param list<array{key: string, value: string}> $trailers
     *
     * @return list<string>
     */
    private static function values(array $trailers, string $key): array
    {
        $values = [];
        foreach ($trailers as $trailer) {
            if (0 === strcasecmp($trailer['key'], $key)) {
                $values[] = $trailer['value'];
            }
        }

        return $values;
    }

    /**
     * When the change was merged, in the time zone. The index keeps the times in UTC.
     */
    private static function date(Change $change, \DateTimeZone $zone): ?\DateTimeImmutable
    {
        $utc = new \DateTimeZone('UTC');
        $date = \DateTimeImmutable::createFromFormat(self::DATE_FORMAT, (string) $change->closedOn, $utc);

        return false === $date ? null : $date->setTimezone($zone);
    }

    private static function dayKey(Change $change, \DateTimeZone $zone): string
    {
        return $change->branch . '@' . self::date($change, $zone)?->format('Y-m-d');
    }
}
