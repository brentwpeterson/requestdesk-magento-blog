<?php
/**
 * RequestDesk Blog - Podcast Page
 *
 * @category  RequestDesk
 * @package   RequestDesk_Blog
 */

declare(strict_types=1);

// phpcs:disable Generic.Files.LineLength.TooLong

namespace RequestDesk\Blog\Controller\Podcastpage;

use Magento\Framework\App\Action\HttpGetActionInterface;
use Magento\Framework\App\RequestInterface;
use Magento\Framework\Controller\Result\Forward;
use Magento\Framework\Controller\Result\ForwardFactory;
use Magento\Framework\View\Result\Page;
use Magento\Framework\View\Result\PageFactory;
use RequestDesk\Blog\Model\PodcastConfig;

/**
 * Renders the podcast page at the address from the settings.
 */
class Index implements HttpGetActionInterface
{
    /**
     * @param PageFactory $pageFactory
     * @param ForwardFactory $forwardFactory
     * @param RequestInterface $request
     * @param PodcastConfig $podcastConfig
     */
    public function __construct(
        private readonly PageFactory $pageFactory,
        private readonly ForwardFactory $forwardFactory,
        private readonly RequestInterface $request,
        private readonly PodcastConfig $podcastConfig
    ) {
    }

    /**
     * @inheritdoc
     *
     * @return Page|Forward
     */
    public function execute()
    {
        // The controller's own path, /blog/podcastpage, is not a second address.
        if (!$this->podcastConfig->isPageEnabled()
            || trim((string) $this->request->getPathInfo(), '/') !== $this->podcastConfig->getUrlPath()
        ) {
            return $this->forwardFactory->create()->forward('noroute');
        }

        $page = $this->pageFactory->create();
        $pageConfig = $page->getConfig();
        $pageConfig->getTitle()->set($this->podcastConfig->getText('meta_title') ?: $this->podcastConfig->getTitle());
        $description = $this->podcastConfig->getText('meta_description');
        if ($description !== '') {
            $pageConfig->setDescription($description);
        }

        return $page;
    }
}
