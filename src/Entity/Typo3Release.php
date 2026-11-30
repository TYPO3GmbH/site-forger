<?php

declare(strict_types=1);

/*
 * This file is part of the package t3g/forger.
 *
 * For the full copyright and license information, please read the
 * LICENSE file that was distributed with this source code.
 */

namespace App\Entity;

use App\Repository\Typo3ReleaseRepository;
use Doctrine\DBAL\Types\Types;
use Doctrine\ORM\Mapping as ORM;

/**
 * A release of the TYPO3 Core as get.typo3.org lists it, see App\Import\Typo3ReleaseSync. MySQL keeps them, so
 * every release of Forger has them, and a page shows them while get.typo3.org does not answer.
 */
#[ORM\Entity(repositoryClass: Typo3ReleaseRepository::class)]
#[ORM\Table(name: 'typo3_release')]
#[ORM\Index(name: 'typo3_release_released_on', columns: ['released_on'])]
#[ORM\Index(name: 'typo3_release_major', columns: ['major'])]
class Typo3Release
{
    public function __construct(
        /** Like "14.3.2" */
        #[ORM\Id]
        #[ORM\Column(type: Types::STRING, length: 20)]
        private string $version,
        /** The major version as get.typo3.org names it, like "14" or "6.2" */
        #[ORM\Column(type: Types::STRING, length: 10)]
        private string $major,
        #[ORM\Column(type: Types::DATETIME_IMMUTABLE)]
        private \DateTimeImmutable $releasedOn,
        /** Of the type "security" on get.typo3.org */
        #[ORM\Column(type: Types::BOOLEAN)]
        private bool $security,
        /** Of the extended long-term support, for customers of TYPO3 GmbH */
        #[ORM\Column(type: Types::BOOLEAN)]
        private bool $elts,
        /** Of the minor version with long-term support of its major */
        #[ORM\Column(type: Types::BOOLEAN)]
        private bool $lts,
        /** When get.typo3.org last listed it */
        #[ORM\Column(type: Types::DATETIME_IMMUTABLE)]
        private \DateTimeImmutable $fetchedOn,
    ) {
    }

    public function getVersion(): string
    {
        return $this->version;
    }

    public function getMajor(): string
    {
        return $this->major;
    }

    public function getReleasedOn(): \DateTimeImmutable
    {
        return $this->releasedOn;
    }

    public function isSecurity(): bool
    {
        return $this->security;
    }

    public function isElts(): bool
    {
        return $this->elts;
    }

    public function isLts(): bool
    {
        return $this->lts;
    }

    public function getFetchedOn(): \DateTimeImmutable
    {
        return $this->fetchedOn;
    }
}
