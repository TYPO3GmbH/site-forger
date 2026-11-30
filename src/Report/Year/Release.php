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

/**
 * A release of the TYPO3 Core: the change "[RELEASE] Release of TYPO3 14.3.2" merged in Gerrit. A release has
 * security fixes when a "[SECURITY]" change was merged into its branch on the same day.
 */
final readonly class Release
{
    /**
     * The minor versions with long-term support. Neither the version number nor the release commit tells it. Add
     * the LTS of a new major when its roadmap names it.
     */
    public const array LTS_VERSIONS = ['4.5', '6.2', '7.6', '8.7', '9.5', '10.4', '11.5', '12.4', '13.4', '14.3'];

    private const string SUBJECT = '/Release of TYPO3 (?:CMS )?v?(?<major>\d+)\.(?<minor>\d+)\.(?<patch>\d+)\b/i';

    public function __construct(
        public string $version,
        public ReleaseTypeEnum $type,
        public string $branch,
        public \DateTimeImmutable $date,
        public int $change,
        public bool $security = false,
    ) {
    }

    /**
     * The release of a change, null when its subject names no version.
     */
    public static function fromSubject(
        string $subject,
        string $branch,
        \DateTimeImmutable $date,
        int $change,
    ): ?self {
        if (!preg_match(self::SUBJECT, $subject, $match)) {
            return null;
        }
        $type = ReleaseTypeEnum::of((int) $match['patch']);
        $version = sprintf('%d.%d.%d', $match['major'], $match['minor'], $match['patch']);

        return new self($version, $type, $branch, $date, $change);
    }

    /**
     * The minor version of the release, like "14.3".
     */
    public function minorVersion(): string
    {
        return implode('.', array_slice(explode('.', $this->version), 0, 2));
    }

    /**
     * Whether the minor version of the release has long-term support: 14.3.0 and 14.3.5 do, 14.2.0 does not.
     */
    public function isLts(): bool
    {
        return in_array($this->minorVersion(), self::LTS_VERSIONS, true);
    }

    /**
     * Where the release stands in its year, in percent: 0 on January 1, near 100 on December 31.
     */
    public function positionInYear(): float
    {
        $days = 365 + (int) $this->date->format('L');

        return round((int) $this->date->format('z') / $days * 100, 2);
    }

    public function withSecurity(): self
    {
        return new self($this->version, $this->type, $this->branch, $this->date, $this->change, true);
    }
}
