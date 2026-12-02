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
use App\Enum\StreamBetterEnum;
use App\Enum\StreamCrewEnum;
use App\Enum\StreamFigureEnum;

/**
 * The key figures of the report of a year by its parts, each with its value in the window before. Five a row, as the
 * tiles of the statistics, see ".stat-tiles" of the template bundle.
 */
final readonly class YearTiles
{
    public const string RELEASES = 'releases';
    public const string CHANGES = 'changes';
    public const string REVIEWS = 'reviews';
    public const string LINES = 'lines';
    public const string ISSUES = 'issues';
    public const string PEOPLE = 'people';
    public const string SECURITY = 'security';

    private const string SECURITY_RELEASES = 'Releases with security fixes, ELTS included';

    public function __construct(
        private YearReport $report,
        private YearReport $previous,
    ) {
    }

    /**
     * @return array<string, list<YearTile>> by the part of the page
     */
    public function all(): array
    {
        return [
            self::RELEASES => $this->releases(),
            self::CHANGES => $this->changes(),
            self::LINES => $this->lines(),
            self::REVIEWS => $this->reviews(),
            self::ISSUES => $this->issues(),
            self::PEOPLE => $this->people(),
            self::SECURITY => $this->security(),
        ];
    }

    /**
     * @return list<YearTile>
     */
    private function releases(): array
    {
        $tiles = [$this->tile(
            'Releases',
            'All releases of the TYPO3 Core',
            static fn (YearReport $r): int => $r->releaseCount(),
        )];
        foreach (ReleaseTypeEnum::cases() as $type) {
            $tiles[] = $this->tile(
                $type->label(),
                $type->description(),
                static fn (YearReport $r): int => $r->releaseCount($type),
            );
        }
        $tiles[] = $this->tile(
            'LTS',
            'Releases of a minor version with long-term support, without the ELTS',
            static fn (YearReport $r): int => $r->ltsReleaseCount(),
        );
        $tiles[] = $this->tile(
            'ELTS',
            'Releases of the extended long-term support of TYPO3 GmbH',
            static fn (YearReport $r): int => $r->eltsReleaseCount(),
        );

        return $tiles;
    }

    /**
     * @return list<YearTile>
     */
    private function changes(): array
    {
        return [
            $this->tile(
                'Changes merged',
                'Changes merged into any branch',
                static fn (YearReport $r): int => $r->merged,
                StreamBetterEnum::MORE,
            ),
            $this->tile(
                'Merged into main',
                'Changes merged into the development branch',
                static fn (YearReport $r): int => $r->mergedOnMain(),
                StreamBetterEnum::MORE,
            ),
            $this->typeTile('Features', ReviewTypeEnum::FEATURE->value, StreamBetterEnum::MORE),
            $this->typeTile('Bugfixes', ReviewTypeEnum::BUGFIX->value, StreamBetterEnum::MORE),
            $this->tile(
                'Issues fixed by changes',
                'Forge issues that a merged change names with "Resolves:"',
                static fn (YearReport $r): int => $r->issuesResolvedByChanges,
                StreamBetterEnum::MORE,
            ),
        ];
    }

    /**
     * The code of the changes merged into main: the backports repeat the same lines.
     *
     * @return list<YearTile>
     */
    private function lines(): array
    {
        return [
            $this->tile(
                'Lines added',
                'Lines added by the changes merged into main',
                static fn (YearReport $r): int => $r->linesAdded,
            ),
            $this->tile(
                'Lines removed',
                'Lines removed by the changes merged into main',
                static fn (YearReport $r): int => $r->linesRemoved,
            ),
            $this->tile(
                'Net lines',
                'Lines added less lines removed: how much the code grew',
                static fn (YearReport $r): int => $r->linesAdded - $r->linesRemoved,
            ),
            $this->tile(
                'Files changed',
                'Files the changes merged into main touched, a file once per change',
                static fn (YearReport $r): int => $r->filesChanged,
            ),
            $this->tile(
                'Lines per change',
                'Lines added and removed by a change merged into main, on average',
                static fn (YearReport $r): int => $r->linesPerChange(),
            ),
        ];
    }

    /**
     * @return list<YearTile>
     */
    private function reviews(): array
    {
        $tiles = array_map(
            $this->figureTile(...),
            [
                StreamFigureEnum::NEW_CHANGES,
                StreamFigureEnum::PATCH_SETS,
                StreamFigureEnum::REVIEWS,
                StreamFigureEnum::CHANGES_ABANDONED,
            ],
        );
        $tiles[] = $this->typeTile('Breaking changes', YearReport::BREAKING_TAG);

        return $tiles;
    }

    /**
     * @return list<YearTile>
     */
    private function issues(): array
    {
        return [
            $this->tile('Issues created', 'New issues on Forge', static fn (YearReport $r): int => $r->issuesCreated),
            $this->figureTile(StreamFigureEnum::ISSUES_RESOLVED),
            $this->figureTile(StreamFigureEnum::ISSUES_CLOSED),
            $this->figureTile(StreamFigureEnum::ISSUE_COMMENTS),
            $this->tile(
                'Regressions',
                'New issues marked as a regression',
                static fn (YearReport $r): int => $r->regressions,
            ),
        ];
    }

    /**
     * @return list<YearTile>
     */
    private function people(): array
    {
        return [
            $this->tile(
                'People active',
                'People with activity on Forge or in Gerrit, without the tools',
                static fn (YearReport $r): int => $r->people,
                StreamBetterEnum::MORE,
            ),
            $this->tile(
                'Change authors',
                'Owners of the changes merged',
                static fn (YearReport $r): int => $r->authors,
                StreamBetterEnum::MORE,
            ),
            $this->crewTile('Reviewers', StreamCrewEnum::VOTING),
            $this->crewTile('Mergers', StreamCrewEnum::MERGING),
            $this->tile(
                'New contributors',
                'First issues and first changes of new people',
                static fn (YearReport $r): int => $r->newcomers->count,
                StreamBetterEnum::MORE,
            ),
        ];
    }

    /**
     * @return list<YearTile>
     */
    private function security(): array
    {
        return [
            $this->tile(
                'Advisories',
                'Security advisories of the TYPO3 Core',
                static fn (YearReport $r): int => count($r->advisories),
            ),
            $this->tile('CVEs', 'CVEs that the advisories name', static fn (YearReport $r): int => $r->cveCount()),
            $this->tile(
                'Security changes',
                'Changes "[SECURITY]" merged into any branch',
                static fn (YearReport $r): int => $r->securityChanges,
            ),
            $this->typeTile('Fixes on main', ReviewTypeEnum::SECURITY->value),
            $this->tile(
                'Security releases',
                self::SECURITY_RELEASES,
                static fn (YearReport $r): int => $r->securityReleaseCount(),
            ),
        ];
    }

    private function figureTile(StreamFigureEnum $figure): YearTile
    {
        return $this->tile(
            $figure->label(),
            $figure->description(),
            static fn (YearReport $r): int => $r->figure($figure),
            $figure->better(),
        );
    }

    private function typeTile(
        string $label,
        string $tag,
        StreamBetterEnum $better = StreamBetterEnum::NEITHER,
    ): YearTile {
        return $this->tile(
            $label,
            sprintf('Changes "[%s]" merged into main', $tag),
            static fn (YearReport $r): int => $r->typeOnMain($tag),
            $better,
        );
    }

    private function crewTile(string $label, StreamCrewEnum $crew): YearTile
    {
        return $this->tile(
            $label,
            $crew->description(),
            static fn (YearReport $r): int => $r->crew($crew)?->people() ?? 0,
            StreamBetterEnum::MORE,
        );
    }

    /**
     * @param \Closure(YearReport): int $value
     */
    private function tile(
        string $label,
        string $description,
        \Closure $value,
        StreamBetterEnum $better = StreamBetterEnum::NEITHER,
    ): YearTile {
        return new YearTile($label, $description, $value($this->report), $value($this->previous), $better);
    }
}
