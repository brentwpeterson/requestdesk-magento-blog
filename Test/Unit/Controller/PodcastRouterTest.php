<?php
/**
 * Copyright © RequestDesk. All rights reserved.
 * See LICENSE.txt for license details.
 */
declare(strict_types=1);

namespace RequestDesk\Blog\Test\Unit\Controller;

use Magento\Framework\App\ActionFactory;
use Magento\Framework\App\ActionInterface;
use Magento\Framework\App\Request\Http;
use PHPUnit\Framework\TestCase;
use RequestDesk\Blog\Controller\Podcastpage\Index;
use RequestDesk\Blog\Controller\PodcastRouter;
use RequestDesk\Blog\Model\PodcastConfig;

/**
 * The podcast page answers one address, and only while it is switched on.
 */
class PodcastRouterTest extends TestCase
{
    public function testItServesThePageItselfRatherThanForwarding(): void
    {
        // A forward runs the routers again, and a category that owns the same
        // address would win the second round.
        $factory = $this->createMock(ActionFactory::class);
        $factory->expects($this->once())->method('create')->with(Index::class)
            ->willReturn($this->createMock(ActionInterface::class));

        $this->assertNotNull($this->router($factory, true)->match($this->request('/podcasts')));
    }

    public function testEverythingElsePassesThrough(): void
    {
        $factory = $this->createMock(ActionFactory::class);
        $factory->expects($this->never())->method('create');

        $this->assertNull($this->router($factory, true)->match($this->request('/')));
        $this->assertNull($this->router($factory, true)->match($this->request('/podcasts/more')));
        $this->assertNull($this->router($factory, false)->match($this->request('/podcasts')));
    }

    private function router(ActionFactory $factory, bool $enabled): PodcastRouter
    {
        $config = $this->createMock(PodcastConfig::class);
        $config->method('isPageEnabled')->willReturn($enabled);
        $config->method('getUrlPath')->willReturn('podcasts');

        return new PodcastRouter($factory, $config);
    }

    private function request(string $path): Http
    {
        $request = $this->createMock(Http::class);
        $request->method('getPathInfo')->willReturn($path);
        foreach (['setModuleName', 'setRouteName', 'setControllerName', 'setActionName', 'setAlias'] as $method) {
            $request->method($method)->willReturnSelf();
        }

        return $request;
    }
}
