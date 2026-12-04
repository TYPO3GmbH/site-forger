<?php

declare(strict_types=1);

/*
 * This file is part of the package t3g/forger.
 *
 * For the full copyright and license information, please read the
 * LICENSE file that was distributed with this source code.
 */

namespace App\Enum;

/**
 * What a sprint board shows: issues of Forge in the columns of their state, open changes of Gerrit in the columns
 * of the votes they still need, or the issues and changes people pinned to it, in the order of their priority. The
 * value goes to the database and to the address of a new board.
 */
enum BoardTypeEnum: string
{
    case ISSUES = 'issues';
    case REVIEWS = 'reviews';
    case PINNED = 'pinned';

    /**
     * The views a board of issues may open with, see SprintBoard::$firstView.
     *
     * @return list<self>
     */
    public static function views(): array
    {
        return [self::ISSUES, self::REVIEWS];
    }

    public function label(): string
    {
        return match ($this) {
            self::ISSUES => 'Issues',
            self::REVIEWS => 'Reviews',
            self::PINNED => 'Pinned',
        };
    }

    /**
     * What a board of the type shows, in a sentence for the form of a new board.
     */
    public function description(): string
    {
        return match ($this) {
            self::ISSUES => 'Issues of Forge by their state: blocked, open, in progress, in review, done.',
            self::REVIEWS => 'Open changes of Gerrit by the votes they still need.',
            self::PINNED => 'Issues and reviews pinned by hand, in the order of their priority.',
        };
    }
}
