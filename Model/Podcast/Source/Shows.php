<?php
/**
 * RequestDesk Blog - Podcast Show Options
 *
 * @category  RequestDesk
 * @package   RequestDesk_Blog
 */

declare(strict_types=1);

// phpcs:disable Generic.Files.LineLength.TooLong

namespace RequestDesk\Blog\Model\Podcast\Source;

use Magento\Framework\Data\OptionSourceInterface;
use RequestDesk\Blog\Model\ResourceModel\Podcast\Show\CollectionFactory;

/**
 * Shows for the episode grid's filter.
 */
class Shows implements OptionSourceInterface
{
    /**
     * @param CollectionFactory $collectionFactory
     */
    public function __construct(
        private readonly CollectionFactory $collectionFactory
    ) {
    }

    /**
     * Options, in the order the podcast page lists them
     *
     * @return array<int, array{value:string, label:string}>
     */
    public function toOptionArray(): array
    {
        $options = [];
        foreach ($this->collectionFactory->create()->setOrder('sort_order', 'ASC') as $show) {
            $options[] = ['value' => (string) $show->getId(), 'label' => (string) $show->getData('name')];
        }

        return $options;
    }
}
