<?php
/**
 * RequestDesk Blog - Podcast settings
 *
 * @category  RequestDesk
 * @package   RequestDesk_Blog
 */

declare(strict_types=1);

// phpcs:disable Generic.Files.LineLength.TooLong

namespace RequestDesk\Blog\Model;

use Magento\Framework\App\Config\ScopeConfigInterface;
use Magento\Store\Model\ScopeInterface;

/**
 * Reads Stores > Configuration > RequestDesk > Blog > Podcasts.
 */
class PodcastConfig
{
    public const XML_PATH = 'requestdesk_blog/podcasts/';

    public const DEFAULT_URL_PATH = 'podcasts';

    /** Folder under pub/media the banner images are uploaded to, see system.xml. */
    private const BANNER_DIR = 'requestdesk/blog/podcast/';

    /**
     * @param ScopeConfigInterface $scopeConfig
     * @param Config $config
     */
    public function __construct(
        private readonly ScopeConfigInterface $scopeConfig,
        private readonly Config $config
    ) {
    }

    /**
     * Whether the podcast page answers. A blog that is off takes it down too.
     *
     * @param int|string|null $store
     * @return bool
     */
    public function isPageEnabled($store = null): bool
    {
        return $this->config->isBlogEnabled($store)
            && $this->scopeConfig->isSetFlag(self::XML_PATH . 'enabled', ScopeInterface::SCOPE_STORE, $store);
    }

    /**
     * Whether episodes stay off the main blog list.
     *
     * @param int|string|null $store
     * @return bool
     */
    public function isExcludedFromBlog($store = null): bool
    {
        return $this->scopeConfig->isSetFlag(
            self::XML_PATH . 'exclude_from_blog',
            ScopeInterface::SCOPE_STORE,
            $store
        );
    }

    /**
     * The podcast page's address, without surrounding slashes.
     *
     * @param int|string|null $store
     * @return string
     */
    public function getUrlPath($store = null): string
    {
        $path = strtolower(trim($this->getText('url_path', $store), '/'));

        return preg_match('#^[a-z0-9][a-z0-9/_.-]*$#', $path) ? $path : self::DEFAULT_URL_PATH;
    }

    /**
     * Podcast name: the page heading and the series name in the markup.
     *
     * @param int|string|null $store
     * @return string
     */
    public function getTitle($store = null): string
    {
        return $this->getText('title', $store) ?: (string) __('Podcast');
    }

    /**
     * A text setting, trimmed.
     *
     * @param string $field
     * @param int|string|null $store
     * @return string
     */
    public function getText(string $field, $store = null): string
    {
        return trim((string) $this->scopeConfig->getValue(self::XML_PATH . $field, ScopeInterface::SCOPE_STORE, $store));
    }

    /**
     * Media path of an uploaded banner; empty when there is none.
     *
     * @param string $field banner_image or banner_image_mobile
     * @return string
     */
    public function getBannerPath(string $field): string
    {
        $file = $this->getText($field);

        return $file !== '' ? self::BANNER_DIR . $file : '';
    }

    /**
     * Banner background color as a CSS hex value; empty when unset or invalid.
     *
     * @return string
     */
    public function getBannerColor(): string
    {
        $color = '#' . ltrim($this->getText('banner_color'), '#');

        return preg_match('/^#([0-9a-f]{3}|[0-9a-f]{6})$/i', $color) ? $color : '';
    }

    /**
     * The HubSpot form for the banner, or null when it is not set up.
     *
     * Each part goes into the page's markup, so each is checked.
     *
     * @return array{portal_id:string, form_id:string, region:string, script:string}|null
     */
    public function getHubspotForm(): ?array
    {
        $portalId = $this->getText('hubspot_portal_id');
        $formId = strtolower($this->getText('hubspot_form_id'));
        $region = strtolower($this->getText('hubspot_region')) ?: 'na1';
        if (!preg_match('/^\d+$/', $portalId)
            || !preg_match('/^[0-9a-f]{8}(-[0-9a-f]{4}){3}-[0-9a-f]{12}$/', $formId)
            || !preg_match('/^[a-z]{2}\d$/', $region)
        ) {
            return null;
        }
        $host = $region === 'na1' ? 'js' : 'js-' . $region;

        return [
            'portal_id' => $portalId,
            'form_id' => $formId,
            'region' => $region,
            'script' => sprintf('https://%s.hsforms.net/forms/embed/%s.js', $host, $portalId),
        ];
    }
}
