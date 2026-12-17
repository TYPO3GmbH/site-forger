<?php

declare(strict_types=1);

/*
 * This file is part of the package t3g/forger.
 *
 * For the full copyright and license information, please read the
 * LICENSE file that was distributed with this source code.
 */

namespace App\Sprint;

use App\Document\Change;
use App\Document\Issue;
use App\Enum\PinTypeEnum;

/**
 * An issue or a change the search of a pinned board suggests, as a preview: what it is, its title, the column it
 * would go to and where it belongs. See PinSuggestions and
 * templates/sprint/_pinned_parts.html.twig.
 */
final readonly class PinSuggestion implements \JsonSerializable
{
    public function __construct(
        public PinTypeEnum $type,
        public int $number,
        public string $title,
        public BoardColumnEnum $column,
        public string $context,
        public bool $pinned,
    ) {
    }

    public static function ofIssue(Issue $issue, bool $pinned): self
    {
        $context = array_filter([
            (string) ($issue->tracker['name'] ?? ''),
            (string) ($issue->category['name'] ?? $issue->project['name'] ?? ''),
        ]);

        return new self(
            PinTypeEnum::ISSUE,
            $issue->id,
            $issue->subject,
            BoardColumnEnum::ofIssue($issue),
            implode(' · ', $context),
            $pinned,
        );
    }

    public static function ofChange(Change $change, bool $pinned): self
    {
        $context = array_filter([
            implode(' ', $change->reviewTags),
            (string) $change->branch,
        ]);

        return new self(
            PinTypeEnum::CHANGE,
            $change->id,
            $change->title(),
            BoardColumnEnum::ofChange($change),
            implode(' · ', $context),
            $pinned,
        );
    }

    public function is(self $other): bool
    {
        return $this->type === $other->type && $this->number === $other->number;
    }

    /**
     * A suggestion as the search field of hottie-ui shows it. A pinned one shows, but cannot be picked.
     *
     * @return array{name: string, key: int, prefix: string, meta: string, swatch: string, icon: string, disabled: bool}
     */
    public function jsonSerialize(): array
    {
        $meta = array_filter([
            $this->pinned ? 'Pinned already' : '',
            self::stateLabel($this->column),
            $this->context,
        ]);

        return [
            'name' => $this->title,
            'key' => $this->number,
            'prefix' => PinTypeEnum::ISSUE === $this->type ? '#' . $this->number : 'Review ' . $this->number,
            'meta' => implode(' · ', $meta),
            'swatch' => 'board-state-' . strtolower($this->column->name),
            'icon' => $this->type->value,
            'disabled' => $this->pinned,
        ];
    }

    private static function stateLabel(BoardColumnEnum $column): string
    {
        return match ($column) {
            BoardColumnEnum::BLOCKED => 'Blocked',
            BoardColumnEnum::OPEN => 'Open',
            BoardColumnEnum::WIP => 'In progress',
            BoardColumnEnum::REVIEW => 'In review',
            BoardColumnEnum::DONE => 'Done',
        };
    }
}
