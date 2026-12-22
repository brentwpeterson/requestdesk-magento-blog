<?php
/**
 * RequestDesk Blog - Podcast Show Resource Model
 *
 * @category  RequestDesk
 * @package   RequestDesk_Blog
 */

declare(strict_types=1);

// phpcs:disable Generic.Files.LineLength.TooLong

namespace RequestDesk\Blog\Model\ResourceModel\Podcast;

use Magento\Framework\Model\ResourceModel\Db\AbstractDb;

/**
 * Podcast show storage.
 */
class Show extends AbstractDb
{
    /**
     * Initialize main table
     *
     * @return void
     */
    protected function _construct(): void
    {
        $this->_init('requestdesk_blog_podcast_show', 'show_id');
    }
}
