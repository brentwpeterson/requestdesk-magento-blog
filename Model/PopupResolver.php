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

namespace RequestDesk\Blog\Model;

use RequestDesk\Blog\Model\Popup\PathMatcher;
use RequestDesk\Blog\Model\ResourceModel\Popup\CollectionFactory;

/**
 * Decides which popups belong on a page. The browser then opens at most one.
 */
class PopupResolver
{
    /**
     * @param CollectionFactory $collectionFactory
     * @param PathMatcher $pathMatcher
     */
    public function __construct(
        private readonly CollectionFactory $collectionFactory,
        private readonly PathMatcher $pathMatcher
    ) {
    }

    /**
     * Popups for a page, in the order they win.
     *
     * @param int $storeId
     * @param string $action Full action name, for example catalog_category_view
     * @param string $path Address the visitor asked for, without the store code
     * @param int[] $categoryIds The category shown, or the categories of the product shown
     * @return Popup[]
     */
    public function resolve(int $storeId, string $action, string $path, array $categoryIds = []): array
    {
        if ($this->isCheckout($action)) {
            return [];
        }

        $collection = $this->collectionFactory->create();
        $collection->addFieldToFilter('status', 1);
        $collection->setOrder('sort_order', 'ASC');
        $collection->setOrder('popup_id', 'DESC');

        $matches = [];
        foreach ($collection->getItems() as $popup) {
            if ($popup->isLive()
                && $popup->isInStore($storeId)
                && $this->isOnPage($popup, $action, $path, $categoryIds)
            ) {
                $matches[] = $popup;
            }
        }

        return $matches;
    }

    /**
     * Whether the popup's page rule matches.
     *
     * @param Popup $popup
     * @param string $action
     * @param string $path
     * @param int[] $categoryIds
     * @return bool
     */
    private function isOnPage(Popup $popup, string $action, string $path, array $categoryIds): bool
    {
        return match ((string) $popup->getData('applies_to')) {
            Popup::APPLIES_TO_ALL => true,
            Popup::APPLIES_TO_HOME => $action === 'cms_index_index' || trim($path, '/') === '',
            Popup::APPLIES_TO_BLOG => str_starts_with($action, 'blog_'),
            Popup::APPLIES_TO_SELECTED => array_intersect($categoryIds, $popup->getCategoryIds()) !== []
                || $this->pathMatcher->matches($path, $popup->getUrlPaths()),
            default => false,
        };
    }

    /**
     * No popup interrupts somebody who is paying. The cart page is not checkout.
     *
     * Matches by name so that third-party checkouts are covered too.
     *
     * @param string $action
     * @return bool
     */
    private function isCheckout(string $action): bool
    {
        return str_contains($action, 'multishipping')
            || (str_contains($action, 'checkout') && !str_starts_with($action, 'checkout_cart_'));
    }
}
