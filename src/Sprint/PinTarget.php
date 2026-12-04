<?php

declare(strict_types=1);

/*
 * This file is part of the package t3g/forger.
 *
 * For the full copyright and license information, please read the
 * LICENSE file that was distributed with this source code.
 */

namespace App\Sprint;

use App\Enum\PinTypeEnum;

/**
 * What the field of a pinned board pins: a number, like "#1234", or the address of an issue or a change on Forge,
 * on Gerrit or on Forger. An address decides the type itself, a number takes the type the form chose.
 */
final readonly class PinTarget
{
    private const string ISSUE_URL = '~/issues?/(\d+)(?:[/?#]|$)~';

    private const string CHANGE_URL = '~(?:/\+/|/#/c/|/c/|/change/)(\d+)(?:[/?#]|$)~';

    private const string NUMBER = '~^#?(\d+)$~';

    public function __construct(
        public PinTypeEnum $type,
        public int $number,
    ) {
    }

    /**
     * The issue or the change of the input, null if the input names none.
     */
    public static function fromInput(string $input, PinTypeEnum $type): ?self
    {
        $input = trim($input);
        $patterns = [
            [self::NUMBER, $type],
            [self::ISSUE_URL, PinTypeEnum::ISSUE],
            [self::CHANGE_URL, PinTypeEnum::CHANGE],
        ];
        foreach ($patterns as [$pattern, $patternType]) {
            if (1 === preg_match($pattern, $input, $match) && (int) $match[1] > 0) {
                return new self($patternType, (int) $match[1]);
            }
        }

        return null;
    }

    /**
     * How a page names the issue or the change, like "issue #1234" or "review 5678".
     */
    public function name(): string
    {
        return PinTypeEnum::ISSUE === $this->type ? 'issue #' . $this->number : 'review ' . $this->number;
    }
}
