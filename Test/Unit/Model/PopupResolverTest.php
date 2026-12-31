<?php
/**
 * Copyright (c) 2025 Content Basis LLC
 *
 * This source file is subject to the Open Software License (OSL 3.0)
 * that is bundled with this package in the file LICENSE.txt.
 * It is also available at https://opensource.org/licenses/OSL-3.0
 *
 * @category  RequestDesk
 * @package   RequestDesk_Blog
 * @author    Content Basis LLC
 * @copyright Copyright (c) 2025 Content Basis LLC
 * @license   https://opensource.org/licenses/OSL-3.0 Open Software License 3.0
 */
declare(strict_types=1);

namespace RequestDesk\Blog\Test\Unit\Model;

use PHPUnit\Framework\TestCase;
use RequestDesk\Blog\Model\Popup;
use RequestDesk\Blog\Model\Popup\PathMatcher;
use RequestDesk\Blog\Model\PopupResolver;
use RequestDesk\Blog\Model\ResourceModel\Popup\Collection;
use RequestDesk\Blog\Model\ResourceModel\Popup\CollectionFactory;

/**
 * Which popups a page gets.
 */
class PopupResolverTest extends TestCase
{
    public function testEveryMatchIsReturnedInOrder(): void
    {
        $popups = [$this->popup(1), $this->popup(2, ['applies_to' => 'blog']), $this->popup(3)];

        $this->assertSame([1, 3], $this->resolve($popups, 'cms_page_view', '/about'));
        $this->assertSame([1, 2, 3], $this->resolve($popups, 'blog_post_view', '/blog/a-post'));
    }

    public function testHomePage(): void
    {
        $popups = [$this->popup(1, ['applies_to' => 'home'])];

        $this->assertSame([1], $this->resolve($popups, 'cms_index_index', '/'));
        $this->assertSame([], $this->resolve($popups, 'cms_page_view', '/about'));
    }

    public function testSelectedPagesMatchByAddressOrCategory(): void
    {
        $popups = [$this->popup(1, [
            'applies_to' => 'selected',
            'url_paths' => "/contact\n/services/*",
            'category_ids' => '10,11',
        ])];

        $this->assertSame([1], $this->resolve($popups, 'cms_page_view', '/services/seo'));
        $this->assertSame([1], $this->resolve($popups, 'catalog_category_view', '/shoes', [11]));
        $this->assertSame([], $this->resolve($popups, 'catalog_category_view', '/hats', [1]));
    }

    public function testNeverDuringCheckout(): void
    {
        $popups = [$this->popup(1)];

        foreach (['checkout_index_index', 'checkout_onepage_success', 'hyva_checkout_index_index',
            'multishipping_checkout_addresses'] as $action) {
            $this->assertSame([], $this->resolve($popups, $action, '/checkout'), $action);
        }
        $this->assertSame([1], $this->resolve($popups, 'checkout_cart_index', '/checkout/cart'));
    }

    public function testStoreViews(): void
    {
        $popups = [$this->popup(1, ['store_ids' => '2,3']), $this->popup(2, ['store_ids' => '1'])];

        $this->assertSame([2], $this->resolve($popups, 'cms_page_view', '/about'));
    }

    public function testOnlyLiveOnesShow(): void
    {
        $popups = [
            $this->popup(1, ['start_at' => '2999-01-01 00:00:00']),
            $this->popup(2, ['end_at' => '2020-01-01 00:00:00']),
            $this->popup(3, ['status' => 0]),
            $this->popup(4, ['start_at' => '2020-01-01 00:00:00', 'end_at' => '2999-01-01 00:00:00']),
        ];

        $this->assertSame([4], $this->resolve($popups, 'cms_page_view', '/about'));
    }

    private function resolve(array $popups, string $action, string $path, array $categoryIds = []): array
    {
        $collection = $this->createMock(Collection::class);
        $collection->method('getItems')->willReturn($popups);
        $factory = $this->getMockBuilder(CollectionFactory::class)
            ->disableOriginalConstructor()->onlyMethods(['create'])->getMock();
        $factory->method('create')->willReturn($collection);

        $found = (new PopupResolver($factory, new PathMatcher()))->resolve(1, $action, $path, $categoryIds);

        return array_map(static fn (Popup $popup): int => (int) $popup->getData('popup_id'), $found);
    }

    private function popup(int $id, array $data = []): Popup
    {
        $popup = $this->getMockBuilder(Popup::class)
            ->disableOriginalConstructor()->onlyMethods([])->getMock();
        $popup->setData($data + [
            'popup_id' => $id,
            'status' => 1,
            'applies_to' => 'all',
            'store_ids' => '0',
        ]);

        return $popup;
    }
}
