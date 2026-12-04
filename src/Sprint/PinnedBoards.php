<?php

declare(strict_types=1);

/*
 * This file is part of the package t3g/forger.
 *
 * For the full copyright and license information, please read the
 * LICENSE file that was distributed with this source code.
 */

namespace App\Sprint;

use App\Entity\SprintBoard;
use App\Entity\SprintBoardPin;
use App\Enum\PinTypeEnum;
use App\Repository\ChangeRepository;
use App\Repository\IssueRepository;

/**
 * The cards of the pinned boards: the issues and the changes people pinned, read from the index. Private issues
 * are not in the index, so they cannot be pinned and never show.
 */
final readonly class PinnedBoards
{
    public function __construct(
        private IssueRepository $issues,
        private ChangeRepository $changes,
    ) {
    }

    /**
     * The columns of a pinned board, in their order, like those of a board of issues. Each has its cards in the
     * order of priority of the board.
     *
     * @return list<PinnedColumn>
     */
    public function columns(SprintBoard $board): array
    {
        $cards = $this->cards($board);

        return array_map(
            static fn (BoardColumnEnum $column): PinnedColumn => new PinnedColumn($column, array_values(array_filter(
                $cards,
                static fn (PinnedCard $card): bool => $card->column === $column,
            ))),
            BoardColumnEnum::cases(),
        );
    }

    /**
     * The ids of the pins in the column of the pin, in their order: the ones a pin moves among, see
     * SprintBoard::movePin(). Empty if the board has no such pin.
     *
     * @return list<int>
     */
    public function columnPeersOf(SprintBoard $board, int $pinId): array
    {
        foreach ($this->columns($board) as $column) {
            $ids = array_map(static fn (PinnedCard $card): ?int => $card->pin->getId(), $column->cards);
            if (in_array($pinId, $ids, true)) {
                return array_values(array_filter($ids, is_int(...)));
            }
        }

        return [];
    }

    /**
     * @return list<PinnedCard> in the order of priority of the board
     */
    private function cards(SprintBoard $board): array
    {
        $pins = $board->getPins();
        $issues = $this->issues->byIds(self::numbersOf($pins, PinTypeEnum::ISSUE));
        $changes = $this->changes->byNumbers(self::numbersOf($pins, PinTypeEnum::CHANGE));

        return array_map(
            static fn (SprintBoardPin $pin): PinnedCard => PinTypeEnum::ISSUE === $pin->getType()
                ? PinnedCard::ofIssue($pin, $issues->get($pin->getNumber()))
                : PinnedCard::ofChange($pin, $changes->get($pin->getNumber())),
            $pins,
        );
    }

    /**
     * Whether the index has the issue or the change, so it may be pinned.
     */
    public function exists(PinTarget $target): bool
    {
        return PinTypeEnum::ISSUE === $target->type
            ? null !== $this->issues->byId($target->number)
            : null !== $this->changes->byNumber($target->number);
    }

    /**
     * How many issues and changes a board has pinned, for its card on the overview.
     *
     * @return array{issues: int, changes: int}
     */
    public static function counts(SprintBoard $board): array
    {
        $pins = $board->getPins();

        return [
            'issues' => count(self::numbersOf($pins, PinTypeEnum::ISSUE)),
            'changes' => count(self::numbersOf($pins, PinTypeEnum::CHANGE)),
        ];
    }

    /**
     * @param list<SprintBoardPin> $pins
     *
     * @return list<int>
     */
    private static function numbersOf(array $pins, PinTypeEnum $type): array
    {
        return array_values(array_map(
            static fn (SprintBoardPin $pin): int => $pin->getNumber(),
            array_filter($pins, static fn (SprintBoardPin $pin): bool => $pin->getType() === $type),
        ));
    }
}
