<?php
/**
 * RequestDesk Blog - Podcast Episode Grid Collection
 *
 * @category  RequestDesk
 * @package   RequestDesk_Blog
 */

declare(strict_types=1);

// phpcs:disable Generic.Files.LineLength.TooLong

namespace RequestDesk\Blog\Model\ResourceModel\Podcast\Episode\Grid;

use Magento\Framework\View\Element\UiComponent\DataProvider\SearchResult;

/**
 * Posts that are podcast episodes, with their show, for the admin grid.
 */
class Collection extends SearchResult
{
    /**
     * Join the post and the show to the episode.
     *
     * @return $this
     */
    protected function _initSelect()
    {
        parent::_initSelect();
        $this->getSelect()
            ->join(
                ['post' => $this->getTable('requestdesk_blog_post')],
                'post.post_id = main_table.post_id',
                ['title', 'status', 'created_at']
            )
            ->joinLeft(
                ['podcast_show' => $this->getTable('requestdesk_blog_podcast_show')],
                'podcast_show.show_id = main_table.show_id',
                ['show_name' => 'name']
            );

        // These names exist in more than one joined table.
        $this->addFilterToMap('post_id', 'main_table.post_id');
        $this->addFilterToMap('show_id', 'main_table.show_id');
        $this->addFilterToMap('title', 'post.title');
        $this->addFilterToMap('status', 'post.status');
        $this->addFilterToMap('created_at', 'post.created_at');

        return $this;
    }
}
