<?php

declare(strict_types=1);

/*
 * This file is part of the package t3g/forger.
 *
 * For the full copyright and license information, please read the
 * LICENSE file that was distributed with this source code.
 */

namespace App\Command;

use App\CommandRun\CommandRunRecorder;
use App\Elastic\IndexSetup;
use App\Http\ApiRequests;
use App\Import\ImportRun;
use App\Import\Typo3ReleaseSync;
use Symfony\Component\Console\Attribute\AsCommand;
use Symfony\Component\Console\Input\InputInterface;
use Symfony\Component\Lock\LockFactory;

#[AsCommand(name: 'app:import:releases', description: 'Takes the releases of the TYPO3 Core over from get.typo3.org')]
final class ImportReleasesCommand extends ImportJobCommand
{
    public const string LOCK = 'releases';

    public function __construct(
        private readonly Typo3ReleaseSync $sync,
        IndexSetup $indexSetup,
        CommandRunRecorder $recorder,
        ApiRequests $apiRequests,
        LockFactory $lockFactory,
    ) {
        parent::__construct($indexSetup, $recorder, $apiRequests, $lockFactory);
    }

    protected function lockName(): string
    {
        return self::LOCK;
    }

    protected function import(InputInterface $input, ImportRun $run): void
    {
        $result = $this->sync->sync(new \DateTimeImmutable());
        $run->writeln(sprintf(
            '%d releases of %d major versions, %d major versions without an answer',
            $result['releases'],
            $result['majors'],
            $result['failed'],
        ));
    }
}
