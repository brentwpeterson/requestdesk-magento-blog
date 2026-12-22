<?php
/**
 * RequestDesk Blog - Podcast Show Collection
 *
 * @category  RequestDesk
 * @package   RequestDesk_Blog
 */

declare(strict_types=1);

// phpcs:disable Generic.Files.LineLength.TooLong

namespace RequestDesk\Blog\Model\ResourceModel\Podcast\Show;

use Magento\Framework\Model\ResourceModel\Db\Collection\AbstractCollection;
use RequestDesk\Blog\Model\Podcast\Show;
use RequestDesk\Blog\Model\ResourceModel\Podcast\Show as ShowResource;

/**
 * Podcast shows.
 */
class Collection extends AbstractCollection
{
    /**
     * @var string
     */
    protected $_idFieldName = 'show_id';

    /**
     * Initialize collection
     *
     * @return void
     */
    protected function _construct(): void
    {
        $this->_init(Show::class, ShowResource::class);
    }
}
