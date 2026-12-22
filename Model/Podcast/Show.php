<?php
/**
 * RequestDesk Blog - Podcast Show Model
 *
 * @category  RequestDesk
 * @package   RequestDesk_Blog
 */

declare(strict_types=1);

// phpcs:disable Generic.Files.LineLength.TooLong

namespace RequestDesk\Blog\Model\Podcast;

use Magento\Framework\DataObject\IdentityInterface;
use Magento\Framework\Model\AbstractModel;
use RequestDesk\Blog\Model\BlogCache;
use RequestDesk\Blog\Model\ResourceModel\Podcast\Show as ShowResource;

/**
 * A group of episodes, shown under its own heading on the podcast page.
 */
class Show extends AbstractModel implements IdentityInterface
{
    /**
     * Initialize resource model
     *
     * @return void
     */
    protected function _construct(): void
    {
        $this->_init(ShowResource::class);
    }

    /**
     * Cache tag, so saving a show refreshes the podcast page.
     *
     * @return string[]
     */
    public function getIdentities(): array
    {
        return [BlogCache::TAG];
    }
}
