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
 * The releases of a TYPO3 version in a year, like those of TYPO3 14: a card of the year in review.
 */
final readonly class ReleaseMajor
{
    /**
     * @param list<Release> $releases the oldest first
     */
    public function __construct(
        public string $major,
        public array $releases,
    ) {
    }

    /**
     * The releases by their minor version, the newest version first, each the oldest release first.
     *
     * @return array<string, list<Release>>
     */
    public function minorVersions(): array
    {
        $byVersion = [];
        foreach ($this->releases as $release) {
            $byVersion[$release->minorVersion()][] = $release;
        }
        uksort($byVersion, static fn (int|string $a, int|string $b): int => version_compare((string) $b, (string) $a));

        return $byVersion;
    }

    /**
     * The minor version with long-term support, null when no release of the year has it.
     */
    public function ltsVersion(): ?string
    {
        foreach ($this->releases as $release) {
            if ($release->lts) {
                return $release->minorVersion();
            }
        }

        return null;
    }

    public function latest(): ?Release
    {
        return [] === $this->releases ? null : $this->releases[array_key_last($this->releases)];
    }

    public function securityCount(): int
    {
        return count(array_filter($this->releases, static fn (Release $release): bool => $release->security));
    }

    public function eltsCount(): int
    {
        return count(array_filter($this->releases, static fn (Release $release): bool => $release->elts));
    }

    /**
     * Whether all its releases of the year are of the extended support: the community supports it no more.
     */
    public function isEltsOnly(): bool
    {
        return $this->eltsCount() === count($this->releases);
    }
}
