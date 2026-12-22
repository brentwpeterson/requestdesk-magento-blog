<?php
/**
 * RequestDesk Blog - Podcast Episode Markup
 *
 * @category  RequestDesk
 * @package   RequestDesk_Blog
 */

declare(strict_types=1);

// phpcs:disable Generic.Files.LineLength.TooLong

namespace RequestDesk\Blog\Model\Podcast;

use Magento\Framework\UrlInterface;
use Magento\Store\Model\StoreManagerInterface;
use RequestDesk\Blog\Api\Data\PostInterface;
use RequestDesk\Blog\Block\ImageUrl;
use RequestDesk\Blog\Model\PodcastConfig;
use RequestDesk\Blog\Model\PostContent;

/**
 * schema.org nodes for an episode: PodcastEpisode, plus VideoObject, the one
 * Google reads for video results.
 */
class EpisodeSchema
{
    /**
     * @param EpisodeStorage $episodeStorage
     * @param Player $player
     * @param PodcastConfig $podcastConfig
     * @param PostContent $postContent
     * @param UrlInterface $urlBuilder
     * @param StoreManagerInterface $storeManager
     */
    public function __construct(
        private readonly EpisodeStorage $episodeStorage,
        private readonly Player $player,
        private readonly PodcastConfig $podcastConfig,
        private readonly PostContent $postContent,
        private readonly UrlInterface $urlBuilder,
        private readonly StoreManagerInterface $storeManager
    ) {
    }

    /**
     * Nodes to add to the post's markup; empty when it is not an episode.
     *
     * @param PostInterface $post
     * @param string $postUrl
     * @return array<int, array<string, mixed>>
     */
    public function build(PostInterface $post, string $postUrl): array
    {
        $episode = $this->episodeStorage->getForPost((int) $post->getPostId());
        if ($episode === null) {
            return [];
        }

        $title = trim((string) $post->getTitle());
        $description = trim((string) $post->getMetaDescription())
            ?: $this->postContent->excerpt($post->getContent(), 300)
            ?: $title;
        $published = $post->getCreatedAt() ? gmdate('c', (int) strtotime($post->getCreatedAt() . ' UTC')) : '';

        $series = ['@type' => 'PodcastSeries', 'name' => $this->podcastConfig->getTitle()];
        if ($this->podcastConfig->isPageEnabled()) {
            $series['url'] = $this->urlBuilder->getUrl('', ['_direct' => $this->podcastConfig->getUrlPath()]);
        }

        $node = [
            '@type' => 'PodcastEpisode',
            '@id' => $postUrl . '#episode',
            'name' => $title,
            'url' => $postUrl,
            'description' => $description,
            'partOfSeries' => $series,
        ];
        if ($published !== '') {
            $node['datePublished'] = $published;
        }
        if ($episode['episode_number'] !== null) {
            $node['episodeNumber'] = (int) $episode['episode_number'];
        }
        if ($episode['season'] !== null) {
            $node['partOfSeason'] = ['@type' => 'PodcastSeason', 'seasonNumber' => (int) $episode['season']];
        }
        if ((string) $episode['guest'] !== '') {
            $node['actor'] = array_map(
                static fn (string $name): array => ['@type' => 'Person', 'name' => trim($name)],
                array_values(array_filter(explode(',', (string) $episode['guest']), 'trim'))
            );
        }

        $nodes = [];
        $audio = $this->player->audio((string) $episode['audio_url']);
        if ($audio !== null) {
            $node['associatedMedia'] = [
                '@type' => 'AudioObject',
                $audio['type'] === Player::TYPE_FILE ? 'contentUrl' : 'url' => (string) $episode['audio_url'],
            ];
        }

        $video = $this->player->video((string) $episode['video_url']);
        $thumbnail = $this->thumbnail($post->getFeaturedImage(), (string) $episode['video_url']);
        if ($video !== null && $video['type'] !== Player::TYPE_LINK && $thumbnail !== '' && $published !== '') {
            $node['video'] = ['@id' => $postUrl . '#video'];
            $nodes[] = [
                '@type' => 'VideoObject',
                '@id' => $postUrl . '#video',
                'name' => $title,
                'description' => $description,
                'thumbnailUrl' => $thumbnail,
                'uploadDate' => $published,
                $video['type'] === Player::TYPE_FILE ? 'contentUrl' : 'embedUrl' => $video['src'],
            ];
        }
        array_unshift($nodes, $node);

        return $nodes;
    }

    /**
     * The post's picture, or YouTube's own still.
     *
     * @param string|null $image
     * @param string $videoUrl
     * @return string
     */
    public function thumbnail(?string $image, string $videoUrl): string
    {
        $url = ImageUrl::resolve($image, $this->storeManager);
        if ($url !== '') {
            return $url;
        }
        $youtubeId = $this->player->youtubeId($videoUrl);

        return $youtubeId !== '' ? 'https://i.ytimg.com/vi/' . $youtubeId . '/hqdefault.jpg' : '';
    }
}
