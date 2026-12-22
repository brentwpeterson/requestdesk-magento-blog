<?php
/**
 * Copyright © RequestDesk. All rights reserved.
 * See LICENSE.txt for license details.
 */
declare(strict_types=1);

namespace RequestDesk\Blog\Test\Unit\Model;

use Magento\Framework\App\Config\ScopeConfigInterface;
use PHPUnit\Framework\TestCase;
use RequestDesk\Blog\Model\Config;
use RequestDesk\Blog\Model\PodcastConfig;

/**
 * Settings that end up in addresses and markup are checked first.
 */
class PodcastConfigTest extends TestCase
{
    private const FORM = 'abd656be-6a8e-43ba-860e-e80f03dad1b1';

    public function testHubspotForm(): void
    {
        $settings = ['hubspot_portal_id' => '139668978', 'hubspot_form_id' => self::FORM];

        $this->assertSame(
            'https://js-eu1.hsforms.net/forms/embed/139668978.js',
            $this->config($settings + ['hubspot_region' => 'eu1'])->getHubspotForm()['script']
        );
        $this->assertSame(
            'https://js.hsforms.net/forms/embed/139668978.js',
            $this->config($settings)->getHubspotForm()['script']
        );
        $this->assertNull($this->config(['hubspot_portal_id' => '139668978'])->getHubspotForm());
        $this->assertNull($this->config($settings + ['hubspot_region' => 'evil.test/'])->getHubspotForm());
    }

    public function testUrlPath(): void
    {
        $this->assertSame('podcasts', $this->config(['url_path' => ''])->getUrlPath());
        $this->assertSame('shows/podcast', $this->config(['url_path' => '/Shows/Podcast/'])->getUrlPath());
        $this->assertSame('podcasts', $this->config(['url_path' => 'a b?c'])->getUrlPath());
    }

    public function testBannerColor(): void
    {
        $this->assertSame('#E2520E', $this->config(['banner_color' => 'E2520E'])->getBannerColor());
        $this->assertSame('', $this->config(['banner_color' => 'red;}'])->getBannerColor());
        $this->assertSame('', $this->config([])->getBannerColor());
    }

    private function config(array $settings): PodcastConfig
    {
        $scopeConfig = $this->createMock(ScopeConfigInterface::class);
        $scopeConfig->method('getValue')->willReturnCallback(
            static fn (string $path) => $settings[str_replace(PodcastConfig::XML_PATH, '', $path)] ?? null
        );

        return new PodcastConfig($scopeConfig, $this->createMock(Config::class));
    }
}
