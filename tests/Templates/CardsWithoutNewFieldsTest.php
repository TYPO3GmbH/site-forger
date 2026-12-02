<?php

declare(strict_types=1);

/*
 * This file is part of the package t3g/forger.
 *
 * For the full copyright and license information, please read the
 * LICENSE file that was distributed with this source code.
 */

namespace App\Tests\Templates;

use App\Document\Change;
use App\Document\Issue;
use App\Sprint\BoardColumnEnum;
use App\Sprint\Card;
use Symfony\Bundle\FrameworkBundle\Test\KernelTestCase;
use Twig\Environment;

/**
 * Documents imported before a field was added must still render: an index is filled again by a full import only.
 * The templates run with strict variables here, so a field they read without a default fails the test.
 */
final class CardsWithoutNewFieldsTest extends KernelTestCase
{
    use KnowsNoPeople;

    /**
     * A change as the import stored it before "ownerEmail" and the tag "!!!".
     */
    private const array OLD_CHANGE = [
        'id' => 12345,
        'change_id' => 'I0123456789abcdef',
        'reviewstatus' => 'NEW',
        'subject' => '[!!!][FEATURE] Remove the old API',
        'branch' => 'main',
        'topic' => 'no topic',
        'releases' => ['main'],
        'mergeable' => 'yes',
        'affected_files' => 1,
        'patchsets' => 1,
        'positive_reviews' => 0,
        'negative_reviews' => 0,
        'positive_verifications' => 0,
        'negative_verifications' => 0,
        'created_on' => '2026/11/01 10:00:00',
        'updated_on' => '2026/11/01 10:00:00',
        'owner' => 'Benni Mack',
        'work_in_progress' => false,
    ];

    /**
     * An issue as the import stored it before the email of the assignee.
     */
    private const array OLD_ISSUE = [
        'id' => 91089,
        'subject' => 'Something is broken',
        'description' => 'Steps to reproduce',
        'tracker' => ['id' => 1, 'name' => 'Bug'],
        'status' => ['id' => 1, 'name' => 'New'],
        'author' => ['id' => 1, 'name' => 'Benni Mack'],
        'assigned_to' => ['id' => 2, 'name' => 'Benjamin Kott'],
        'custom_fields' => [],
        'created_on' => '2026/11/01 10:00:00',
        'updated_on' => '2026/11/01 10:00:00',
    ];

    /**
     * The cache of the avatars, see App\People\UserDirectory.
     */
    private const string AVATARS_CACHE_KEY = 'user_avatars';

    private Environment $twig;

    protected function setUp(): void
    {
        self::bootKernel();
        $this->twig = self::getContainer()->get('twig');
        self::assertTrue($this->twig->isStrictVariables());
        // The avatars of the issues come from the index "user", here from its cache
        $this->avatars([]);
        self::knowNoPeople();
    }

    protected function tearDown(): void
    {
        self::getContainer()->get('cache.app')->delete(self::AVATARS_CACHE_KEY);
        parent::tearDown();
    }

    public function testChangeWithoutNewFields(): void
    {
        $change = self::OLD_CHANGE;

        $card = $this->reviewCard($change);
        $full = $this->twig->render('_partials/row/change.html.twig', ['change' => Change::fromDocument($change), 'size' => 'l']);

        foreach ([$card, $full] as $html) {
            self::assertStringContainsString('Benni Mack', $html);
        }
        // The placeholder of Gravatar without an address, every person alike
        self::assertStringContainsString('https://www.gravatar.com/avatar/' . md5('') . '?s=20&amp;d=mp', $card);
        self::assertStringContainsString('https://www.gravatar.com/avatar/' . md5('') . '?s=40&amp;d=mp', $full);
    }

    public function testOnlyChangesLyingStillShowTheirActivity(): void
    {
        $row = $this->twig->render('_partials/row/change.html.twig', ['change' => Change::fromDocument(self::OLD_CHANGE), 'size' => 'l']);
        self::assertStringContainsString('title="No activity for', $row);

        $change = ['updated_on' => date('Y/m/d H:i:s'), 'created_on' => date('Y/m/d H:i:s')] + self::OLD_CHANGE;
        $row = $this->twig->render('_partials/row/change.html.twig', ['change' => Change::fromDocument($change), 'size' => 'l']);
        self::assertStringNotContainsString('title="No activity for', $row);
    }

    public function testRowsNameTheStateOnlyWhenNotReady(): void
    {
        $row = $this->twig->render('_partials/row/change.html.twig', ['change' => Change::fromDocument(self::OLD_CHANGE), 'size' => 'l']);
        self::assertStringNotContainsString('title="Gerrit status"', $row);

        foreach (['Work in progress' => ['work_in_progress' => true], 'Merged' => ['reviewstatus' => 'MERGED']] as $state => $fields) {
            $row = $this->twig->render('_partials/row/change.html.twig', ['change' => Change::fromDocument($fields + self::OLD_CHANGE), 'size' => 'l']);
            self::assertStringContainsString('title="Gerrit status">' . $state . '</span>', $row);
        }
    }

    public function testRowShowsBranchAndReleasesTogether(): void
    {
        $change = self::OLD_CHANGE;
        $row = $this->twig->render('_partials/row/change.html.twig', ['change' => Change::fromDocument($change), 'size' => 'l']);
        // The branch is in the releases of old documents, it shows once
        self::assertStringContainsString('<span title="Branch">→ main</span>', $row);
        self::assertStringNotContainsString('class="tag-label" title="Branch"', $row);

        $change['releases'] = ['main', '14.3'];
        $row = $this->twig->render('_partials/row/change.html.twig', ['change' => Change::fromDocument($change), 'size' => 'l']);
        self::assertStringContainsString('<span title="Branch and target releases">→ main, 14.3</span>', $row);
    }

    public function testChangeWithTagsAndEmail(): void
    {
        $change = self::OLD_CHANGE + ['reviewtags' => ['!!!', 'FEATURE'], 'ownerEmail' => 'benni@example.org'];

        $html = $this->reviewCard($change);

        self::assertStringContainsString('tag-label-feature', $html);
        self::assertStringContainsString('>!!!</span>', $html);
        self::assertStringContainsString('class="avatar"', $html);
    }

    public function testAReviewCardNamesABackport(): void
    {
        $html = $this->reviewCard(['branch' => '13.4'] + self::OLD_CHANGE);

        self::assertStringContainsString('<span class="tag-label is-backport" title="Branch">13.4</span>', $html);
        self::assertStringNotContainsString('is-backport', $this->reviewCard(['branch' => 'main'] + self::OLD_CHANGE));
    }

    /**
     * @return iterable<string, array{array<string, mixed>}>
     */
    public static function oldIssues(): iterable
    {
        yield 'assignee without email' => [self::OLD_ISSUE];
        $issue = self::OLD_ISSUE;
        unset($issue['assigned_to']);
        yield 'no assignee' => [$issue];
    }

    /**
     * @param array<string, mixed> $issue
     */
    #[\PHPUnit\Framework\Attributes\DataProvider('oldIssues')]
    public function testIssueWithoutNewFields(array $issue): void
    {
        $card = $this->boardCard($issue);
        $listed = $this->twig->render('_partials/row/issue.html.twig', ['issue' => Issue::fromDocument($issue), 'size' => 'l']);

        // The card of a sprint board shows the assignee, the row the author
        self::assertSame(isset($issue['assigned_to']), str_contains($card, 'Benjamin Kott'));
        self::assertStringContainsString('Benni Mack', $listed);
    }

    public function testIssueShowsTheAvatarsOfTheUserIndex(): void
    {
        $this->avatars(['forge:2' => md5('benjamin@example.org')]);

        $card = $this->boardCard(self::OLD_ISSUE);
        $listed = $this->twig->render('_partials/row/issue.html.twig', ['issue' => Issue::fromDocument(self::OLD_ISSUE), 'size' => 'l']);

        // The assignee has one, the author none: the placeholder
        self::assertSame(1, substr_count($card, 'class="avatar"'));
        self::assertStringContainsString('https://www.gravatar.com/avatar/' . md5('benjamin@example.org'), $card);
        self::assertStringContainsString('https://www.gravatar.com/avatar/' . md5('') . '?s=40&amp;d=mp', $listed);
    }

    public function testAnEmailAnOldIssueKeptShowsNoAvatarOfItsOwn(): void
    {
        $issue = self::OLD_ISSUE;
        $issue['assigned_to']['email'] = 'benjamin@example.org';

        $html = $this->boardCard($issue);

        // Only the index "user" gives the avatars, the email stays in the document
        self::assertStringNotContainsString(md5('benjamin@example.org'), $html);
    }

    /**
     * A change as a card of the review board, see templates/sprint/_review_card.html.twig.
     *
     * @param array<string, mixed> $change
     */
    private function reviewCard(array $change): string
    {
        return $this->twig->render('sprint/_review_card.html.twig', ['change' => Change::fromDocument($change)]);
    }

    /**
     * An issue as a card of a sprint board, see templates/sprint/_board_card.html.twig.
     *
     * @param array<string, mixed> $issue
     */
    private function boardCard(array $issue): string
    {
        return $this->twig->render('sprint/_board_card.html.twig', [
            'card' => new Card(Issue::fromDocument($issue), BoardColumnEnum::OPEN),
        ]);
    }

    /**
     * @param array<string, string> $avatars hashes by "forge:<number>" and "gerrit:<number>"
     */
    private function avatars(array $avatars): void
    {
        $cache = self::getContainer()->get('cache.app');
        $cache->delete(self::AVATARS_CACHE_KEY);
        $cache->get(self::AVATARS_CACHE_KEY, static fn (): array => $avatars);
    }
}
