<?php

declare(strict_types=1);

/*
 * This file is part of the package t3g/forger.
 *
 * For the full copyright and license information, please read the
 * LICENSE file that was distributed with this source code.
 */

namespace App\Entity;

use App\Enum\BoardTypeEnum;
use App\Enum\IssueSortEnum;
use App\Enum\PinTypeEnum;
use App\Enum\ReviewSortEnum;
use App\Repository\SprintBoardRepository;
use App\Sprint\ReviewBoardFilter;
use App\Validator\Constraints as CustomAssert;
use Doctrine\Common\Collections\ArrayCollection;
use Doctrine\Common\Collections\Collection;
use Doctrine\ORM\Mapping as ORM;
use Symfony\Bridge\Doctrine\Validator\Constraints\UniqueEntity;
use Symfony\Component\Validator\Constraints as Assert;
use Symfony\Component\Yaml\Yaml;

#[ORM\Entity(repositoryClass: SprintBoardRepository::class)]
#[UniqueEntity('identifier')]
class SprintBoard implements \Stringable
{
    #[ORM\Id]
    #[ORM\GeneratedValue]
    #[ORM\Column(type: 'integer')]
    private ?int $id = null;

    /**
     * The board in the addresses that change it, like /boards/edit/<uuid>: its number never shows, and its
     * identifier changes with its name.
     */
    #[ORM\Column(type: 'string', length: 36, unique: true)]
    private string $uuid;

    #[ORM\Column(type: 'string', length: 255)]
    #[Assert\Length(min: 1, max: 200)]
    private ?string $name = null;

    #[ORM\ManyToOne(targetEntity: SprintBoardCategory::class, inversedBy: 'sprintBoards')]
    #[ORM\JoinColumn(nullable: false)]
    private ?SprintBoardCategory $category = null;

    /**
     * The query of the board as YAML: for the issue index, or for the review index on a board of reviews. A pinned
     * board has none, people pin its cards.
     */
    #[ORM\Column(type: 'text', nullable: true)]
    #[CustomAssert\ConstrainsYaml]
    #[Assert\Length(min: 1, max: 2000)]
    private ?string $query = null;

    /**
     * The name of the board in its address, like "contribution-night" of /boards/core/contribution-night: unique,
     * and made from the name whenever it changes, see SprintBoardRepository::identifierFor(). Nobody edits it.
     */
    #[ORM\Column(type: 'string', length: 255, unique: true)]
    #[Assert\Length(min: 1, max: 200)]
    #[Assert\Regex(pattern: '/^[a-z0-9]+(?:-[a-z0-9]+)*$/', htmlPattern: '^[a-z0-9]+(?:-[a-z0-9]+)*$')]
    private ?string $identifier = null;

    #[ORM\Column(type: 'integer', nullable: true)]
    private ?int $sorting = null;

    /**
     * The order of the issues in each column, see IssueSortQuery. The viewer may choose another one.
     */
    #[ORM\Column(type: 'string', length: 30, enumType: IssueSortEnum::class, options: ['default' => 'updated'])]
    private IssueSortEnum $cardSort = IssueSortEnum::UPDATED;

    /**
     * The order of the changes in each column of a board of reviews, see ReviewSortQuery. The viewer may choose
     * another one.
     */
    #[ORM\Column(type: 'string', length: 30, enumType: ReviewSortEnum::class, options: ['default' => 'least-updated'])]
    private ReviewSortEnum $reviewSort = ReviewSortEnum::LEAST_UPDATED;

    /**
     * Whether the board shows issues or reviews. It never changes: the filters of one type mean nothing to the other.
     */
    #[ORM\Column(type: 'string', length: 10, enumType: BoardTypeEnum::class, options: ['default' => 'issues'])]
    private BoardTypeEnum $type = BoardTypeEnum::ISSUES;

    /**
     * The view a board of issues opens with: its issues, or the reviews of its issues. The other one is a click
     * away. A board of reviews has one view only.
     */
    #[ORM\Column(type: 'string', length: 10, enumType: BoardTypeEnum::class, options: ['default' => 'issues'])]
    private BoardTypeEnum $firstView = BoardTypeEnum::ISSUES;

    /**
     * The filters of a board of reviews, as ReviewBoardFilter::toArray() writes them. Its query follows them.
     *
     * @var array<string, mixed>|null
     */
    #[ORM\Column(type: 'json', nullable: true)]
    private ?array $reviewFilter = null;

    /**
     * Whether only its members, the managers and the admins see the board, see SprintBoardVoter.
     */
    #[ORM\Column(type: 'boolean', options: ['default' => false])]
    private bool $restricted = false;

    /**
     * @var Collection<int, SprintBoardMember>
     */
    #[ORM\OneToMany(
        mappedBy: 'board',
        targetEntity: SprintBoardMember::class,
        cascade: ['persist'],
        orphanRemoval: true,
    )]
    #[ORM\OrderBy(['username' => \SortDirection::Ascending])]
    private Collection $members;

    /**
     * The people who may pin to a pinned board, see SprintBoardVoter::PIN.
     *
     * @var Collection<int, SprintBoardPinner>
     */
    #[ORM\OneToMany(
        mappedBy: 'board',
        targetEntity: SprintBoardPinner::class,
        cascade: ['persist'],
        orphanRemoval: true,
    )]
    #[ORM\OrderBy(['username' => \SortDirection::Ascending])]
    private Collection $pinners;

    /**
     * The issues and changes pinned to a pinned board, see getPins() for their order.
     *
     * @var Collection<int, SprintBoardPin>
     */
    #[ORM\OneToMany(
        mappedBy: 'board',
        targetEntity: SprintBoardPin::class,
        cascade: ['persist'],
        orphanRemoval: true,
    )]
    #[ORM\OrderBy(['position' => \SortDirection::Ascending])]
    private Collection $pins;

    public function __construct()
    {
        $this->members = new ArrayCollection();
        $this->pinners = new ArrayCollection();
        $this->pins = new ArrayCollection();
        $this->uuid = self::newUuid();
    }

    public function getUuid(): string
    {
        return $this->uuid;
    }

    /**
     * A random UUID (version 4).
     */
    private static function newUuid(): string
    {
        $bytes = random_bytes(16);
        $bytes[6] = chr((ord($bytes[6]) & 0x0F) | 0x40);
        $bytes[8] = chr((ord($bytes[8]) & 0x3F) | 0x80);

        return vsprintf('%s%s-%s-%s-%s-%s%s%s', str_split(bin2hex($bytes), 4));
    }

    public function getId(): ?int
    {
        return $this->id;
    }

    public function getName(): ?string
    {
        return $this->name;
    }

    public function setName(string $name): self
    {
        $this->name = $name;

        return $this;
    }

    public function getCategory(): ?SprintBoardCategory
    {
        return $this->category;
    }

    public function setCategory(?SprintBoardCategory $category): self
    {
        $this->category = $category;

        return $this;
    }

    public function getQuery(): ?string
    {
        return $this->query;
    }

    public function setQuery(string $query): self
    {
        $this->query = $query;

        return $this;
    }

    public function getIdentifier(): ?string
    {
        return $this->identifier;
    }

    public function setIdentifier(string $identifier): self
    {
        $this->identifier = $identifier;

        return $this;
    }

    public function getSorting(): ?int
    {
        return $this->sorting;
    }

    public function setSorting(?int $sorting): self
    {
        $this->sorting = $sorting;

        return $this;
    }

    public function getCardSort(): IssueSortEnum
    {
        return $this->cardSort;
    }

    public function setCardSort(IssueSortEnum $cardSort): self
    {
        $this->cardSort = $cardSort;

        return $this;
    }

    public function getReviewSort(): ReviewSortEnum
    {
        return $this->reviewSort;
    }

    public function setReviewSort(ReviewSortEnum $reviewSort): self
    {
        $this->reviewSort = $reviewSort;

        return $this;
    }

    public function getType(): BoardTypeEnum
    {
        return $this->type;
    }

    public function setType(BoardTypeEnum $type): self
    {
        $this->type = $type;

        return $this;
    }

    public function isPinned(): bool
    {
        return BoardTypeEnum::PINNED === $this->type;
    }

    public function getFirstView(): BoardTypeEnum
    {
        return $this->firstView;
    }

    public function setFirstView(BoardTypeEnum $firstView): self
    {
        $this->firstView = $firstView;

        return $this;
    }

    public function getReviewFilter(): ReviewBoardFilter
    {
        return ReviewBoardFilter::fromArray($this->reviewFilter);
    }

    /**
     * Sets the filters of a board of reviews, and its query with them.
     */
    public function setReviewFilter(ReviewBoardFilter $filter): self
    {
        $this->reviewFilter = $filter->toArray();
        $this->query = Yaml::dump($filter->toQuery(), 10, 2);

        return $this;
    }

    public function isRestricted(): bool
    {
        return $this->restricted;
    }

    public function setRestricted(bool $restricted): self
    {
        $this->restricted = $restricted;

        return $this;
    }

    /**
     * @return Collection<int, SprintBoardMember>
     */
    public function getMembers(): Collection
    {
        return $this->members;
    }

    /**
     * Whether the board is shared with the TYPO3 account of the username.
     */
    public function hasMember(string $username): bool
    {
        $username = mb_strtolower($username);

        return $this->members->exists(
            static fn (int $key, SprintBoardMember $member): bool => $member->getUsername() === $username,
        );
    }

    /**
     * Shares the board with a TYPO3 account, once.
     */
    public function addMember(string $username, \DateTimeImmutable $now): void
    {
        if (!$this->hasMember($username)) {
            $this->members->add(new SprintBoardMember($this, $username, $now));
        }
    }

    /**
     * Shares the board with exactly these TYPO3 accounts: adds the new ones, removes the others.
     *
     * @param list<string> $usernames
     */
    public function setMembers(array $usernames, \DateTimeImmutable $now): void
    {
        $usernames = array_map(mb_strtolower(...), $usernames);
        foreach ($this->members->toArray() as $member) {
            if (!in_array($member->getUsername(), $usernames, true)) {
                $this->members->removeElement($member);
            }
        }
        foreach ($usernames as $username) {
            $this->addMember($username, $now);
        }
    }

    /**
     * The usernames of the people who see a restricted board: the people it is shared with and those who pin to it.
     *
     * @return list<string>
     */
    public function getViewers(): array
    {
        $usernames = [
            ...$this->members->map(static fn (SprintBoardMember $member): string => $member->getUsername()),
            ...$this->pinners->map(static fn (SprintBoardPinner $pinner): string => $pinner->getUsername()),
        ];

        return array_values(array_unique($usernames));
    }

    public function removeMember(string $username): void
    {
        $username = mb_strtolower($username);
        foreach ($this->members as $member) {
            if ($member->getUsername() === $username) {
                $this->members->removeElement($member);
            }
        }
    }

    /**
     * @return Collection<int, SprintBoardPinner>
     */
    public function getPinners(): Collection
    {
        return $this->pinners;
    }

    /**
     * Whether the TYPO3 account of the username may pin to the board.
     */
    public function hasPinner(string $username): bool
    {
        $username = mb_strtolower($username);

        return $this->pinners->exists(
            static fn (int $key, SprintBoardPinner $pinner): bool => $pinner->getUsername() === $username,
        );
    }

    /**
     * Lets exactly these TYPO3 accounts pin to the board: adds the new ones, removes the others.
     *
     * @param list<string> $usernames
     */
    public function setPinners(array $usernames, \DateTimeImmutable $now): void
    {
        $usernames = array_map(mb_strtolower(...), $usernames);
        foreach ($this->pinners->toArray() as $pinner) {
            if (!in_array($pinner->getUsername(), $usernames, true)) {
                $this->pinners->removeElement($pinner);
            }
        }
        foreach ($usernames as $username) {
            if (!$this->hasPinner($username)) {
                $this->pinners->add(new SprintBoardPinner($this, $username, $now));
            }
        }
    }

    /**
     * The pins in the order of their priority, the first one first.
     *
     * @return list<SprintBoardPin>
     */
    public function getPins(): array
    {
        $pins = $this->pins->toArray();
        usort($pins, static fn (SprintBoardPin $a, SprintBoardPin $b): int => $a->getPosition() <=> $b->getPosition());

        return $pins;
    }

    public function hasPin(PinTypeEnum $type, int $number): bool
    {
        return $this->pins->exists(static fn (int $key, SprintBoardPin $pin): bool => $pin->is($type, $number));
    }

    /**
     * Pins the issue or the change at the end of the order, once. Null if it is pinned already.
     */
    public function pin(PinTypeEnum $type, int $number, string $username, \DateTimeImmutable $now): ?SprintBoardPin
    {
        if ($this->hasPin($type, $number)) {
            return null;
        }
        $pin = new SprintBoardPin($this, $type, $number, $this->pins->count(), mb_strtolower($username), $now);
        $this->pins->add($pin);

        return $pin;
    }

    /**
     * Removes the pin of the id, false if the board has none.
     */
    public function unpin(int $id): bool
    {
        foreach ($this->pins as $pin) {
            if ($pin->getId() === $id) {
                $this->pins->removeElement($pin);
                $this->order([]);

                return true;
            }
        }

        return false;
    }

    /**
     * Puts the pins in the order of their ids. Pins the list leaves out keep their order after the others, so an
     * order sent while someone else pinned loses nothing. The positions count from 0 without gaps.
     *
     * @param list<int|null> $ids
     */
    public function order(array $ids): void
    {
        $rank = array_flip(array_values(array_filter($ids, static fn (?int $id): bool => null !== $id)));
        $listed = [];
        $others = [];
        foreach ($this->getPins() as $pin) {
            $id = $pin->getId();
            if (null !== $id && isset($rank[$id])) {
                $listed[$rank[$id]] = $pin;
            } else {
                $others[] = $pin;
            }
        }
        ksort($listed);
        foreach ([...array_values($listed), ...$others] as $position => $pin) {
            $pin->setPosition($position);
        }
    }

    /**
     * Moves the pin of the id by the offset among the pins of the ids, or among all of them: -1 is one up, a large
     * negative offset to the top. The other pins keep their places. False if the pin is not among them.
     *
     * @param list<int>|null $among the pins of its column, see PinnedBoards::columnPeersOf()
     */
    public function movePin(int $id, int $offset, ?array $among = null): bool
    {
        $from = array_search($id, $this->pinIdsAmong($among), true);

        return false !== $from && $this->placePin($id, $from + $offset, $among);
    }

    /**
     * Puts the pin of the id at the place among the pins of the ids, or among all of them, counted from 0. The other
     * pins keep their places. False if the pin is not among them.
     *
     * @param list<int>|null $among the pins of its column, see PinnedBoards::columnPeersOf()
     */
    public function placePin(int $id, int $position, ?array $among = null): bool
    {
        $ids = array_map(static fn (SprintBoardPin $pin): ?int => $pin->getId(), $this->getPins());
        $slots = array_keys(array_filter(
            $ids,
            static fn (?int $other): bool => null !== $other && (null === $among || in_array($other, $among, true)),
        ));
        $peers = array_map(static fn (int $slot): ?int => $ids[$slot], $slots);
        $from = array_search($id, $peers, true);
        if (false === $from) {
            return false;
        }
        $to = max(0, min(count($peers) - 1, $position));
        array_splice($peers, $from, 1);
        array_splice($peers, $to, 0, [$id]);
        foreach ($slots as $index => $slot) {
            $ids[$slot] = $peers[$index];
        }
        $this->order(array_values($ids));

        return true;
    }

    /**
     * The ids of the pins in their order, only those among the ids if there are any.
     *
     * @param list<int>|null $among
     *
     * @return list<int>
     */
    public function pinIdsAmong(?array $among = null): array
    {
        $ids = array_map(static fn (SprintBoardPin $pin): ?int => $pin->getId(), $this->getPins());

        return array_values(array_filter(
            $ids,
            static fn (?int $id): bool => null !== $id && (null === $among || in_array($id, $among, true)),
        ));
    }

    public function __toString(): string
    {
        return (string) $this->name;
    }
}
