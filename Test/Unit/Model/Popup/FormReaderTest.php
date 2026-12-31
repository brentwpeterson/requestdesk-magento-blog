<?php
/**
 * Copyright (c) 2025 Content Basis LLC
 *
 * This source file is subject to the Open Software License (OSL 3.0)
 * that is bundled with this package in the file LICENSE.txt.
 * It is also available at https://opensource.org/licenses/OSL-3.0
 *
 * @category  RequestDesk
 * @package   RequestDesk_Blog
 * @author    Content Basis LLC
 * @copyright Copyright (c) 2025 Content Basis LLC
 * @license   https://opensource.org/licenses/OSL-3.0 Open Software License 3.0
 */
declare(strict_types=1);

namespace RequestDesk\Blog\Test\Unit\Model\Popup;

use Magento\Framework\Exception\LocalizedException;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;
use RequestDesk\Blog\Model\Popup\FormReader;

class FormReaderTest extends TestCase
{
    private const VALID = [
        'name' => 'Newsletter',
        'heading' => 'Join the list',
        'applies_to' => 'all',
        'device' => 'all',
        'trigger_type' => 'delay',
        'frequency' => 'days',
    ];

    public function testDefaultsFillEmptyFields(): void
    {
        $fields = $this->read(['delay_seconds' => '', 'store_ids' => '']);

        $this->assertSame(5, $fields['delay_seconds']);
        $this->assertSame(50, $fields['scroll_percent']);
        $this->assertSame(7, $fields['frequency_days']);
        $this->assertSame('0', $fields['store_ids']);
        $this->assertNull($fields['button_url']);
        $this->assertNull($fields['cms_block_id']);
        $this->assertNull($fields['start_at']);
    }

    public function testNumbersStayInsideTheirLimits(): void
    {
        $fields = $this->read(['delay_seconds' => '0', 'scroll_percent' => '400', 'frequency_days' => '0']);

        $this->assertSame(0, $fields['delay_seconds']);
        $this->assertSame(100, $fields['scroll_percent']);
        $this->assertSame(1, $fields['frequency_days']);
    }

    public function testPageAddressesAreReducedToPaths(): void
    {
        $fields = $this->read([
            'applies_to' => 'selected',
            'url_paths' => "https://www.example.com/contact?a=1\r\n\r\nservices/*\n*sale*\nhttps://www.example.com\n/contact",
        ]);

        $this->assertSame("/contact\n/services/*\n*sale*\n/", $fields['url_paths']);
    }

    public function testAllStoreViewsWinsOverSingleOnes(): void
    {
        $this->assertSame('0', $this->read(['store_ids' => ['0', '2']])['store_ids']);
        $this->assertSame('2,3', $this->read(['store_ids' => ['2', '3']])['store_ids']);
    }

    public function testACmsBlockIsEnoughWithoutAHeading(): void
    {
        $this->assertSame(4, $this->read(['heading' => '', 'cms_block_id' => '4'])['cms_block_id']);
    }

    #[DataProvider('refused')]
    public function testRefuses(array $data): void
    {
        $this->expectException(LocalizedException::class);
        $this->read($data);
    }

    public static function refused(): array
    {
        return [
            'no name' => [['name' => ' ']],
            'nothing to show' => [['heading' => '']],
            'button without a link' => [['button_label' => 'Go']],
            'link without a button' => [['button_url' => '/contact']],
            'script link' => [['button_label' => 'Go', 'button_url' => 'javascript:alert(1)']],
            'selected pages with none chosen' => [['applies_to' => 'selected']],
            'unknown trigger' => [['trigger_type' => 'whenever']],
            'ends before it starts' => [['start_at' => '2027-02-01 00:00:00', 'end_at' => '2027-01-01 00:00:00']],
            'not a date' => [['start_at' => 'soonish']],
        ];
    }

    private function read(array $data): array
    {
        return (new FormReader())->read($data + self::VALID);
    }
}
