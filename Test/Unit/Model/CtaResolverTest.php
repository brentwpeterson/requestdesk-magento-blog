<?php
/**
 * Copyright © RequestDesk. All rights reserved.
 * See LICENSE.txt for license details.
 */
declare(strict_types=1);

// phpcs:disable Generic.Files.LineLength.TooLong

namespace RequestDesk\Blog\Test\Unit\Model;

use PHPUnit\Framework\TestCase;
use RequestDesk\Blog\Model\Cta;
use RequestDesk\Blog\Model\CtaResolver;
use RequestDesk\Blog\Model\PostCategoryResolver;
use RequestDesk\Blog\Model\ResourceModel\Cta\Collection;
use RequestDesk\Blog\Model\ResourceModel\Cta\CollectionFactory;
use RequestDesk\Blog\Model\TagResolver;

/**
 * Which call to action a post shows. Post 5 is in category 10 and has tag 20.
 */
class CtaResolverTest extends TestCase
{
    private const POST = 5;

    public function testRulesPickTheFirstMatch(): void
    {
        $ctas = [
            $this->cta(1, ['applies_to' => 'selected', 'category_ids' => '1,100']),
            $this->cta(2, ['applies_to' => 'selected', 'category_ids' => '3,10']),
            $this->cta(3),
        ];

        $this->assertSame(2, $this->resolve($ctas, null));
    }

    public function testTagAndPostRulesMatch(): void
    {
        $this->assertSame(1, $this->resolve([$this->cta(1, ['applies_to' => 'selected', 'tag_ids' => '20'])], null));
        $this->assertSame(1, $this->resolve([$this->cta(1, ['applies_to' => 'selected', 'post_ids' => '5'])], null));
        $this->assertNull($this->resolve([$this->cta(1, ['applies_to' => 'selected', 'post_ids' => '55'])], null));
    }

    public function testTheDefaultFillsInOnlyWhenNothingElseMatches(): void
    {
        $default = $this->cta(1, ['applies_to' => 'default']);
        $match = $this->cta(2, ['applies_to' => 'selected', 'category_ids' => '10']);
        $other = $this->cta(3, ['applies_to' => 'selected', 'category_ids' => '99']);

        $this->assertSame(2, $this->resolve([$default, $match], null));
        $this->assertSame(1, $this->resolve([$default, $other], null));
        $this->assertSame(1, $this->resolve([$default, $other], 77));
        $this->assertNull($this->resolve([$default], Cta::POST_NONE));
    }

    public function testNoneOnThePostWins(): void
    {
        $this->assertNull($this->resolve([$this->cta(1)], Cta::POST_NONE));
    }

    public function testANamedOneIgnoresItsRules(): void
    {
        $ctas = [$this->cta(1), $this->cta(2, ['applies_to' => 'selected', 'category_ids' => '99'])];

        $this->assertSame(2, $this->resolve($ctas, 2));
    }

    public function testANamedOneThatEndedOrIsGoneFallsBackToTheRules(): void
    {
        $ctas = [$this->cta(1), $this->cta(2, ['end_at' => '2020-01-01 00:00:00'])];

        $this->assertSame(1, $this->resolve($ctas, 2));
        $this->assertSame(1, $this->resolve($ctas, 77));
    }

    public function testOnlyLiveOnesShow(): void
    {
        $this->assertNull($this->resolve([$this->cta(1, ['start_at' => '2999-01-01 00:00:00'])], null));
        $this->assertNull($this->resolve([$this->cta(1, ['end_at' => '2020-01-01 00:00:00'])], null));
        $this->assertNull($this->resolve([$this->cta(1, ['status' => 0])], null));
        $this->assertSame(1, $this->resolve(
            [$this->cta(1, ['start_at' => '2020-01-01 00:00:00', 'end_at' => '2999-01-01 00:00:00'])],
            null
        ));
    }

    private function resolve(array $ctas, ?int $choice): ?int
    {
        $collection = $this->createMock(Collection::class);
        $collection->method('getItems')->willReturn($ctas);
        $factory = $this->getMockBuilder(CollectionFactory::class)
            ->disableOriginalConstructor()->onlyMethods(['create'])->getMock();
        $factory->method('create')->willReturn($collection);
        $categories = $this->createMock(PostCategoryResolver::class);
        $categories->method('getCategoryIdsForPost')->willReturn([10]);
        $tags = $this->createMock(TagResolver::class);
        $tags->method('getTagIdsForPost')->willReturn([20]);

        $cta = (new CtaResolver($factory, $categories, $tags))->resolve(self::POST, $choice);
        return $cta === null ? null : (int) $cta->getData('cta_id');
    }

    private function cta(int $id, array $data = []): Cta
    {
        $cta = $this->getMockBuilder(Cta::class)->disableOriginalConstructor()->onlyMethods(['getId'])->getMock();
        $cta->method('getId')->willReturn($id);
        $cta->setData($data + ['cta_id' => $id, 'status' => 1, 'applies_to' => 'all']);
        return $cta;
    }
}
