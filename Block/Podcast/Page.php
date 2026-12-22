<?php
/**
 * RequestDesk Blog - Podcast Page Block
 *
 * @category  RequestDesk
 * @package   RequestDesk_Blog
 */

declare(strict_types=1);

// phpcs:disable Generic.Files.LineLength.TooLong

namespace RequestDesk\Blog\Block\Podcast;

use Magento\Framework\DataObject\IdentityInterface;
use Magento\Framework\Serialize\Serializer\Json;
use Magento\Framework\View\Element\Template;
use Magento\Framework\View\Element\Template\Context;
use RequestDesk\Blog\Block\ImageUrl;
use RequestDesk\Blog\Block\PostUrl;
use RequestDesk\Blog\Model\BlogCache;
use RequestDesk\Blog\Model\Config;
use RequestDesk\Blog\Model\Podcast\EpisodeSchema;
use RequestDesk\Blog\Model\Podcast\EpisodeStorage;
use RequestDesk\Blog\Model\PodcastConfig;
use RequestDesk\Blog\Model\PostContent;

/**
 * Banner, latest episode and the rest by show. Luma and Hyva share it.
 */
class Page extends Template implements IdentityInterface
{
    /**
     * @var array<int, array<string, mixed>>|null
     */
    private ?array $episodes = null;

    /**
     * @param Context $context
     * @param PodcastConfig $podcastConfig
     * @param EpisodeStorage $episodeStorage
     * @param EpisodeSchema $episodeSchema
     * @param PostContent $postContent
     * @param Config $config
     * @param Json $json
     * @param array $data
     */
    public function __construct(
        Context $context,
        private readonly PodcastConfig $podcastConfig,
        private readonly EpisodeStorage $episodeStorage,
        private readonly EpisodeSchema $episodeSchema,
        private readonly PostContent $postContent,
        private readonly Config $config,
        private readonly Json $json,
        array $data = []
    ) {
        parent::__construct($context, $data);
    }

    /**
     * The page's settings
     *
     * @return PodcastConfig
     */
    public function getPodcastConfig(): PodcastConfig
    {
        return $this->podcastConfig;
    }

    /**
     * Address of an uploaded banner; empty when there is none
     *
     * @param string $field banner_image or banner_image_mobile
     * @return string
     */
    public function getBannerUrl(string $field): string
    {
        return ImageUrl::resolve($this->podcastConfig->getBannerPath($field), $this->_storeManager);
    }

    /**
     * The newest episode, featured above the shows
     *
     * @return array<string, mixed>|null
     */
    public function getLatest(): ?array
    {
        return $this->getEpisodes()[0] ?? null;
    }

    /**
     * Every other episode under its show, in the order set on the shows
     *
     * @return array<int, array{name:string, description:string, episodes:array}>
     */
    public function getShows(): array
    {
        $shows = array_fill_keys($this->episodeStorage->getShowOrder(), null);
        foreach (array_slice($this->getEpisodes(), 1) as $episode) {
            $showId = (int) $episode['show_id'];
            $shows[$showId] ??= [
                'name' => (string) $episode['show_name'],
                'description' => (string) $episode['show_description'],
                'episodes' => [],
            ];
            $shows[$showId]['episodes'][] = $episode;
        }

        return array_values(array_filter($shows));
    }

    /**
     * An episode's short text
     *
     * @param array<string, mixed> $episode
     * @return string plain text
     */
    public function getSummary(array $episode): string
    {
        return $this->postContent->excerpt(trim((string) $episode['short_description']) ?: (string) $episode['content'], 260);
    }

    /**
     * "Season 2, Episode 1", with whatever is known
     *
     * @param array<string, mixed> $episode
     * @return string
     */
    public function getNumberLabel(array $episode): string
    {
        return implode(', ', array_filter([
            $episode['season'] !== null ? (string) __('Season %1', (int) $episode['season']) : '',
            $episode['episode_number'] !== null ? (string) __('Episode %1', (int) $episode['episode_number']) : '',
        ]));
    }

    /**
     * An episode's date in the store locale
     *
     * @param array<string, mixed> $episode
     * @return string
     */
    public function getDateLabel(array $episode): string
    {
        return (string) $this->formatDate($episode['created_at'], \IntlDateFormatter::LONG);
    }

    /**
     * Podcast markup for search engines
     *
     * @return string JSON, safe inside a script element
     */
    public function getJsonLd(): string
    {
        $series = [
            '@context' => 'https://schema.org',
            '@type' => 'PodcastSeries',
            'name' => $this->podcastConfig->getTitle(),
            'url' => $this->getCanonicalUrl(),
        ];
        $description = $this->podcastConfig->getText('meta_description') ?: $this->podcastConfig->getText('intro');
        if ($description !== '') {
            $series['description'] = $description;
        }
        $image = $this->getBannerUrl('banner_image');
        if ($image !== '') {
            $series['image'] = $image;
        }

        return str_replace('<', '\u003C', (string) $this->json->serialize($series));
    }

    /**
     * The page's one address
     *
     * @return string
     */
    public function getCanonicalUrl(): string
    {
        return $this->_urlBuilder->getUrl('', ['_direct' => $this->podcastConfig->getUrlPath()]);
    }

    /**
     * Cache tag for full page cache invalidation, see BlogCache.
     *
     * @return string[]
     */
    public function getIdentities(): array
    {
        return [BlogCache::TAG];
    }

    /**
     * Published episodes, newest first, with address and picture
     *
     * @return array<int, array<string, mixed>>
     */
    private function getEpisodes(): array
    {
        if ($this->episodes === null) {
            $this->episodes = [];
            foreach ($this->episodeStorage->getPublished((int) $this->_storeManager->getStore()->getId()) as $episode) {
                $episode['url'] = PostUrl::fromKey(
                    (int) $episode['post_id'],
                    $episode['url_key'],
                    $this->_urlBuilder,
                    $this->config->getUrlPrefix(),
                    $this->config->getUrlSuffix()
                );
                $episode['image'] = $this->episodeSchema->thumbnail(
                    $episode['featured_image'],
                    (string) $episode['video_url']
                );
                $this->episodes[] = $episode;
            }
        }

        return $this->episodes;
    }

    /**
     * Add the canonical link to the page head.
     *
     * @return $this
     */
    protected function _prepareLayout()
    {
        parent::_prepareLayout();
        $this->pageConfig->addRemotePageAsset(
            $this->getCanonicalUrl(),
            'canonical',
            ['attributes' => ['rel' => 'canonical']]
        );

        return $this;
    }
}
