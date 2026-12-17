<?php

declare(strict_types=1);

/*
 * This file is part of the package t3g/forger.
 *
 * For the full copyright and license information, please read the
 * LICENSE file that was distributed with this source code.
 */

namespace App\Import;

/**
 * The lines of a change by the work they give a reviewer: those added and removed, with the lines of tests at a part
 * of their number, as they are quicker to review.
 */
final class ReviewLines
{
    /**
     * So many lines of tests count as one line.
     */
    public const int TEST_LINES_PER_LINE = 8;

    /**
     * Every folder of tests in the TYPO3 core, like "typo3/sysext/core/Tests/", "Build/tests/" and
     * "Build/Scripts/test/". Their fixtures are in there, too.
     */
    private const string TEST_FOLDER = '~(^|/)tests?/~i';

    /**
     * @param list<array<string, mixed>> $files the files of GerritChangeImporter::fileDetails()
     */
    public static function count(array $files): int
    {
        $code = 0;
        $tests = 0;
        foreach ($files as $file) {
            $lines = (int) ($file['insertions'] ?? 0) + (int) ($file['deletions'] ?? 0);
            if (self::isTest((string) ($file['path'] ?? ''))) {
                $tests += $lines;
            } else {
                $code += $lines;
            }
        }

        return $code + (int) ceil($tests / self::TEST_LINES_PER_LINE);
    }

    /**
     * Whether the file lies in a folder of tests. The change page hides these files until asked.
     */
    public static function isTest(string $path): bool
    {
        return 1 === preg_match(self::TEST_FOLDER, $path);
    }
}
