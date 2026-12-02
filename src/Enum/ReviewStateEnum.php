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
 * The state a Gerrit change is shown in.
 *
 * Gerrit keeps "work in progress" apart from the status (ReviewStatusEnum): it is a flag, stored in
 * "work_in_progress", and abandoned changes can have it, too. An open change is therefore either ready
 * for review or work in progress, a closed one is merged or abandoned, whatever the flag says.
 * The value is used in URLs.
 */
enum ReviewStateEnum: string
{
    case READY = 'ready';
    case WORK_IN_PROGRESS = 'wip';
    case MERGED = 'merged';
    case ABANDONED = 'abandoned';

    public function label(): string
    {
        return match ($this) {
            self::READY => 'Ready for review',
            self::WORK_IN_PROGRESS => 'Work in progress',
            self::MERGED => 'Merged',
            self::ABANDONED => 'Abandoned',
        };
    }

    /**
     * The tone of the state for styling: "status-<severity>" of the template bundle.
     */
    public function severity(): string
    {
        return match ($this) {
            self::READY => 'info',
            self::WORK_IN_PROGRESS => 'warning',
            self::MERGED => 'success',
            self::ABANDONED => 'neutral',
        };
    }

    public function status(): ReviewStatusEnum
    {
        return match ($this) {
            self::READY, self::WORK_IN_PROGRESS => ReviewStatusEnum::NEW,
            self::MERGED => ReviewStatusEnum::MERGED,
            self::ABANDONED => ReviewStatusEnum::ABANDONED,
        };
    }

    /**
     * Whether a row of a list names the state: not when it is ready for review, as most open changes are and the
     * lists of open changes all are. The detail page and the cards name every state.
     */
    public function isNoteworthy(): bool
    {
        return self::READY !== $this;
    }

    public function isClosed(): bool
    {
        return $this->status()->isClosed();
    }
}
