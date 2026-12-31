<?php

declare(strict_types=1);

namespace SmartCircle\Tests\Unit;

use PHPUnit\Framework\TestCase;
use SmartCircle\Application\Community\DiscussionService;
use SmartCircle\Application\Members\MemberRemovalService;
use SmartCircle\Application\Moderation\ModerationService;
use SmartCircle\Data\Repositories\MemberRepository;

final class RemovalTest extends TestCase
{
    public function testTypedConfirmationIgnoresOnlyCapitalsAndSpaces(): void
    {
        self::assertTrue(MemberRemovalService::matches('  chikondi   BANDA ', 'Chikondi Banda'));
        self::assertFalse(MemberRemovalService::matches('Chikondi', 'Chikondi Banda'));
        self::assertFalse(MemberRemovalService::matches('', ''), 'never confirms an empty name');
    }

    public function testSummaryLeavesOutWhatIsZero(): void
    {
        self::assertSame(['2 topic requests'], MemberRemovalService::describe(['requests' => 2, 'messages' => 0], ['messages', 'requests', 'photos']));
    }

    public function testRemovedMessagesAndLinks(): void
    {
        self::assertTrue(ModerationService::isRemoved('message', ['body' => '']));
        self::assertFalse(ModerationService::isRemoved('message', ['body' => '0']));
        self::assertFalse(ModerationService::isRemoved('comment', ['status' => 'hidden']));
        self::assertSame('/lessons/4#comment-9', ModerationService::link('comment', ['target_type' => 'lesson', 'target_id' => 4, 'id' => 9]));
        self::assertSame('/community/challenges/4', ModerationService::link('comment', ['target_type' => 'challenge', 'target_id' => 4, 'id' => 9]));
        self::assertSame('/alumni/community/7', ModerationService::link('community_reply', ['post_id' => 7, 'id' => 9]));
    }

    public function testRemovedPeopleHaveNoName(): void
    {
        foreach ([null, MemberRepository::FORMER] as $name) {
            self::assertSame('Former member', DiscussionService::displayName(['full_name' => $name, 'role' => 'student', 'author_form' => 3]));
        }
    }
}
