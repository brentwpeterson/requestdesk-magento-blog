<?php
/**
 * RequestDesk Blog - Post View Block (frontend, theme-agnostic)
 *
 * @category  RequestDesk
 * @package   RequestDesk_Blog
 */

declare(strict_types=1);

namespace RequestDesk\Blog\Block;

use Magento\Framework\Data\Form\FormKey;
use Magento\Framework\DataObject\IdentityInterface;
use Magento\Framework\View\Element\Template;
use Magento\Framework\View\Element\Template\Context;
use Magento\Store\Model\StoreManagerInterface;
use RequestDesk\Blog\Api\Data\PostInterface;
use RequestDesk\Blog\Api\PostRepositoryInterface;
use RequestDesk\Blog\Model\AdjacentPostFinder;
use RequestDesk\Blog\Model\AuthorResolver;
use RequestDesk\Blog\Model\BlogCache;
use RequestDesk\Blog\Model\Comment;
use RequestDesk\Blog\Model\CommentManager;
use RequestDesk\Blog\Model\Config;
use RequestDesk\Blog\Model\Cta\Injector as CtaInjector;
use RequestDesk\Blog\Model\CtaResolver;
use RequestDesk\Blog\Model\Podcast\EpisodeStorage;
use RequestDesk\Blog\Model\Podcast\Player;
use RequestDesk\Blog\Model\PostCategoryResolver;
use RequestDesk\Blog\Model\TagResolver;

/**
 * Supplies the single published post to the detail templates (both themes).
 */
class PostView extends Template implements IdentityInterface
{
    /**
     * @var PostInterface|null|false false = looked up and not found
     */
    private $post = null;

    /**
     * @param Context $context
     * @param PostRepositoryInterface $postRepository
     * @param StoreManagerInterface $storeManager
     * @param PostCategoryResolver $categoryResolver
     * @param AuthorResolver $authorResolver
     * @param TagResolver $tagResolver
     * @param CommentManager $commentManager
     * @param FormKey $formKey
     * @param \RequestDesk\Blog\Model\PostContent $postContent
     * @param Config $config
     * @param AdjacentPostFinder $adjacentPostFinder
     * @param CtaResolver $ctaResolver
     * @param CtaInjector $ctaInjector
     * @param EpisodeStorage $episodeStorage
     * @param Player $player
     * @param array $data
     */
    public function __construct(
        Context $context,
        private readonly PostRepositoryInterface $postRepository,
        private readonly StoreManagerInterface $storeManager,
        private readonly PostCategoryResolver $categoryResolver,
        private readonly AuthorResolver $authorResolver,
        private readonly TagResolver $tagResolver,
        private readonly CommentManager $commentManager,
        private readonly FormKey $formKey,
        private readonly \RequestDesk\Blog\Model\PostContent $postContent,
        private readonly Config $config,
        private readonly AdjacentPostFinder $adjacentPostFinder,
        private readonly CtaResolver $ctaResolver,
        private readonly CtaInjector $ctaInjector,
        private readonly EpisodeStorage $episodeStorage,
        private readonly Player $player,
        array $data = []
    ) {
        parent::__construct($context, $data);
    }

    /**
     * The post's date line, e.g. "August 12, 2026", in the store locale.
     *
     * Both detail templates printed getCreatedAt() straight out of the model,
     * which is a SQL datetime - every post carried "2026-09-09 18:59:18" under
     * its title. Mirrors PostList::getPostDate() so a card and the post it
     * opens read the same.
     *
     * @return string
     */
    public function getPostDate(): string
    {
        $post = $this->getPost();
        if ($post === null || !$post->getCreatedAt()) {
            return '';
        }

        return (string) $this->formatDate($post->getCreatedAt(), \IntlDateFormatter::LONG);
    }

    /**
     * The post body, unescaped and with directives resolved, with the post's
     * call to action and, on a podcast episode, the player and transcript in
     * place, ready to echo.
     *
     * @return string
     */
    public function getRenderedContent(): string
    {
        $post = $this->getPost();
        if ($post === null) {
            return '';
        }

        return $this->addEpisode($post, $this->postContent->render($post->getContent()));
    }

    /**
     * Add the call to action, and on an episode the player above and the transcript below.
     *
     * @param PostInterface $post
     * @param string $html
     * @return string
     */
    private function addEpisode(PostInterface $post, string $html): string
    {
        try {
            $episode = $this->episodeStorage->getForPost((int) $post->getPostId());
            if ($episode === null) {
                return $this->addCta($post, $html);
            }

            $video = $this->player->video((string) $episode['video_url']);
            $header = $this->getLayout()->createBlock(Template::class)
                ->setTemplate('RequestDesk_Blog::post/episode.phtml')
                ->setData('episode', $episode)
                ->setData('title', (string) $post->getTitle())
                ->setData('video', $video)
                ->setData('audio', $this->player->audio((string) $episode['audio_url']))
                ->toHtml();
            $transcript = (string) $episode['transcript'] !== ''
                ? $this->getLayout()->createBlock(Template::class)
                    ->setTemplate('RequestDesk_Blog::post/transcript.phtml')
                    ->setData('transcript', $episode['transcript'])
                    ->toHtml()
                : '';
        } catch (\Throwable $e) {
            // The text is worth more than the player: show the post as written.
            $this->_logger->error('RequestDesk Blog: could not add the podcast player', ['exception' => $e]);
            return $this->addCta($post, $html);
        }

        $body = $header !== '' ? $this->player->removeEmbedded($html, (string) $episode['video_url']) : $html;

        return $header . $this->addCta($post, $body) . $transcript;
    }

    /**
     * Put the post's call to action, if it has one, into the rendered body.
     *
     * @param PostInterface $post
     * @param string $html
     * @return string
     */
    private function addCta(PostInterface $post, string $html): string
    {
        try {
            $choice = $post->getData('cta_id');
            $cta = $this->ctaResolver->resolve((int) $post->getPostId(), $choice !== null ? (int) $choice : null);
            if ($cta === null) {
                return $html;
            }

            $snippet = $this->getLayout()->createBlock(Template::class)
                ->setTemplate('RequestDesk_Blog::post/cta.phtml')
                ->setData('cta', $cta)
                ->setData('image_url', ImageUrl::resolve((string) $cta->getData('image'), $this->storeManager))
                ->toHtml();

            return $this->ctaInjector->inject(
                $html,
                $snippet,
                (string) $cta->getData('placement'),
                (int) $cta->getData('paragraph_number')
            );
        } catch (\Throwable $e) {
            // A broken call to action must not cost the reader the post.
            $this->_logger->error('RequestDesk Blog: could not add the call to action', ['exception' => $e]);
            return $html;
        }
    }

    /**
     * Approved comments on the current post.
     *
     * @return Comment[]
     */
    public function getComments(): array
    {
        $post = $this->getPost();
        return $post ? $this->commentManager->getApprovedForPost((int) $post->getPostId()) : [];
    }

    /**
     * URL the comment form submits to.
     *
     * @return string
     */
    public function getCommentActionUrl(): string
    {
        return BlogUrl::resolve($this->config->getUrlPrefix(), 'comment/save', [], $this->_urlBuilder);
    }

    /**
     * The session form key (CSRF).
     *
     * @return string
     */
    public function getFormKey(): string
    {
        return $this->formKey->getFormKey();
    }

    /**
     * Tags on the current post, as [id, name, url].
     *
     * @return array<int, array{id:int, name:string, url:string}>
     */
    public function getTags(): array
    {
        $post = $this->getPost();
        return $post ? $this->tagResolver->getTagsForPost((int) $post->getPostId()) : [];
    }

    /**
     * Resolved author (native admin user + public profile), or null.
     *
     * @return array{id:?int, name:string, bio:string, avatar:string, page_url:string, link:string}|null
     */
    public function getAuthorData(): ?array
    {
        $post = $this->getPost();
        return $post ? $this->authorResolver->getAuthorForPost($post) : null;
    }

    /**
     * Native Magento categories assigned to the current post.
     *
     * @return array<int, array{id:int, name:string, url:string}>
     */
    public function getCategories(): array
    {
        $post = $this->getPost();
        return $post ? $this->categoryResolver->getCategoriesForPost((int) $post->getPostId()) : [];
    }

    /**
     * The requested published post, or null.
     *
     * @return PostInterface|null
     */
    public function getPost(): ?PostInterface
    {
        if ($this->post === null) {
            $this->post = false;
            $id = (int) $this->getRequest()->getParam('id');
            if ($id > 0) {
                try {
                    $post = $this->postRepository->getById($id);
                    if (in_array((int) $post->getStatus(), PostInterface::STATUSES_OPEN_BY_URL, true)) {
                        $this->post = $post;
                    }
                } catch (\Throwable $e) {
                    $this->post = false;
                }
            }
        }
        return $this->post ?: null;
    }

    /**
     * Featured image URL for the current post.
     *
     * @return string
     */
    public function getFeaturedImageUrl(): string
    {
        $post = $this->getPost();
        return $post ? ImageUrl::resolve($post->getFeaturedImage(), $this->storeManager) : '';
    }

    /**
     * The next older post, for the "Previous article" link.
     *
     * Both links answer null while Enable Previous-Next Navigation is off, so
     * every template - including a theme's own copy - hides them without
     * checking the setting itself.
     *
     * @return array{title:string, url:string}|null
     */
    public function getPreviousPostLink(): ?array
    {
        if (!$this->config->isPreviousNextEnabled()) {
            return null;
        }
        $post = $this->getPost();
        return $post ? $this->linkTo($this->adjacentPostFinder->findPreviousId($post)) : null;
    }

    /**
     * The next newer post, for the "Next article" link.
     *
     * @return array{title:string, url:string}|null
     */
    public function getNextPostLink(): ?array
    {
        if (!$this->config->isPreviousNextEnabled()) {
            return null;
        }
        $post = $this->getPost();
        return $post ? $this->linkTo($this->adjacentPostFinder->findNextId($post)) : null;
    }

    /**
     * Title and URL for a neighbouring post, or null when there is none.
     *
     * @param int|null $postId
     * @return array{title:string, url:string}|null
     */
    private function linkTo(?int $postId): ?array
    {
        if ($postId === null) {
            return null;
        }

        try {
            $post = $this->postRepository->getById($postId);
        } catch (\Throwable $e) {
            return null;
        }

        return [
            'title' => (string) $post->getTitle(),
            'url' => PostUrl::resolve($post, $this->_urlBuilder, $this->config->getUrlPrefix(), $this->config->getUrlSuffix()),
        ];
    }

    /**
     * URL back to the blog index: /blog, the listing's canonical address.
     *
     * @return string
     */
    public function getBackUrl(): string
    {
        return $this->_urlBuilder->getUrl('', ['_direct' => $this->config->getUrlPrefix() . $this->config->getUrlSuffix()]);
    }

    /**
     * The post's own address, /blog/<url-key>; empty without a post.
     *
     * @return string
     */
    public function getPostUrl(): string
    {
        $post = $this->getPost();

        return $post ? PostUrl::resolve($post, $this->_urlBuilder, $this->config->getUrlPrefix(), $this->config->getUrlSuffix()) : '';
    }

    /**
     * Share links for the post, as Amasty's blog offered them on evrig.com.
     *
     * @return array<int, array{network:string, label:string, url:string}>
     */
    public function getShareLinks(): array
    {
        $post = $this->getPost();
        $url = $this->getPostUrl();
        if ($post === null || $url === '') {
            return [];
        }
        $title = (string) $post->getTitle();

        return [
            [
                'network' => 'x',
                'label' => (string) __('X (ex. Twitter)'),
                'url' => 'https://twitter.com/intent/tweet?' . http_build_query(['text' => $title, 'url' => $url]),
            ],
            [
                'network' => 'facebook',
                'label' => (string) __('Facebook'),
                'url' => 'https://www.facebook.com/sharer/sharer.php?' . http_build_query(['u' => $url]),
            ],
            [
                'network' => 'linkedin',
                'label' => (string) __('LinkedIn'),
                'url' => 'https://www.linkedin.com/sharing/share-offsite/?' . http_build_query(['url' => $url]),
            ],
        ];
    }

    /**
     * Add the post's canonical link to the page head.
     *
     * @return $this
     */
    protected function _prepareLayout()
    {
        parent::_prepareLayout();

        $canonical = $this->getPostUrl();
        if ($canonical !== '') {
            $this->pageConfig->addRemotePageAsset($canonical, 'canonical', ['attributes' => ['rel' => 'canonical']]);
        }

        return $this;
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
}
