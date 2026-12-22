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

namespace RequestDesk\Blog\Model\Source;

use Magento\Framework\Data\OptionSourceInterface;
use RequestDesk\Blog\Model\ResourceModel\Post\CollectionFactory;

/**
 * Existing blog posts, newest first.
 */
class Posts implements OptionSourceInterface
{
    /**
     * @param CollectionFactory $postCollectionFactory
     */
    public function __construct(
        private readonly CollectionFactory $postCollectionFactory
    ) {
    }

    /**
     * @inheritdoc
     */
    public function toOptionArray(): array
    {
        $collection = $this->postCollectionFactory->create();
        // The bodies are not needed here and run to megabytes on a large blog.
        $collection->addFieldToSelect(['post_id', 'title']);
        $collection->setOrder('created_at', 'DESC');

        $options = [];
        foreach ($collection->getItems() as $post) {
            $options[] = ['value' => (int) $post->getId(), 'label' => (string) $post->getData('title')];
        }
        return $options;
    }
}
