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
use App\Enum\ReviewTypeEnum;
use App\Enum\StreamCrewEnum;
use App\Enum\StreamFigureEnum;
use App\Search\StreamWindow;
use App\Search\YearReportQuery;
use App\Stream\StreamCrew;
use App\Stream\StreamNewcomers;

/**
 * The TYPO3 Core in a year, or in the part of the current year so far: the releases, the changes merged, the issues,
 * the people and the security advisories. See YearReports.
 */
final readonly class YearReport
{
    /**
     * The tag of a breaking change in the subject, "[!!!][FEATURE] ...".
     */
    public const string BREAKING_TAG = '!!!';

    /**
     * The job asks get.typo3.org every hour: an answer older than this says that it did not answer since.
     */
    private const string RELEASES_OUTDATED_AFTER = '-3 hours';

    /**
     * @param list<Release>           $releases          the oldest first
     * @param list<SecurityAdvisory>  $advisories        the oldest first
     * @param array<string, int>      $branches          the changes merged by branch, see YearAggregations::byBranch()
     * @param array<string, int>      $types             the changes merged by the tags of their subject
     * @param array<string, int>      $typesOnMain       the same of the changes merged into main
     * @param array<string, int>      $trackers          the issues created by their tracker, the most first
     * @param array<string, int>      $figures           the key figures by the value of StreamFigureEnum
     * @param list<StreamCrew>        $crews             in the order of StreamCrewEnum
     * @param list<int>               $changesByMonth    the changes merged in each month, January first
     * @param list<int>               $issuesByMonth     the issues created in each month, January first
     * @param \DateTimeImmutable|null $releasesCheckedOn when get.typo3.org last answered, null when it never did:
     *                                                   then the releases are those of the release changes in Gerrit
     */
    public function __construct(
        public StreamWindow $window,
        public array $releases,
        public array $advisories,
        public int $securityChanges,
        public int $merged,
        public array $branches,
        public array $types,
        public array $typesOnMain,
        public int $linesAdded,
        public int $linesRemoved,
        public int $filesChanged,
        public int $authors,
        public int $issuesResolvedByChanges,
        public int $issuesCreated,
        public array $trackers,
        public int $regressions,
        public array $figures,
        public int $people,
        public array $crews,
        public StreamNewcomers $newcomers,
        public array $changesByMonth = [],
        public array $issuesByMonth = [],
        public ?\DateTimeImmutable $releasesCheckedOn = null,
    ) {
    }

    /**
     * The months of the window begun: twelve for a year that ended.
     */
    public function monthsSoFar(): int
    {
        return $this->window->isOpen ? (int) $this->window->last()->format('n') : 12;
    }

    /**
     * Whether get.typo3.org has not answered for some hours: the releases are those of its last answer.
     */
    public function areReleasesOutdated(\DateTimeImmutable $now): bool
    {
        return null !== $this->releasesCheckedOn
            && $this->releasesCheckedOn < $now->modify(self::RELEASES_OUTDATED_AFTER);
    }

    /**
     * The releases by their minor version, the newest version first, each the oldest release first.
     *
     * @return array<string, list<Release>>
     */
    public function releasesByVersion(): array
    {
        $byVersion = [];
        foreach ($this->releases as $release) {
            $byVersion[$release->minorVersion()][] = $release;
        }
        uksort($byVersion, static fn (int|string $a, int|string $b): int => version_compare((string) $b, (string) $a));

        return $byVersion;
    }

    /**
     * Whether the minor version has long-term support, by its releases.
     */
    public function isLtsVersion(string $minorVersion): bool
    {
        foreach ($this->releases as $release) {
            if ($release->lts && $release->minorVersion() === $minorVersion) {
                return true;
            }
        }

        return false;
    }

    public function releaseCount(?ReleaseTypeEnum $type = null): int
    {
        return $this->countReleases(static fn (Release $release): bool => null === $type || $release->type() === $type);
    }

    /**
     * The releases of minor versions with long-term support of the community: those of the ELTS count apart.
     */
    public function ltsReleaseCount(): int
    {
        return $this->countReleases(static fn (Release $release): bool => $release->lts && !$release->elts);
    }

    /**
     * The releases of the extended support, ELTS.
     */
    public function eltsReleaseCount(): int
    {
        return $this->countReleases(static fn (Release $release): bool => $release->elts);
    }

    public function securityReleaseCount(): int
    {
        return $this->countReleases(static fn (Release $release): bool => $release->security);
    }

    /**
     * @param \Closure(Release): bool $matches
     */
    private function countReleases(\Closure $matches): int
    {
        return count(array_filter($this->releases, $matches));
    }

    /**
     * The CVEs of all advisories, each once.
     */
    public function cveCount(): int
    {
        $cves = array_merge(...array_map(
            static fn (SecurityAdvisory $advisory): array => $advisory->cves,
            $this->advisories,
        ));

        return count(array_unique($cves));
    }

    public function mergedOnMain(): int
    {
        return array_sum(array_intersect_key($this->branches, array_flip(YearReportQuery::MAIN_BRANCHES)));
    }

    /**
     * The changes merged into the branches of the versions: the backports.
     */
    public function backports(): int
    {
        return $this->merged - $this->mergedOnMain();
    }

    /**
     * The changes merged by their type, and the breaking ones: on main, as backports and all of them.
     *
     * @return list<array{label: string, tag: string, main: int, backports: int, total: int}>
     */
    public function typeRows(): array
    {
        $labels = [];
        foreach (ReviewTypeEnum::cases() as $type) {
            $labels[$type->value] = $type->label();
        }
        $labels[self::BREAKING_TAG] = 'Breaking';

        $rows = [];
        foreach ($labels as $tag => $label) {
            $total = $this->types[$tag] ?? 0;
            $main = $this->typesOnMain[$tag] ?? 0;
            $rows[] = [
                'label' => $label,
                'tag' => (string) $tag,
                'main' => $main,
                'backports' => $total - $main,
                'total' => $total,
            ];
        }

        return $rows;
    }

    /**
     * The lines added and removed by a change merged into main, on average.
     */
    public function linesPerChange(): int
    {
        $changes = $this->mergedOnMain();

        return 0 === $changes ? 0 : (int) round(($this->linesAdded + $this->linesRemoved) / $changes);
    }

    public function typeOnMain(string $tag): int
    {
        return $this->typesOnMain[$tag] ?? 0;
    }

    public function figure(StreamFigureEnum $figure): int
    {
        return $this->figures[$figure->value] ?? 0;
    }

    public function crew(StreamCrewEnum $crew): ?StreamCrew
    {
        foreach ($this->crews as $each) {
            if ($each->crew === $crew) {
                return $each;
            }
        }

        return null;
    }
}
