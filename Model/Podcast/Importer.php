<?php
/**
 * RequestDesk Blog - Turn existing posts into episodes
 *
 * @category  RequestDesk
 * @package   RequestDesk_Blog
 */

declare(strict_types=1);

// phpcs:disable Generic.Files.LineLength.TooLong

namespace RequestDesk\Blog\Model\Podcast;

use Magento\Framework\App\ResourceConnection;

/**
 * Carries posts that sit in a blog category over to the podcast section.
 *
 * Reads the video link from the post and the season and episode number from
 * its title. The post is not changed, and a post that is already an episode is
 * left alone, so it can run again.
 */
class Importer
{
    /**
     * @param ResourceConnection $resource
     * @param EpisodeStorage $episodeStorage
     * @param Player $player
     */
    public function __construct(
        private readonly ResourceConnection $resource,
        private readonly EpisodeStorage $episodeStorage,
        private readonly Player $player
    ) {
    }

    /**
     * Carry over every post of one category into the named show.
     *
     * @param int $categoryId blog category
     * @param string $showName created when there is none by this name
     * @param int $sortOrder for a new show
     * @param bool $dryRun
     * @return array<int, array<string, mixed>> the posts, with what was read from each
     */
    public function import(int $categoryId, string $showName, int $sortOrder, bool $dryRun): array
    {
        $connection = $this->resource->getConnection();
        $posts = $connection->fetchAll(
            $connection->select()
                ->from(['p' => $this->resource->getTableName('requestdesk_blog_post')], ['post_id', 'title', 'content'])
                ->join(['c' => $this->resource->getTableName('requestdesk_blog_category_post')], 'c.post_id = p.post_id', [])
                ->where('c.category_id = ?', $categoryId)
                ->order('p.created_at ASC')
        );
        $existing = array_flip($this->episodeStorage->getPostIds());

        $result = [];
        $showId = 0;
        foreach ($posts as $post) {
            $postId = (int) $post['post_id'];
            $isNew = !isset($existing[$postId]);
            $details = $this->readTitle((string) $post['title'])
                + ['video_url' => $this->readVideo((string) $post['content'])];
            if ($isNew && !$dryRun) {
                $showId = $showId ?: $this->getShowId($showName, $sortOrder);
                $this->episodeStorage->save($postId, ['show_id' => $showId] + $details);
            }
            $result[] = ['post_id' => $postId, 'title' => $post['title'], 'is_new' => $isNew] + $details;
        }

        return $result;
    }

    /**
     * Season and episode from "S02E01" or "Episode 11: ...", which had no season
     * and so belongs to the first.
     *
     * @param string $title
     * @return array{season:?int, episode_number:?int}
     */
    public function readTitle(string $title): array
    {
        if (preg_match('/\bS(\d{1,2})\s*E(\d{1,3})\b/i', $title, $match)) {
            return ['season' => (int) $match[1], 'episode_number' => (int) $match[2]];
        }
        if (preg_match('/^\s*Episode\s+(\d{1,3})\b/i', $title, $match)) {
            return ['season' => 1, 'episode_number' => (int) $match[1]];
        }

        return ['season' => null, 'episode_number' => null];
    }

    /**
     * The first YouTube video in a post, as its watch address.
     *
     * @param string $content
     * @return string|null
     */
    public function readVideo(string $content): ?string
    {
        // A player first: a post can link to other videos before its own.
        preg_match('#(?:<|&lt;)iframe\b.*?(?:>|&gt;)#is', $content, $frame);
        $id = $this->player->youtubeId($frame[0] ?? '') ?: $this->player->youtubeId($content);

        return $id !== '' ? 'https://www.youtube.com/watch?v=' . $id : null;
    }

    /**
     * Find the show by name, or create it.
     *
     * @param string $name
     * @param int $sortOrder
     * @return int
     */
    private function getShowId(string $name, int $sortOrder): int
    {
        $connection = $this->resource->getConnection();
        $table = $this->resource->getTableName('requestdesk_blog_podcast_show');
        $showId = (int) $connection->fetchOne(
            $connection->select()->from($table, ['show_id'])->where('name = ?', $name)->limit(1)
        );
        if ($showId === 0) {
            $connection->insert($table, ['name' => $name, 'status' => 1, 'sort_order' => $sortOrder]);
            $showId = (int) $connection->lastInsertId($table);
        }

        return $showId;
    }
}
