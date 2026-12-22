<?php
/**
 * RequestDesk Blog - Podcast Page Router
 *
 * @category  RequestDesk
 * @package   RequestDesk_Blog
 */

declare(strict_types=1);

// phpcs:disable Generic.Files.LineLength.TooLong

namespace RequestDesk\Blog\Controller;

use Magento\Framework\App\ActionFactory;
use Magento\Framework\App\ActionInterface;
use Magento\Framework\App\RequestInterface;
use Magento\Framework\App\RouterInterface;
use RequestDesk\Blog\Model\Config;
use RequestDesk\Blog\Model\PodcastConfig;

/**
 * Answers the podcast page's own address, such as /podcasts.
 *
 * Runs before Magento's URL rewrites, so the page can take over an address a
 * category or CMS page already uses. Switching the page off gives the address
 * straight back, which is why nothing has to be deleted first.
 */
class PodcastRouter implements RouterInterface
{
    /**
     * @param ActionFactory $actionFactory
     * @param PodcastConfig $podcastConfig
     */
    public function __construct(
        private readonly ActionFactory $actionFactory,
        private readonly PodcastConfig $podcastConfig
    ) {
    }

    /**
     * Match the one address
     *
     * @param RequestInterface $request
     * @return ActionInterface|null
     */
    public function match(RequestInterface $request): ?ActionInterface
    {
        $path = trim((string) $request->getPathInfo(), '/');
        if ($path === ''
            || $request->getModuleName() === Config::ROUTE_FRONT_NAME
            || !$this->podcastConfig->isPageEnabled()
            || $path !== $this->podcastConfig->getUrlPath()
        ) {
            return null;
        }

        $request->setModuleName(Config::ROUTE_FRONT_NAME)
            ->setControllerName('podcastpage')
            ->setActionName('index');
        $request->setAlias(\Magento\Framework\Url::REWRITE_REQUEST_PATH_ALIAS, $path);

        return $this->actionFactory->create(\Magento\Framework\App\Action\Forward::class);
    }
}
