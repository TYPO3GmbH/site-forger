<?php

declare(strict_types=1);

/*
 * This file is part of the package t3g/forger.
 *
 * For the full copyright and license information, please read the
 * LICENSE file that was distributed with this source code.
 */

namespace App\Report\Year;

/**
 * A security advisory of the TYPO3 Core, like "TYPO3-CORE-SA-2026-001": the "[SECURITY]" changes with its id in the
 * trailer "Security-Bulletin". Their trailers "Security-References" name the CVEs.
 */
final readonly class SecurityAdvisory
{
    private const string URL = 'https://typo3.org/security/advisory/%s';

    /**
     * @param string             $title    the subject of its first change, without the tag
     * @param list<string>       $cves     in the order of their numbers
     * @param list<string>       $branches the branches of its changes, "main" first, then the newest version
     * @param \DateTimeImmutable $date     when its first change was merged
     */
    public function __construct(
        public string $id,
        public string $title,
        public array $cves,
        public array $branches,
        public \DateTimeImmutable $date,
        public int $changes,
    ) {
    }

    public function url(): string
    {
        return sprintf(self::URL, strtolower($this->id));
    }
}
