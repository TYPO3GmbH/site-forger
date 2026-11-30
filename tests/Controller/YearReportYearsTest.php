<?php

declare(strict_types=1);

/*
 * This file is part of the package t3g/forger.
 *
 * For the full copyright and license information, please read the
 * LICENSE file that was distributed with this source code.
 */

namespace App\Tests\Controller;

use App\Controller\YearReportController;
use PHPUnit\Framework\TestCase;

final class YearReportYearsTest extends TestCase
{
    public function testTheLastFiveYearsWhileOneOfThemIsPicked(): void
    {
        self::assertSame(
            ['shown' => [2026, 2025, 2024, 2023, 2022], 'older' => 2021, 'newer' => null],
            YearReportController::years(2023, 2026),
        );
    }

    public function testAnOlderYearStandsInTheMiddleOfItsYears(): void
    {
        self::assertSame(
            ['shown' => [2017, 2016, 2015, 2014, 2013], 'older' => 2012, 'newer' => 2018],
            YearReportController::years(2015, 2026),
        );
    }

    public function testTheYearsEndWithTheFirstYear(): void
    {
        self::assertSame(
            ['shown' => [2006, 2005, 2004], 'older' => null, 'newer' => 2007],
            YearReportController::years(2004, 2026),
        );
    }
}
