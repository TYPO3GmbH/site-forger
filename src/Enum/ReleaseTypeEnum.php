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
 * The type of a TYPO3 Core release, see App\Report\Year\Release: a sprint release starts a minor version, a patch
 * release fixes one. Whether the minor version has long-term support is its state, not a type, see
 * Release::isLts().
 */
enum ReleaseTypeEnum
{
    case SPRINT;
    case PATCH;

    public static function of(int $patch): self
    {
        return $patch > 0 ? self::PATCH : self::SPRINT;
    }

    public function label(): string
    {
        return match ($this) {
            self::SPRINT => 'Sprint',
            self::PATCH => 'Patch',
        };
    }

    public function description(): string
    {
        return match ($this) {
            self::SPRINT => 'The first release of a minor version',
            self::PATCH => 'A release with fixes for a minor version',
        };
    }
}
