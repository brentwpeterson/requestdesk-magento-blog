<?php
/**
 * Copyright © RequestDesk. All rights reserved.
 * See LICENSE.txt for license details.
 */
declare(strict_types=1);

namespace RequestDesk\Blog\Test\Unit\Model\Podcast;

use PHPUnit\Framework\TestCase;
use RequestDesk\Blog\Model\Podcast\Player;

/**
 * What each kind of pasted link turns into.
 */
class PlayerTest extends TestCase
{
    /**
     * @dataProvider videoLinks
     */
    public function testVideo(string $url, ?string $type, ?string $src = null): void
    {
        $player = (new Player())->video($url);
        $this->assertSame($type, $player['type'] ?? null);
        $this->assertSame($src, $player['src'] ?? null);
    }

    public static function videoLinks(): array
    {
        $youtube = 'https://www.youtube.com/embed/AanoKp5GRqk';
        return [
            'watch' => ['https://www.youtube.com/watch?v=AanoKp5GRqk', 'iframe', $youtube],
            'watch, id not first' => ['https://www.youtube.com/watch?app=desktop&v=AanoKp5GRqk&t=3', 'iframe', $youtube],
            'short' => ['https://youtu.be/AanoKp5GRqk?si=x', 'iframe', $youtube],
            'embed' => ['https://www.youtube.com/embed/AanoKp5GRqk?si=x', 'iframe', $youtube],
            'vimeo' => ['https://vimeo.com/12345', 'iframe', 'https://player.vimeo.com/video/12345'],
            'file' => ['https://x.test/a.mp4?v=1', 'file', 'https://x.test/a.mp4?v=1'],
            'page' => ['https://x.test/watch', 'link', 'https://x.test/watch'],
            'script' => ['javascript:alert(1)', null],
            'empty' => ['', null],
        ];
    }

    public function testAudio(): void
    {
        $player = new Player();
        $this->assertSame(
            ['type' => 'iframe', 'src' => 'https://share.transistor.fm/e/abc123'],
            $player->audio('https://share.transistor.fm/s/abc123')
        );
        $this->assertSame('file', $player->audio('https://media.test/x.mp3')['type']);
        $this->assertNull($player->audio(''));
    }

    public function testOnlyTheSameVideoIsLeftOutOfTheText(): void
    {
        $same = '<p>a</p><iframe width="1" src="https://www.youtube.com/embed/AanoKp5GRqk?si=1" allowfullscreen></iframe><p>b</p>';
        $other = '<iframe src="https://www.youtube.com/embed/06naXLKXBTQ"></iframe>';
        $player = new Player();

        $this->assertSame(
            '<p>a</p><p>b</p>' . $other,
            $player->removeEmbedded($same . $other, 'https://youtu.be/AanoKp5GRqk')
        );
        $this->assertSame($same, $player->removeEmbedded($same, ''));
    }
}
