<?php

declare(strict_types=1);

/*
 * This file is part of the package t3g/forger.
 *
 * For the full copyright and license information, please read the
 * LICENSE file that was distributed with this source code.
 */

namespace App\Tests\Import;

use App\Import\Typo3ReleaseAnswers;
use PHPUnit\Framework\TestCase;

final class Typo3ReleaseAnswersTest extends TestCase
{
    public function testTheMajorVersionsStillSupportedAndThoseNotStoredYetAreDue(): void
    {
        $answer = [
            ['version' => 14.0, 'lts' => 14.3, 'elts_until' => '2032-06-30T00:00:00+02:00'],
            ['version' => 10.0, 'lts' => 10.4, 'elts_until' => '2026-04-30T00:00:00+02:00'],
            ['version' => 9.0, 'lts' => 9.5, 'elts_until' => '2025-09-30T00:00:00+02:00'],
            ['version' => 6.2, 'lts' => 6.2, 'elts_until' => '2021-03-31T00:00:00+02:00'],
            ['version' => 4.7, 'maintained_until' => '2012-11-27T00:00:00+01:00'],
            ['title' => 'no version'],
        ];
        $now = new \DateTimeImmutable('2026-11-30 12:00');

        $due = Typo3ReleaseAnswers::dueMajors($answer, $now, ['14', '10', '9', '6.2']);

        // 9 ended over a year ago and is stored, 4.7 is not stored yet
        self::assertSame([
            ['major' => '14', 'lts' => '14.3'],
            ['major' => '10', 'lts' => '10.4'],
            ['major' => '4.7', 'lts' => null],
        ], $due);
        self::assertSame([], Typo3ReleaseAnswers::dueMajors('Bad Gateway', $now, []));
    }

    public function testTheReleasesKnowTheirLtsTheirExtendedSupportAndTheirSecurityFixes(): void
    {
        $answer = [
            ['version' => '14.3.12', 'date' => '2026-11-17T10:55:22+01:00', 'type' => 'security', 'elts' => false],
            ['version' => '14.2.0', 'date' => '2026-03-31T09:00:00+02:00', 'type' => 'regular', 'elts' => false],
            ['version' => 'nightly', 'date' => '2026-03-31T09:00:00+02:00', 'type' => 'regular'],
            ['version' => '14.1.1', 'date' => 'soon'],
        ];

        $releases = Typo3ReleaseAnswers::releases($answer, '14', '14.3');

        self::assertNotNull($releases);
        self::assertSame(['14.3.12', '14.2.0'], array_column($releases, 'version'));
        self::assertSame([true, false], array_column($releases, 'security'));
        self::assertSame([true, false], array_column($releases, 'lts'));
        self::assertSame([false, false], array_column($releases, 'elts'));
        $utc = $releases[0]['date']->setTimezone(new \DateTimeZone('UTC'));
        self::assertSame('2026-11-17T09:55:22+00:00', $utc->format('c'));
    }

    public function testAReleaseOfTheExtendedSupport(): void
    {
        $releases = Typo3ReleaseAnswers::releases(
            [['version' => '12.4.46', 'date' => '2026-05-12T10:00:00+02:00', 'type' => 'security', 'elts' => true]],
            '12',
            '12.4',
        );

        $withoutDate = array_map(
            static fn (array $release): array => array_diff_key($release, ['date' => true]),
            $releases ?? [],
        );
        self::assertSame(
            [['version' => '12.4.46', 'major' => '12', 'security' => true, 'elts' => true, 'lts' => true]],
            $withoutDate,
        );
    }

    /**
     * The stored releases stay: an answer that lists none replaces nothing.
     */
    public function testAnAnswerWithoutReleasesReplacesNothing(): void
    {
        self::assertNull(Typo3ReleaseAnswers::releases([], '14', '14.3'));
        self::assertNull(Typo3ReleaseAnswers::releases(['error' => 'Not found'], '14', '14.3'));
        self::assertNull(Typo3ReleaseAnswers::releases('<html>', '14', '14.3'));
        self::assertNull(Typo3ReleaseAnswers::releases([['version' => 'nightly']], '14', '14.3'));
    }
}
