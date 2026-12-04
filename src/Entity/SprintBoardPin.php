<?php

declare(strict_types=1);

/*
 * This file is part of the package t3g/forger.
 *
 * For the full copyright and license information, please read the
 * LICENSE file that was distributed with this source code.
 */

namespace App\Entity;

use App\Enum\PinTypeEnum;
use Doctrine\DBAL\Types\Types;
use Doctrine\ORM\Mapping as ORM;

/**
 * An issue or a change pinned to a pinned board, at its place in the order of priority: 0 comes first. The board
 * reads the issue or the change from the index, so a private issue never shows, see PinnedBoards.
 */
#[ORM\Entity]
#[ORM\UniqueConstraint(name: 'sprint_board_pin_unique', columns: ['board_id', 'type', 'number'])]
class SprintBoardPin
{
    #[ORM\Id]
    #[ORM\GeneratedValue]
    #[ORM\Column(type: Types::INTEGER)]
    private ?int $id = null;

    public function __construct(
        #[ORM\ManyToOne(targetEntity: SprintBoard::class, inversedBy: 'pins')]
        #[ORM\JoinColumn(name: 'board_id', nullable: false, onDelete: 'CASCADE')]
        private SprintBoard $board,
        #[ORM\Column(type: Types::STRING, length: 10, enumType: PinTypeEnum::class)]
        private PinTypeEnum $type,
        /** The number of the issue or of the change */
        #[ORM\Column(type: Types::INTEGER)]
        private int $number,
        #[ORM\Column(type: Types::INTEGER)]
        private int $position,
        /** The username of the TYPO3 account that pinned it */
        #[ORM\Column(type: Types::STRING, length: 255)]
        private string $pinnedBy,
        #[ORM\Column(type: Types::DATETIME_IMMUTABLE)]
        private \DateTimeImmutable $pinnedAt,
    ) {
    }

    public function getId(): ?int
    {
        return $this->id;
    }

    public function getBoard(): SprintBoard
    {
        return $this->board;
    }

    public function getType(): PinTypeEnum
    {
        return $this->type;
    }

    public function getNumber(): int
    {
        return $this->number;
    }

    public function getPosition(): int
    {
        return $this->position;
    }

    public function setPosition(int $position): void
    {
        $this->position = $position;
    }

    public function getPinnedBy(): string
    {
        return $this->pinnedBy;
    }

    public function getPinnedAt(): \DateTimeImmutable
    {
        return $this->pinnedAt;
    }

    public function is(PinTypeEnum $type, int $number): bool
    {
        return $this->type === $type && $this->number === $number;
    }
}
