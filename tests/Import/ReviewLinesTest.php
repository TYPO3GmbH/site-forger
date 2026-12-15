<?php

declare(strict_types=1);

/*
 * This file is part of the package t3g/forger.
 *
 * For the full copyright and license information, please read the
 * LICENSE file that was distributed with this source code.
 */

namespace App\Tests\Import;

use App\Import\ReviewLines;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

final class ReviewLinesTest extends TestCase
{
    /**
     * @return iterable<string, array{string}>
     */
    public static function foldersOfTests(): iterable
    {
        yield 'unit test' => ['typo3/sysext/core/Tests/Unit/Cache/CacheManagerTest.php'];
        yield 'fixture' => ['typo3/sysext/core/Tests/Functional/Fixtures/pages.csv'];
        yield 'playwright' => ['Build/tests/playwright/e2e/login.spec.ts'];
        yield 'script' => ['Build/Scripts/test/rstFiles/testValidateRstFiles.sh'];
        yield 'TypeScript' => ['Build/Sources/TypeScript/backend/tests/tree/tree-test.ts'];
        yield 'top folder' => ['tests/Unit/CacheTest.php'];
    }

    #[DataProvider('foldersOfTests')]
    public function testEightLinesOfTestsCountAsOne(string $path): void
    {
        self::assertSame(93, ReviewLines::count([
            self::file('typo3/sysext/core/Classes/Cache.php', 10, 5),
            self::file($path, 600, 20),
        ]));
    }

    /**
     * @return iterable<string, array{string}>
     */
    public static function codeFolders(): iterable
    {
        yield 'class named like a test' => ['typo3/sysext/core/Classes/Testing/TestRunner.php'];
        yield 'folder that ends like one' => ['typo3/sysext/core/Classes/Contests/Contest.php'];
        yield 'documentation' => ['typo3/sysext/core/Documentation/Changelog/14.0/Feature-1-Tests.rst'];
    }

    #[DataProvider('codeFolders')]
    public function testCountsWhatIsNoTestInFull(string $path): void
    {
        self::assertSame(22, ReviewLines::count([self::file('a.php', 1, 1), self::file($path, 15, 5)]));
    }

    public function testAChangeOfTestsOnlyIsNotEmpty(): void
    {
        self::assertSame(1, ReviewLines::count([self::file('Build/tests/a.ts', 1, 0)]));
        // The files of tests count together, each part is not rounded up
        self::assertSame(1, ReviewLines::count([
            self::file('Build/tests/a.ts', 4, 0),
            self::file('Build/tests/b.ts', 2, 2),
        ]));
        self::assertSame(375, ReviewLines::count([self::file('Build/tests/a.ts', 3000, 0)]));
        self::assertSame(0, ReviewLines::count([]));
    }

    /**
     * @return array<string, mixed>
     */
    private static function file(string $path, int $insertions, int $deletions): array
    {
        return ['path' => $path, 'insertions' => $insertions, 'deletions' => $deletions];
    }
}
