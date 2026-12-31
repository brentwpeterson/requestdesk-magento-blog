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

namespace RequestDesk\Blog\Cron;

use RequestDesk\Blog\Model\ResourceModel\Popup as PopupResource;
use RequestDesk\Blog\Model\ResourceModel\Popup\CollectionFactory;

/**
 * Purges cached pages when a popup reaches its start or end date.
 *
 * The dates are checked as a page renders, but a cached page is not rendered
 * again, so without this it would keep showing the old state. is_live holds the
 * last state seen, which means a missed run is caught by the next one. Saving
 * the model purges the pages, see Popup::CACHE_TAG.
 */
class RefreshPopups
{
    /**
     * @param CollectionFactory $collectionFactory
     * @param PopupResource $popupResource
     */
    public function __construct(
        private readonly CollectionFactory $collectionFactory,
        private readonly PopupResource $popupResource
    ) {
    }

    /**
     * Execute cron job
     *
     * @return void
     */
    public function execute(): void
    {
        foreach ($this->collectionFactory->create()->getItems() as $popup) {
            $isLive = (int) $popup->isLive();
            if ((int) $popup->getData('is_live') !== $isLive) {
                $popup->setData('is_live', $isLive);
                $this->popupResource->save($popup);
            }
        }
    }
}
