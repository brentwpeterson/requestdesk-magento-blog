<?php
/**
 * Copyright © RequestDesk. All rights reserved.
 * See LICENSE.txt for license details.
 */
declare(strict_types=1);

namespace RequestDesk\Blog\Test\Unit\Model\Podcast;

use Magento\Framework\App\ResourceConnection;
use Magento\Framework\Exception\LocalizedException;
use PHPUnit\Framework\TestCase;
use RequestDesk\Blog\Model\BlogCache;
use RequestDesk\Blog\Model\Podcast\EpisodeStorage;
use RequestDesk\Blog\Model\Podcast\Importer;
use RequestDesk\Blog\Model\Podcast\Player;

/**
 * Reading an episode from the post form and from an existing post.
 */
class EpisodeDetailsTest extends TestCase
{
    public function testNoShowMeansNotAnEpisode(): void
    {
        $this->assertNull($this->storage()->read(['show_id' => '', 'season' => '2']));
        $this->assertNull($this->storage()->read([]));
    }

    public function testEmptyFieldsAreStoredAsNothing(): void
    {
        $this->assertSame(
            [
                'show_id' => 3,
                'season' => 2,
                'episode_number' => null,
                'video_url' => 'https://youtu.be/AanoKp5GRqk',
                'audio_url' => null,
                'guest' => 'Noah Oken-Berg',
                'transcript' => null,
            ],
            $this->storage()->read([
                'show_id' => '3',
                'season' => '2',
                'video_url' => ' https://youtu.be/AanoKp5GRqk ',
                'guest' => ' Noah Oken-Berg ',
            ])
        );
    }

    public function testAnUnsafeLinkIsRefused(): void
    {
        $this->expectException(LocalizedException::class);
        $this->storage()->read(['show_id' => '3', 'video_url' => 'javascript:alert(1)']);
    }

    public function testAWordAsSeasonIsRefused(): void
    {
        $this->expectException(LocalizedException::class);
        $this->storage()->read(['show_id' => '3', 'season' => 'two']);
    }

    /**
     * @dataProvider titles
     */
    public function testReadTitle(string $title, ?int $season, ?int $number): void
    {
        $this->assertSame(
            ['season' => $season, 'episode_number' => $number],
            $this->importer()->readTitle($title)
        );
    }

    public static function titles(): array
    {
        return [
            ['Interview with Noah Oken-Berg Opens Season 2 | S02E01', 2, 1],
            ['Episode 11: Fridberg (JetRails)', 1, 11],
            [' Episode 6: Slava Kravchuk', 1, 6],
            ['Town Hall Q4 2025', null, null],
        ];
    }

    public function testReadVideoPrefersThePlayerOverALink(): void
    {
        $content = '<a href="https://youtu.be/06naXLKXBTQ">other</a>'
            . '&lt;iframe src="https://www.youtube.com/embed/AanoKp5GRqk?si=1"&gt;&lt;/iframe&gt;';

        $this->assertSame('https://www.youtube.com/watch?v=AanoKp5GRqk', $this->importer()->readVideo($content));
        $this->assertNull($this->importer()->readVideo('<p>text</p>'));
    }

    private function storage(): EpisodeStorage
    {
        return new EpisodeStorage(
            $this->createMock(ResourceConnection::class),
            new Player(),
            $this->createMock(BlogCache::class)
        );
    }

    private function importer(): Importer
    {
        return new Importer($this->createMock(ResourceConnection::class), $this->storage(), new Player());
    }
}
