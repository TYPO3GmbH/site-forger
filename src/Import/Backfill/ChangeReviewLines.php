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
use App\Import\ReviewLines;

/**
 * Version 7 of the changes: the lines with those of tests at a part, read from the stored files.
 */
final readonly class ChangeReviewLines extends SchemaStep
{
    public function index(): string
    {
        return Indices::REVIEW;
    }

    public function from(): int
    {
        return 6;
    }

    public function fields(): array
    {
        return ['file_details'];
    }

    public function derive(array $document): array
    {
        $files = array_values(array_filter((array) ($document['file_details'] ?? []), is_array(...)));

        return ['review_lines' => ReviewLines::count($files)];
    }
}
