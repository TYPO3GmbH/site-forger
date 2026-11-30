<?php

declare(strict_types=1);

/*
 * This file is part of the package t3g/forger.
 *
 * For the full copyright and license information, please read the
 * LICENSE file that was distributed with this source code.
 */

namespace App\Import;

use App\CommandRun\CommandRunRecorder;
use App\Http\ApiClient;
use App\Http\ApiFailure;
use App\Repository\Typo3ReleaseRepository;

/**
 * Takes the releases of the TYPO3 Core over from get.typo3.org, in the job "Update releases". It replaces the
 * releases of a major version only with an answer: while get.typo3.org does not answer, the stored ones stay and
 * the pages show them. See Typo3ReleaseAnswers.
 */
final readonly class Typo3ReleaseSync
{
    public const string STEP = 'Load the releases from get.typo3.org';

    public function __construct(
        private ApiClient $getTypo3,
        private Typo3ReleaseRepository $releases,
        private CommandRunRecorder $recorder,
    ) {
    }

    /**
     * @return array{majors: int, releases: int, failed: int}
     */
    public function sync(\DateTimeImmutable $now): array
    {
        $this->recorder->progress(self::STEP);
        $majors = Typo3ReleaseAnswers::dueMajors(
            $this->getTypo3->get('api/v1/major/'),
            $now,
            $this->releases->majors(),
        );
        $written = 0;
        $failed = 0;
        foreach ($majors as $position => $major) {
            $this->recorder->progress(self::STEP, $position + 1, count($majors));
            try {
                $answer = $this->getTypo3->get(sprintf('api/v1/major/%s/release/', $major['major']));
            } catch (ApiFailure $failure) {
                $this->recorder->warning(sprintf('Major version %s: %s', $major['major'], $failure->getMessage()));
                ++$failed;
                continue;
            }
            $releases = Typo3ReleaseAnswers::releases($answer, $major['major'], $major['lts']);
            if (null === $releases) {
                $this->recorder->warning(sprintf('Major version %s: no releases in the answer', $major['major']));
                ++$failed;
                continue;
            }
            $this->releases->replaceMajor($major['major'], $releases, $now);
            $this->recorder->document(count($releases));
            $written += count($releases);
        }

        return ['majors' => count($majors), 'releases' => $written, 'failed' => $failed];
    }
}
