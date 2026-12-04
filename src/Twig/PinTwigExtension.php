<?php

declare(strict_types=1);

/*
 * This file is part of the package t3g/forger.
 *
 * For the full copyright and license information, please read the
 * LICENSE file that was distributed with this source code.
 */

namespace App\Twig;

use App\Entity\SprintBoard;
use App\Enum\PinTypeEnum;
use App\Sprint\VisibleBoards;
use Twig\Attribute\AsTwigFunction;

/**
 * The pinned boards the page of an issue or a change offers to pin it to, see _partials/pin_to_board.html.twig.
 */
final readonly class PinTwigExtension
{
    public function __construct(
        private VisibleBoards $visibleBoards,
    ) {
    }

    /**
     * The pinned boards the user may pin to, each with whether it has the issue or the change already. None
     * without a login.
     *
     * @return list<array{board: SprintBoard, pinned: bool}>
     */
    #[AsTwigFunction(name: 'pin_boards')]
    public function pinBoards(string $type, int $number): array
    {
        $type = PinTypeEnum::from($type);

        return array_map(
            static fn (SprintBoard $board): array => ['board' => $board, 'pinned' => $board->hasPin($type, $number)],
            $this->visibleBoards->pinnable(),
        );
    }
}
