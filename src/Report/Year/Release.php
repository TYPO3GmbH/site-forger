<?php

declare(strict_types=1);

/*
 * This file is part of the package t3g/forger.
 *
 * For the full copyright and license information, please read the
 * LICENSE file that was distributed with this source code.
 */

namespace App\Report\Year;

use App\Enum\ReleaseTypeEnum;
use App\Repository\Typo3ReleaseRepository;

/**
 * A release of the TYPO3 Core. get.typo3.org tells whether it has security fixes, belongs to the LTS of its major
 * version or to the extended support (ELTS), see App\Import\Typo3ReleaseSync. Without its answer the release
 * changes in Gerrit stand in, see YearAggregations::releases(): they know no LTS and no ELTS.
 *
 * @phpstan-import-type StoredRelease from Typo3ReleaseRepository
 */
final readonly class Release
{
    private const string SUBJECT = '/Release of TYPO3 (?:CMS )?v?(?<version>\d+\.\d+\.\d+)\b/i';
    private const string NOTES_URL = 'https://get.typo3.org/release-notes/%s';

    public function __construct(
        public string $version,
        public \DateTimeImmutable $date,
        public bool $security = false,
        public bool $lts = false,
        public bool $elts = false,
    ) {
    }

    /**
     * A release as App\Repository\Typo3ReleaseRepository keeps it, at its time in the time zone.
     *
     * @param StoredRelease $stored
     */
    public static function fromStored(array $stored, \DateTimeZone $zone): self
    {
        return new self(
            $stored['version'],
            $stored['date']->setTimezone($zone),
            $stored['security'],
            $stored['lts'],
            $stored['elts'],
        );
    }

    /**
     * The release of a release change in Gerrit, null when its subject names no version.
     */
    public static function fromSubject(string $subject, \DateTimeImmutable $date): ?self
    {
        return preg_match(self::SUBJECT, $subject, $match) ? new self($match['version'], $date) : null;
    }

    public function type(): ReleaseTypeEnum
    {
        return ReleaseTypeEnum::of((int) (explode('.', $this->version)[2] ?? 0));
    }

    /**
     * The major version of the release, like "14".
     */
    public function majorVersion(): string
    {
        return explode('.', $this->version)[0];
    }

    /**
     * The minor version of the release, like "14.3".
     */
    public function minorVersion(): string
    {
        return implode('.', array_slice(explode('.', $this->version), 0, 2));
    }

    /**
     * Where the release stands in its year, in percent: 0 on January 1, near 100 on December 31.
     */
    public function positionInYear(): float
    {
        $days = 365 + (int) $this->date->format('L');

        return round((int) $this->date->format('z') / $days * 100, 2);
    }

    public function notesUrl(): string
    {
        return sprintf(self::NOTES_URL, $this->version);
    }

    public function withSecurity(): self
    {
        return new self($this->version, $this->date, true, $this->lts, $this->elts);
    }
}
