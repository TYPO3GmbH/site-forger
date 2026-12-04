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
 * What a pin of a pinned board points to: an issue of Forge or a change of Gerrit, see SprintBoardPin. The value
 * goes to the database and to the form that pins.
 */
enum PinTypeEnum: string
{
    case ISSUE = 'issue';
    case CHANGE = 'change';

    public function label(): string
    {
        return match ($this) {
            self::ISSUE => 'Issue',
            self::CHANGE => 'Review',
        };
    }
}
