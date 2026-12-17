<?php

declare(strict_types=1);

/*
 * This file is part of the package t3g/forger.
 *
 * For the full copyright and license information, please read the
 * LICENSE file that was distributed with this source code.
 */

namespace App\Controller;

use App\Entity\SprintBoard;
use App\Enum\PinTypeEnum;
use App\Repository\SprintBoardRepository;
use App\Security\SprintBoardVoter;
use App\Sprint\PinnedBoards;
use App\Sprint\PinSuggestions;
use App\Sprint\PinTarget;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Security\Http\Attribute\IsGranted;

/**
 * Pins issues and changes to a pinned board, unpins them and orders them by priority. Only the people the board
 * names for that, the managers and the admins may, see SprintBoardVoter::PIN. A board the user may not see answers
 * 404, like on its page.
 */
#[Route(path: '/boards/pins/{uuid}', requirements: ['uuid' => self::UUID], priority: 1)]
#[IsGranted('ROLE_USER')]
class PinnedBoardController extends AbstractController
{
    public const string TOKEN_ID = 'sprint-pin';

    /**
     * Where the form to pin goes back to: the board, or the page of the issue or the change it pinned.
     */
    public const string BACK_TO_DETAIL = 'detail';

    private const string UUID = '[0-9a-f]{8}-[0-9a-f]{4}-[0-9a-f]{4}-[0-9a-f]{4}-[0-9a-f]{12}';

    public function __construct(
        private readonly SprintBoardRepository $boards,
        private readonly PinnedBoards $pinnedBoards,
        private readonly PinSuggestions $suggestions,
        private readonly EntityManagerInterface $entityManager,
    ) {
    }

    /**
     * Pins the issue or the change of the field "item" at the end of the order: a number of the type of the field
     * "type", or an address, see PinTarget.
     */
    #[Route(path: '/add', name: 'sprint_pin_add', methods: ['POST'])]
    public function add(Request $request, string $uuid): Response
    {
        $board = $this->boardToPin($uuid);
        $payload = $request->getPayload();
        if (!$this->isCsrfTokenValid(self::TOKEN_ID, $payload->getString('_token'))) {
            $this->addFlash('danger', 'The page is too old. Load it again.');

            return $this->toBoard($board);
        }
        $type = PinTypeEnum::tryFrom($payload->getString('type')) ?? PinTypeEnum::ISSUE;
        $target = PinTarget::fromInput($payload->getString('item'), $type);
        if (null === $target) {
            $this->addFlash('danger', 'Enter the number or the address of an issue or a review.');
        } elseif (!$this->pinnedBoards->exists($target)) {
            $this->addFlash('danger', sprintf('Forger does not know %s.', $target->name()));
        } elseif (null === $board->pin(
            $target->type,
            $target->number,
            (string) $this->getUser()?->getUserIdentifier(),
            new \DateTimeImmutable(),
        )) {
            $this->addFlash('info', sprintf('The board has %s already.', $target->name()));
        } else {
            $this->entityManager->flush();
            $this->addFlash('success', sprintf('Pinned %s to %s.', $target->name(), $board->getName()));
        }

        if (null !== $target && self::BACK_TO_DETAIL === $payload->getString('back')) {
            return PinTypeEnum::ISSUE === $target->type
                ? $this->redirectToRoute('issue_show', ['id' => $target->number])
                : $this->redirectToRoute('change_show', ['number' => $target->number]);
        }

        return $this->toBoard($board);
    }

    /**
     * What the search of the board suggests to pin for "term", as JSON, see PinSuggestions and
     * templates/sprint/_pinned_parts.html.twig.
     */
    #[Route(path: '/search', name: 'sprint_pin_search', methods: ['GET'])]
    public function search(Request $request, string $uuid): JsonResponse
    {
        $board = $this->boardToPin($uuid);

        return new JsonResponse($this->suggestions->find($request->query->getString('term'), $board));
    }

    #[Route(path: '/{pinId<\d+>}/remove', name: 'sprint_pin_remove', methods: ['POST'])]
    public function remove(Request $request, string $uuid, int $pinId): Response
    {
        $board = $this->boardToPin($uuid);
        if ($this->isCsrfTokenValid(self::TOKEN_ID, $request->getPayload()->getString('_token'))
            && $board->unpin($pinId)
        ) {
            $this->entityManager->flush();
            $this->addFlash('success', 'Unpinned.');
        }

        return $this->toBoard($board);
    }

    /**
     * Moves a pin one place up or down in its column, or to its top: the buttons of a card, also without JavaScript.
     */
    #[Route(
        path: '/{pinId<\d+>}/move/{direction}',
        name: 'sprint_pin_move',
        requirements: ['direction' => 'up|down|top'],
        methods: ['POST'],
    )]
    public function move(Request $request, string $uuid, int $pinId, string $direction): Response
    {
        $board = $this->boardToPin($uuid);
        $offset = match ($direction) {
            'up' => -1,
            'down' => 1,
            default => -PHP_INT_MAX,
        };
        if ($this->isCsrfTokenValid(self::TOKEN_ID, $request->getPayload()->getString('_token'))
            && $board->movePin($pinId, $offset, $this->pinnedBoards->columnPeersOf($board, $pinId))
        ) {
            $this->entityManager->flush();
        }

        return $this->toBoard($board);
    }

    /**
     * Puts a pin at the place "position" in its column, counted from 0, as the kanban of the template bundle sends it
     * when someone drags the card (data-kanban-sort). The column stays: its state decides it.
     */
    #[Route(path: '/{pinId<\d+>}/place', name: 'sprint_pin_place', methods: ['POST'])]
    public function place(Request $request, string $uuid, int $pinId): JsonResponse
    {
        $board = $this->boardToPin($uuid);
        $payload = $request->getPayload();
        if (!$this->isCsrfTokenValid(self::TOKEN_ID, $payload->getString('_token'))) {
            return new JsonResponse(['error' => 'The page is too old. Load it again.'], Response::HTTP_FORBIDDEN);
        }
        $peers = $this->pinnedBoards->columnPeersOf($board, $pinId);
        if (!$board->placePin($pinId, $payload->getInt('position'), $peers)) {
            return new JsonResponse(['error' => 'There is no such pin.'], Response::HTTP_NOT_FOUND);
        }
        $this->entityManager->flush();

        return new JsonResponse(['position' => array_search($pinId, $board->pinIdsAmong($peers), true)]);
    }

    /**
     * The pinned board of the UUID the user may pin to. 404 if the user may not see it, 403 if the user only may
     * see it.
     */
    private function boardToPin(string $uuid): SprintBoard
    {
        $board = $this->boards->findOneBy(['uuid' => $uuid]);
        if (null === $board || !$board->isPinned() || !$this->isGranted(SprintBoardVoter::VIEW, $board)) {
            throw $this->createNotFoundException('There is no such board.');
        }
        if (!$this->isGranted(SprintBoardVoter::PIN, $board)) {
            throw $this->createAccessDeniedException('You may not pin to this board.');
        }

        return $board;
    }

    private function toBoard(SprintBoard $board): Response
    {
        return $this->redirectToRoute('sprint', [
            'category' => (string) $board->getCategory()?->getIdentifier(),
            'board' => $board->getIdentifier(),
        ]);
    }
}
