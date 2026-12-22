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

namespace RequestDesk\Blog\Model\Cta\Source;

use Magento\Framework\Data\OptionSourceInterface;
use RequestDesk\Blog\Model\Cta;
use RequestDesk\Blog\Model\ResourceModel\Cta\CollectionFactory;

/**
 * The post form's Call to Action choices: follow the rules, none, or one by name.
 */
class PostChoice implements OptionSourceInterface
{
    /**
     * @param CollectionFactory $collectionFactory
     */
    public function __construct(
        private readonly CollectionFactory $collectionFactory
    ) {
    }

    /**
     * @inheritdoc
     */
    public function toOptionArray(): array
    {
        $options = [
            ['value' => '', 'label' => __('Automatic (follow the rules)')],
            ['value' => (string) Cta::POST_NONE, 'label' => __('None')],
        ];

        $collection = $this->collectionFactory->create();
        $collection->setOrder('name', 'ASC');
        foreach ($collection->getItems() as $cta) {
            $options[] = ['value' => (string) $cta->getId(), 'label' => (string) $cta->getData('name')];
        }

        return $options;
    }
}
