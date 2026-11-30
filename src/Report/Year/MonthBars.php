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
 * The bars of a chart of the twelve months of a year beside those of the year before, see
 * templates/management/year.html.twig. A month still to come has no bar of the year.
 */
final readonly class MonthBars
{
    private const array MONTHS = ['Jan', 'Feb', 'Mar', 'Apr', 'May', 'Jun', 'Jul', 'Aug', 'Sep', 'Oct', 'Nov', 'Dec'];

    /**
     * @param list<int> $values      January first
     * @param list<int> $previous    the same months of the year before
     * @param int       $monthsSoFar the months of the year begun
     */
    public function __construct(
        public array $values,
        public array $previous,
        public int $monthsSoFar = 12,
    ) {
    }

    public static function changes(YearReport $report, YearReport $previous): self
    {
        return new self($report->changesByMonth, $previous->changesByMonth, $report->monthsSoFar());
    }

    public static function issues(YearReport $report, YearReport $previous): self
    {
        return new self($report->issuesByMonth, $previous->issuesByMonth, $report->monthsSoFar());
    }

    public function maximum(): int
    {
        return max([1, ...$this->values, ...$this->previous]);
    }

    /**
     * Each month with its name, its counts and the heights of its bars in percent of the highest.
     *
     * @return list<array{month: string, value: ?int, previous: int, height: float, previousHeight: float}>
     */
    public function months(): array
    {
        $maximum = $this->maximum();
        $months = [];
        foreach (self::MONTHS as $index => $month) {
            $value = $index < $this->monthsSoFar ? $this->values[$index] ?? 0 : null;
            $previous = $this->previous[$index] ?? 0;
            $months[] = [
                'month' => $month,
                'value' => $value,
                'previous' => $previous,
                'height' => round(($value ?? 0) / $maximum * 100, 1),
                'previousHeight' => round($previous / $maximum * 100, 1),
            ];
        }

        return $months;
    }
}
