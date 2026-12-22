<?php
/**
 * RequestDesk Blog - Podcast Episode Storage
 *
 * @category  RequestDesk
 * @package   RequestDesk_Blog
 */

declare(strict_types=1);

// phpcs:disable Generic.Files.LineLength.TooLong

namespace RequestDesk\Blog\Model\Podcast;

use Magento\Framework\App\ResourceConnection;
use Magento\Framework\Exception\LocalizedException;
use RequestDesk\Blog\Api\Data\PostInterface;
use RequestDesk\Blog\Model\BlogCache;

/**
 * An episode is a blog post with a row here.
 *
 * The post keeps its title, text, picture, date and address, so making a post
 * an episode, or no longer one, never moves it.
 */
class EpisodeStorage
{
    public const TABLE = 'requestdesk_blog_podcast_episode';
    private const SHOW_TABLE = 'requestdesk_blog_podcast_show';
    private const POST_TABLE = 'requestdesk_blog_post';

    /** Default store scope; a post saved there shows on every store. */
    private const ALL_STORES = 0;

    /**
     * @param ResourceConnection $resource
     * @param Player $player
     * @param BlogCache $blogCache
     */
    public function __construct(
        private readonly ResourceConnection $resource,
        private readonly Player $player,
        private readonly BlogCache $blogCache
    ) {
    }

    /**
     * The episode row for a post with its show's name, or null.
     *
     * @param int $postId
     * @return array<string, mixed>|null
     */
    public function getForPost(int $postId): ?array
    {
        $connection = $this->resource->getConnection();
        $row = $connection->fetchRow(
            $connection->select()
                ->from(['e' => $this->resource->getTableName(self::TABLE)])
                ->joinLeft(
                    ['s' => $this->resource->getTableName(self::SHOW_TABLE)],
                    's.show_id = e.show_id',
                    ['show_name' => 's.name']
                )
                ->where('e.post_id = ?', $postId)
        );

        return $row ?: null;
    }

    /**
     * Ids of every post that is an episode.
     *
     * @return int[]
     */
    public function getPostIds(): array
    {
        $connection = $this->resource->getConnection();

        return array_map('intval', $connection->fetchCol(
            $connection->select()->from($this->resource->getTableName(self::TABLE), ['post_id'])
        ));
    }

    /**
     * Published episodes of enabled shows, newest first.
     *
     * @param int $storeId
     * @return array<int, array<string, mixed>>
     */
    public function getPublished(int $storeId): array
    {
        $connection = $this->resource->getConnection();

        return $connection->fetchAll(
            $connection->select()
                ->from(
                    ['e' => $this->resource->getTableName(self::TABLE)],
                    ['post_id', 'show_id', 'season', 'episode_number', 'guest', 'video_url', 'audio_url']
                )
                ->join(
                    ['p' => $this->resource->getTableName(self::POST_TABLE)],
                    'p.post_id = e.post_id',
                    ['title', 'url_key', 'featured_image', 'featured_image_alt', 'short_description', 'content', 'created_at', 'updated_at']
                )
                ->join(
                    ['s' => $this->resource->getTableName(self::SHOW_TABLE)],
                    's.show_id = e.show_id',
                    ['show_name' => 's.name', 'show_description' => 's.description']
                )
                ->where('p.status = ?', PostInterface::STATUS_PUBLISHED)
                ->where('p.store_id IN (?)', [self::ALL_STORES, $storeId])
                ->where('s.status = ?', 1)
                ->order(['p.created_at DESC', 'p.post_id DESC'])
        );
    }

    /**
     * Show ids in the order the podcast page lists them.
     *
     * @return int[]
     */
    public function getShowOrder(): array
    {
        $connection = $this->resource->getConnection();

        return array_map('intval', $connection->fetchCol(
            $connection->select()
                ->from($this->resource->getTableName(self::SHOW_TABLE), ['show_id'])
                ->where('status = ?', 1)
                ->order(['sort_order ASC', 'show_id ASC'])
        ));
    }

    /**
     * Check the form's fields and shape them for the table.
     *
     * @param array $data
     * @return array<string, mixed>|null null when the post is not an episode
     * @throws LocalizedException
     */
    public function read(array $data): ?array
    {
        $showId = (int) ($data['show_id'] ?? 0);
        if ($showId <= 0) {
            return null;
        }

        $row = ['show_id' => $showId];
        foreach (['season' => __('Season'), 'episode_number' => __('Episode Number')] as $key => $label) {
            $value = trim((string) ($data[$key] ?? ''));
            if ($value !== '' && !preg_match('/^\d{1,5}$/', $value)) {
                throw new LocalizedException(__('%1 must be a whole number.', $label));
            }
            $row[$key] = $value !== '' ? (int) $value : null;
        }
        foreach (['video_url' => __('Video Link'), 'audio_url' => __('Audio Link')] as $key => $label) {
            $value = trim((string) ($data[$key] ?? ''));
            if ($value !== '' && !$this->player->isWebAddress($value)) {
                throw new LocalizedException(__('%1 must be a full address that starts with https://.', $label));
            }
            $row[$key] = $value !== '' ? $value : null;
        }
        foreach (['guest', 'transcript'] as $key) {
            $row[$key] = trim((string) ($data[$key] ?? '')) ?: null;
        }

        return $row;
    }

    /**
     * Make a post an episode, change its details, or (null) stop it being one.
     *
     * @param int $postId
     * @param array<string, mixed>|null $row from read()
     * @return void
     */
    public function save(int $postId, ?array $row): void
    {
        $connection = $this->resource->getConnection();
        $table = $this->resource->getTableName(self::TABLE);
        if ($row === null) {
            $connection->delete($table, ['post_id = ?' => $postId]);
        } else {
            $connection->insertOnDuplicate($table, ['post_id' => $postId] + $row, array_keys($row));
        }
        $this->blogCache->clean();
    }
}
