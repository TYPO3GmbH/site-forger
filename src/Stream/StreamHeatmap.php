<?php

declare(strict_types=1);

/*
 * This file is part of the package t3g/forger.
 *
 * For the full copyright and license information, please read the
 * LICENSE file that was distributed with this source code.
 */

namespace App\Stream;

/**
 * The events of the window per weekday and hour, in the time zone of the reader: when people are active.
 */
final readonly class StreamHeatmap
{
    public const array WEEKDAYS = [1 => 'Mon', 2 => 'Tue', 3 => 'Wed', 4 => 'Thu', 5 => 'Fri', 6 => 'Sat', 7 => 'Sun'];

    /**
     * @param array<int, array<int, int>> $counts by weekday (1 for Monday) and hour (0 to 23)
     */
    public function __construct(
        public array $counts,
    ) {
    }

    /**
     * @param array<int|string, int> $buckets by the key of StreamInsightsQuery::WEEK_HOURS, like 314
     */
    public static function fromBuckets(array $buckets): self
    {
        $counts = [];
        foreach (array_keys(self::WEEKDAYS) as $weekday) {
            $counts[$weekday] = array_fill(0, 24, 0);
        }
        foreach ($buckets as $key => $count) {
            $weekday = intdiv((int) $key, 100);
            $hour = (int) $key % 100;
            if (isset($counts[$weekday][$hour])) {
                $counts[$weekday][$hour] = $count;
            }
        }

        return new self($counts);
    }

    /**
     * The steps of the ramp above "none": "--stream-heat-1" to "--stream-heat-7" of assets/css/module/_stream.scss,
     * as assets/ts/activity/heatmap.ts takes them.
     */
    public const int LEVELS = 7;

    public function count(int $weekday, int $hour): int
    {
        return $this->counts[$weekday][$hour] ?? 0;
    }

    public function maximum(): int
    {
        return max([0, ...array_merge(...array_values($this->counts))]);
    }

    /**
     * The step of the ramp of a count, 0 for none, see LEVELS.
     */
    public function level(int $count): int
    {
        $maximum = $this->maximum();
        if (0 === $count || 0 === $maximum) {
            return 0;
        }

        return max(1, min(self::LEVELS, (int) ceil($count / $maximum * self::LEVELS)));
    }

    /**
     * The weekday and the hour with the most events, null without any.
     *
     * @return array{weekday: string, hour: int}|null
     */
    public function busiest(): ?array
    {
        $busiest = null;
        $most = 0;
        foreach ($this->counts as $weekday => $hours) {
            foreach ($hours as $hour => $count) {
                if ($count > $most) {
                    $most = $count;
                    $busiest = ['weekday' => self::WEEKDAYS[$weekday] ?? '', 'hour' => $hour];
                }
            }
        }

        return $busiest;
    }

    /**
     * The part of the events on Saturday and Sunday, in percent.
     */
    public function weekendShare(): int
    {
        $total = array_sum(array_map(array_sum(...), $this->counts));
        if (0 === $total) {
            return 0;
        }
        $weekend = array_sum($this->counts[6] ?? []) + array_sum($this->counts[7] ?? []);

        return (int) round($weekend / $total * 100);
    }
}
