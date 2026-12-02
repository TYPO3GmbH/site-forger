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
 * A vote of a Gerrit label ("Code-Review" or "Verified"), the value is the Gerrit value.
 *
 * Only mergers may vote +2 and -2, so these weigh more than the votes of everybody else.
 */
enum ReviewVoteEnum: int
{
    case REJECTED = -2;
    case DISLIKED = -1;
    case NONE = 0;
    case RECOMMENDED = 1;
    case APPROVED = 2;

    public function label(): string
    {
        return $this->value > 0 ? '+' . $this->value : (string) $this->value;
    }

    /**
     * The tone of the vote for styling: "status-<severity>" of the template bundle.
     */
    public function severity(): string
    {
        return match ($this) {
            self::APPROVED, self::RECOMMENDED => 'success',
            self::NONE => 'neutral',
            self::DISLIKED, self::REJECTED => 'danger',
        };
    }

    public function isStrong(): bool
    {
        return self::APPROVED === $this || self::REJECTED === $this;
    }
}
