<?php

declare(strict_types=1);

/*
 * This file is part of the package t3g/forger.
 *
 * For the full copyright and license information, please read the
 * LICENSE file that was distributed with this source code.
 */

namespace App\Tests\Document;

use App\Document\ChainLink;
use App\Document\ChainNode;
use App\Document\ChainTree;
use PHPUnit\Framework\TestCase;

final class ChainTreeTest extends TestCase
{
    public function testAChainWithoutParentsHasNoTree(): void
    {
        $chain = [
            ChainLink::fromDocument(['number' => 2, 'patch_set' => 1, 'current_patch_set' => 1]),
            ChainLink::fromDocument(['number' => 1, 'patch_set' => 1, 'current_patch_set' => 1]),
        ];

        self::assertNull(ChainTree::of($chain, 1));
    }

    public function testTheLineTakesTheChangeOnTheCurrentPatchSetAndBranchesTheOther(): void
    {
        // 4 and 3 are based on patch set 4 of 1, 2 on its current patch set 17; 1 on 0, which is based on its branch
        $tree = ChainTree::of([
            self::link(4, 3, 1),
            self::link(3, 1, 4),
            self::link(2, 1, 17),
            self::link(1, 0, 1, current: 17),
            self::link(0, null, null),
        ], 1);

        self::assertNotNull($tree);
        self::assertSame([2], self::numbers($tree->above));
        self::assertSame(1, $tree->current->link->number);
        self::assertSame([0], self::numbers($tree->below));
        self::assertCount(1, $tree->current->branches);
        $branch = $tree->current->branches[0];
        self::assertSame([4, 3], self::numbers($branch->nodes));
        self::assertSame(2, $branch->size());
        self::assertTrue($branch->first()->needsRebase());
        self::assertFalse($tree->above[0]->needsRebase());
        self::assertSame(3, $tree->current->size());
    }

    public function testANewerPatchSetOfTheParentIsNoFork(): void
    {
        $tree = ChainTree::of([self::link(2, 1, 1), self::link(1, null, null, current: 4)], 1);

        self::assertNotNull($tree);
        self::assertSame([2], self::numbers($tree->above));
        self::assertTrue($tree->above[0]->needsRebase());
        self::assertSame([], $tree->current->branches);
    }

    public function testAClosedChangeOnAnOlderPatchSetStaysOnTheLine(): void
    {
        $tree = ChainTree::of([self::link(2, 1, 1, 'MERGED'), self::link(1, null, null, current: 4)], 1);

        self::assertNotNull($tree);
        self::assertSame([2], self::numbers($tree->above));
        self::assertSame([], $tree->current->branches);
        self::assertTrue($tree->above[0]->isBehind());
        // A closed change needs no rebase
        self::assertFalse($tree->above[0]->needsRebase());
    }

    public function testTwoChangesOnTheSamePatchSetAreAFork(): void
    {
        $tree = ChainTree::of([self::link(3, 1, 4), self::link(2, 1, 4), self::link(1, null, null, current: 4)], 1);

        self::assertNotNull($tree);
        self::assertSame([2], self::numbers($tree->above));
        self::assertSame([3], self::numbers($tree->current->branches[0]->nodes));
        self::assertFalse($tree->above[0]->isBehind());
        self::assertFalse($tree->current->branches[0]->first()->isBehind());
    }

    /**
     * @param list<ChainNode> $nodes
     *
     * @return list<int>
     */
    private static function numbers(array $nodes): array
    {
        return array_map(static fn (ChainNode $node): int => $node->link->number, $nodes);
    }

    private static function link(
        int $number,
        ?int $parent,
        ?int $parentPatchSet,
        string $status = 'NEW',
        int $current = 1,
    ): ChainLink {
        return ChainLink::fromDocument([
            'number' => $number,
            'patch_set' => $current,
            'current_patch_set' => $current,
            'status' => $status,
            'subject' => 'Change ' . $number,
            'parent' => null === $parent ? null : ['number' => $parent, 'patch_set' => $parentPatchSet],
        ]);
    }
}
