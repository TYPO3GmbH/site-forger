<?php

declare(strict_types=1);

/*
 * This file is part of the package t3g/forger.
 *
 * For the full copyright and license information, please read the
 * LICENSE file that was distributed with this source code.
 */

namespace App\Import;

use App\Repository\Typo3ReleaseRepository;

/**
 * Reads the answers of get.typo3.org, see Typo3ReleaseSync: "/api/v1/major/" lists the major versions with their
 * LTS and the end of their support, "/api/v1/major/{major}/release/" the releases of one.
 *
 * @phpstan-import-type StoredRelease from Typo3ReleaseRepository
 */
final class Typo3ReleaseAnswers
{
    /**
     * A major version whose support ended this long ago gets no new releases. It is asked for once, then no more.
     */
    private const string SETTLED_AFTER = '-1 year';

    /**
     * The major versions to ask for the releases of: those still supported or supported until a year ago, and those
     * without releases stored yet. Each with the minor version of its LTS, null without one.
     *
     * @param list<string> $stored the major versions with releases stored
     *
     * @return list<array{major: string, lts: ?string}>
     */
    public static function dueMajors(mixed $answer, \DateTimeImmutable $now, array $stored): array
    {
        $settled = $now->modify(self::SETTLED_AFTER);
        $due = [];
        foreach (is_array($answer) ? $answer : [] as $major) {
            if (!is_array($major) || !is_numeric($major['version'] ?? null)) {
                continue;
            }
            $version = (string) $major['version'];
            $end = self::date($major['elts_until'] ?? null) ?? self::date($major['maintained_until'] ?? null);
            if (in_array($version, $stored, true) && null !== $end && $end < $settled) {
                continue;
            }
            $due[] = [
                'major' => $version,
                'lts' => is_numeric($major['lts'] ?? null) ? (string) $major['lts'] : null,
            ];
        }

        return $due;
    }

    /**
     * The releases of a major version. Null for an answer that is no list of releases: the stored ones then stay.
     *
     * @param string|null $lts the minor version of the LTS of the major version
     *
     * @return list<StoredRelease>|null
     */
    public static function releases(mixed $answer, string $major, ?string $lts): ?array
    {
        if (!is_array($answer) || [] === $answer || !array_is_list($answer)) {
            return null;
        }
        $releases = [];
        foreach ($answer as $release) {
            $version = is_array($release) ? (string) ($release['version'] ?? '') : '';
            $date = is_array($release) ? self::date($release['date'] ?? null) : null;
            if (!preg_match('/^\d+\.\d+\.\d+$/', $version) || null === $date) {
                continue;
            }
            $releases[] = [
                'version' => $version,
                'major' => $major,
                'date' => $date,
                'security' => 'security' === ($release['type'] ?? null),
                'elts' => true === ($release['elts'] ?? false),
                'lts' => null !== $lts && str_starts_with($version, $lts . '.'),
            ];
        }

        return [] === $releases ? null : $releases;
    }

    private static function date(mixed $value): ?\DateTimeImmutable
    {
        if (!is_string($value) || '' === $value) {
            return null;
        }
        $date = \DateTimeImmutable::createFromFormat(\DateTimeInterface::ATOM, $value);

        return false === $date ? null : $date;
    }
}
