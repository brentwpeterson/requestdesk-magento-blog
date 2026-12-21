<?php
/**
 * Copyright © RequestDesk. All rights reserved.
 * See LICENSE.txt for license details.
 */
declare(strict_types=1);

namespace RequestDesk\Blog\Test\Unit\Console\Command;

use Magento\Framework\App\ResourceConnection;
use Magento\Framework\App\State;
use Magento\Framework\DB\Adapter\AdapterInterface;
use Magento\Framework\DB\Select;
use PHPUnit\Framework\MockObject\MockObject;
use PHPUnit\Framework\TestCase;
use RequestDesk\Blog\Api\PostRepositoryInterface;
use RequestDesk\Blog\Console\Command\MigrateAmastyCommand;
use RequestDesk\Blog\Model\AmastyCategoryImporter;
use RequestDesk\Blog\Model\AuthorResolver;
use RequestDesk\Blog\Model\PostCategoryResolver;
use RequestDesk\Blog\Model\PostFactory;
use RequestDesk\Blog\Model\TagResolver;

/**
 * The 1.14.7 author avatar repair. Authors migrated earlier hold Amasty's bare
 * avatar file name ("artur.jpeg"), which resolves to /media/artur.jpeg and 404s
 * because migrate-media copied the file to pub/media/blog. Same safety rule as
 * the post image repair: move only what still holds the Amasty value, and do
 * nothing on a second run.
 */
class MigrateAmastyAuthorAvatarTest extends TestCase
{
    /** @var AdapterInterface&MockObject */
    private AdapterInterface $connection;

    /** @var MigrateAmastyCommand */
    private MigrateAmastyCommand $command;

    protected function setUp(): void
    {
        $this->connection = $this->createMock(AdapterInterface::class);

        $select = $this->createMock(Select::class);
        $select->method('from')->willReturnSelf();
        $select->method('where')->willReturnSelf();
        $select->method('limit')->willReturnSelf();
        $this->connection->method('select')->willReturn($select);

        $resource = $this->createMock(ResourceConnection::class);
        $resource->method('getConnection')->willReturn($this->connection);
        $resource->method('getTableName')->willReturnArgument(0);

        $this->command = new MigrateAmastyCommand(
            $this->createMock(State::class),
            $resource,
            $this->createMock(PostRepositoryInterface::class),
            $this->createMock(PostFactory::class),
            $this->createMock(TagResolver::class),
            $this->createMock(AuthorResolver::class),
            $this->createMock(AmastyCategoryImporter::class),
            $this->createMock(PostCategoryResolver::class)
        );
    }

    private function backfill(string $name, string $sourceAvatar, bool $dryRun = false): bool
    {
        $reflection = new \ReflectionMethod(MigrateAmastyCommand::class, 'backfillAuthorAvatar');
        $reflection->setAccessible(true);

        return $reflection->invoke($this->command, $name, $sourceAvatar, $dryRun);
    }

    public function testABareAmastyAvatarIsMovedToBlog(): void
    {
        $this->connection->method('fetchRow')->willReturn(['author_id' => 7, 'avatar' => 'artur.jpeg']);
        $this->connection->expects($this->once())
            ->method('update')
            ->with('requestdesk_blog_author', ['avatar' => 'blog/artur.jpeg'], ['author_id = ?' => 7]);

        $this->assertTrue($this->backfill('Artur Fridberg', 'artur.jpeg'));
    }

    public function testAnAvatarUnderTheAmastyFolderIsMovedToBlog(): void
    {
        $this->connection->method('fetchRow')->willReturn(['author_id' => 7, 'avatar' => 'amasty/blog/artur.jpeg']);
        $this->connection->expects($this->once())
            ->method('update')
            ->with('requestdesk_blog_author', ['avatar' => 'blog/artur.jpeg'], ['author_id = ?' => 7]);

        $this->assertTrue($this->backfill('Artur Fridberg', 'amasty/blog/artur.jpeg'));
    }

    /**
     * An avatar uploaded in the admin after the migration no longer matches the
     * Amasty value. It is not ours to move.
     */
    public function testAnAvatarUploadedSinceIsLeftAlone(): void
    {
        $this->connection->method('fetchRow')->willReturn(['author_id' => 7, 'avatar' => 'requestdesk/blog/author/new.jpg']);
        $this->connection->expects($this->never())->method('update');

        $this->assertFalse($this->backfill('Artur Fridberg', 'artur.jpeg'));
    }

    public function testASecondRunIsANoOp(): void
    {
        $this->connection->method('fetchRow')->willReturn(['author_id' => 7, 'avatar' => 'blog/artur.jpeg']);
        $this->connection->expects($this->never())->method('update');

        $this->assertFalse($this->backfill('Artur Fridberg', 'artur.jpeg'));
    }

    public function testAnAuthorWithNoAmastyAvatarIsNotLookedUp(): void
    {
        $this->connection->expects($this->never())->method('fetchRow');
        $this->connection->expects($this->never())->method('update');

        $this->assertFalse($this->backfill('Artur Fridberg', ''));
    }

    public function testAnAuthorWeNeverCreatedIsLeftAlone(): void
    {
        $this->connection->method('fetchRow')->willReturn(false);
        $this->connection->expects($this->never())->method('update');

        $this->assertFalse($this->backfill('Nobody', 'artur.jpeg'));
    }

    public function testDryRunReportsWithoutWriting(): void
    {
        $this->connection->method('fetchRow')->willReturn(['author_id' => 7, 'avatar' => 'artur.jpeg']);
        $this->connection->expects($this->never())->method('update');

        $this->assertTrue($this->backfill('Artur Fridberg', 'artur.jpeg', true));
    }
}
