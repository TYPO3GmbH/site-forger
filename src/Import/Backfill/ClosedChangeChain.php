<?php

declare(strict_types=1);

/*
 * This file is part of the package t3g/forger.
 *
 * For the full copyright and license information, please read the
 * LICENSE file that was distributed with this source code.
 */

namespace App\Import\Backfill;

use App\Elastic\Indices;
use App\Enum\ReviewStatusEnum;

/**
 * Version 8 of the closed changes: they have no relation chain, so there is nothing to ask Gerrit for. The open
 * changes wait for the import, which loads their chain with the parents.
 */
final readonly class ClosedChangeChain extends SchemaStep
{
    public function index(): string
    {
        return Indices::REVIEW;
    }

    public function from(): int
    {
        return 7;
    }

    public function liftsAll(): bool
    {
        return false;
    }

    public function fields(): array
    {
        return ['reviewstatus'];
    }

    public function outdated(): array
    {
        return ['bool' => ['filter' => [
            parent::outdated(),
            ['terms' => ['reviewstatus' => ReviewStatusEnum::closedValues()]],
        ]]];
    }

    public function derive(array $document): array
    {
        return ['chain' => []];
    }
}
