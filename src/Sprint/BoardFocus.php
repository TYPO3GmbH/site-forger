<?php

declare(strict_types=1);

/*
 * This file is part of the package t3g/forger.
 *
 * For the full copyright and license information, please read the
 * LICENSE file that was distributed with this source code.
 */

namespace App\Sprint;

use Symfony\Component\HttpFoundation\Request;

/**
 * Which columns a board shows: all of them, only those with cards ("empty=hide"), or only one ("focus" with the key
 * of the column). The address keeps it, so a link can open a board at one column, like the overview does.
 * The links keep the other parameters of the address, like the view and the order. They are relative, so they also
 * work in the parts that load again, see assets/ts/sprint/live-board.ts.
 */
final readonly class BoardFocus
{
    public const string FOCUS = 'focus';

    public const string EMPTY = 'empty';

    public const string HIDE = 'hide';

    /**
     * @param array<string, string> $query the other parameters of the address
     */
    private function __construct(
        public ?string $column,
        public bool $hideEmpty,
        private array $query,
    ) {
    }

    /**
     * @param list<string> $columns the keys of the columns of the board; another "focus" shows the full board
     */
    public static function fromRequest(Request $request, array $columns): self
    {
        $query = array_filter($request->query->all(), is_string(...));
        $column = $query[self::FOCUS] ?? null;
        unset($query[self::FOCUS], $query[self::EMPTY]);

        return new self(
            in_array($column, $columns, true) ? $column : null,
            self::HIDE === $request->query->getString(self::EMPTY),
            $query,
        );
    }

    public function shows(string $column, int $count): bool
    {
        if (null !== $this->column) {
            return $column === $this->column;
        }

        return !$this->hideEmpty || $count > 0;
    }

    public function isFull(): bool
    {
        return null === $this->column && !$this->hideEmpty;
    }

    /**
     * The link of the title of a column: only this column, or back to the board from it.
     */
    public function toggle(string $column): string
    {
        return $this->link($column === $this->column ? null : $column, $this->hideEmpty);
    }

    public function full(): string
    {
        return $this->link(null, false);
    }

    public function withoutEmpty(): string
    {
        return $this->link(null, true);
    }

    /**
     * The parameters for an address that keeps the focus, like the one that loads the parts again.
     *
     * @return array<string, string>
     */
    public function parameters(): array
    {
        return array_filter([
            self::FOCUS => $this->column,
            self::EMPTY => $this->hideEmpty ? self::HIDE : null,
        ]);
    }

    private function link(?string $column, bool $hideEmpty): string
    {
        $query = $this->query + array_filter([
            self::FOCUS => $column,
            self::EMPTY => $hideEmpty ? self::HIDE : null,
        ]);

        return '?' . http_build_query($query, '', '&', PHP_QUERY_RFC3986);
    }
}
