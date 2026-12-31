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

use Magento\Framework\DataObject\IdentityInterface;
use Magento\Framework\Model\AbstractModel;
use RequestDesk\Blog\Model\ResourceModel\Popup as PopupResource;

/**
 * A popup shown on storefront pages.
 *
 * The server prints every popup that matches the page, closed. view/frontend/web/js/popup.js
 * decides in the browser which one opens and when, because the page itself comes
 * from the full page cache and is the same for every visitor.
 */
class Popup extends AbstractModel implements IdentityInterface
{
    /**
     * Its own tag, not BlogCache::TAG: popups sit on every page, and sharing the
     * blog's tag would make each blog edit purge the whole store.
     */
    public const CACHE_TAG = 'rd_popup';

    public const APPLIES_TO_ALL = 'all';
    public const APPLIES_TO_HOME = 'home';
    public const APPLIES_TO_BLOG = 'blog';
    public const APPLIES_TO_SELECTED = 'selected';

    public const TRIGGER_LOAD = 'load';
    public const TRIGGER_DELAY = 'delay';
    public const TRIGGER_SCROLL = 'scroll';
    public const TRIGGER_EXIT = 'exit';

    public const FREQUENCY_ALWAYS = 'always';
    public const FREQUENCY_VISIT = 'visit';
    public const FREQUENCY_DAYS = 'days';
    public const FREQUENCY_ONCE = 'once';

    public const DEVICE_ALL = 'all';
    public const DEVICE_DESKTOP = 'desktop';
    public const DEVICE_MOBILE = 'mobile';

    /**
     * @inheritdoc
     */
    protected function _construct(): void
    {
        $this->_init(PopupResource::class);
    }

    /**
     * Whether it is enabled and inside its dates.
     *
     * @param string|null $now UTC datetime, the current time when omitted
     * @return bool
     */
    public function isLive(?string $now = null): bool
    {
        $now ??= gmdate('Y-m-d H:i:s');
        $start = (string) $this->getData('start_at');
        $end = (string) $this->getData('end_at');

        return (int) $this->getData('status') === 1
            && ($start === '' || $start <= $now)
            && ($end === '' || $end > $now);
    }

    /**
     * Whether it is shown in a store view.
     *
     * @param int $storeId
     * @return bool
     */
    public function isInStore(int $storeId): bool
    {
        $storeIds = array_map('intval', explode(',', (string) $this->getData('store_ids')));

        return in_array(0, $storeIds, true) || in_array($storeId, $storeIds, true);
    }

    /**
     * Product category ids of the "selected pages" rule.
     *
     * @return int[]
     */
    public function getCategoryIds(): array
    {
        return array_values(array_filter(array_map('intval', explode(',', (string) $this->getData('category_ids')))));
    }

    /**
     * Page addresses of the "selected pages" rule.
     *
     * @return string[]
     */
    public function getUrlPaths(): array
    {
        return array_values(array_filter(array_map('trim', explode("\n", (string) $this->getData('url_paths')))));
    }

    /**
     * Cache tag for full page cache invalidation.
     *
     * @return string[]
     */
    public function getIdentities(): array
    {
        return [self::CACHE_TAG];
    }
}
