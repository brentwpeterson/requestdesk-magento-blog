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

namespace RequestDesk\Blog\Test\Unit\Model;

use Magento\Framework\App\Filesystem\DirectoryList;
use Magento\Framework\Exception\AuthorizationException;
use Magento\Framework\Exception\InputException;
use Magento\Framework\Filesystem;
use Magento\Framework\Filesystem\Directory\WriteInterface;
use Magento\Framework\UrlInterface;
use Magento\Store\Api\Data\StoreInterface;
use Magento\Store\Model\Store;
use Magento\Store\Model\StoreManagerInterface;
use PHPUnit\Framework\MockObject\MockObject;
use PHPUnit\Framework\TestCase;
use Psr\Log\LoggerInterface;
use RequestDesk\Blog\Model\ApiKeyValidator;
use RequestDesk\Blog\Model\ExternalMedia;

class ExternalMediaTest extends TestCase
{
    /** @var ApiKeyValidator&MockObject */
    private ApiKeyValidator $apiKeyValidator;

    /** @var Filesystem&MockObject */
    private Filesystem $filesystem;

    /** @var WriteInterface&MockObject */
    private WriteInterface $mediaDir;

    /** @var StoreManagerInterface&MockObject */
    private StoreManagerInterface $storeManager;

    /** @var ExternalMedia */
    private ExternalMedia $externalMedia;

    protected function setUp(): void
    {
        $this->apiKeyValidator = $this->createMock(ApiKeyValidator::class);
        $this->mediaDir = $this->createMock(WriteInterface::class);
        $this->filesystem = $this->createMock(Filesystem::class);
        $this->filesystem->method('getDirectoryWrite')
            ->with(DirectoryList::MEDIA)
            ->willReturn($this->mediaDir);

        $store = $this->createMock(Store::class);
        $store->method('getBaseUrl')
            ->with(UrlInterface::URL_TYPE_MEDIA)
            ->willReturn('https://www.evrig.com/media/');

        $this->storeManager = $this->createMock(StoreManagerInterface::class);
        $this->storeManager->method('getStore')->willReturn($store);

        $this->externalMedia = new ExternalMedia(
            $this->apiKeyValidator,
            $this->filesystem,
            $this->storeManager,
            $this->createMock(LoggerInterface::class)
        );
    }

    public function testUploadsValidJpegToBlogPostMediaDirectory(): void
    {
        $jpegBytes = "\xFF\xD8\xFF\xE0" . str_repeat("\x00", 32);

        $this->apiKeyValidator->expects($this->once())
            ->method('validate')
            ->with('External Blog Media');

        $this->mediaDir->expects($this->once())
            ->method('create')
            ->with('blog/post');

        $this->mediaDir->method('isExist')
            ->with('blog/post/adobe-commerce-b2b.jpg')
            ->willReturn(false);

        $this->mediaDir->expects($this->once())
            ->method('writeFile')
            ->with('blog/post/adobe-commerce-b2b.jpg', $jpegBytes);

        $result = $this->externalMedia->uploadMedia(
            'Adobe Commerce B2B!!.jpg',
            base64_encode($jpegBytes),
            'image/jpeg'
        );

        $this->assertTrue($result['success']);
        $this->assertSame('blog/post/adobe-commerce-b2b.jpg', $result['path']);
        $this->assertSame('https://www.evrig.com/media/blog/post/adobe-commerce-b2b.jpg', $result['url']);
        $this->assertSame('adobe-commerce-b2b.jpg', $result['filename']);
        $this->assertSame('image/jpeg', $result['mime_type']);
        $this->assertSame(strlen($jpegBytes), $result['bytes']);
    }

    public function testAcceptsDataUriPrefixAndPngWebpGifFormats(): void
    {
        $pngBytes = "\x89PNG\r\n\x1a\n" . str_repeat("\x01", 20);
        $webpBytes = 'RIFF' . "\x10\x00\x00\x00" . 'WEBP' . str_repeat("\x00", 16);
        $gifBytes = 'GIF89a' . str_repeat("\x00", 12);

        $this->mediaDir->method('isExist')->willReturn(false);

        $r1 = $this->externalMedia->uploadMedia('chart.png', 'data:image/png;base64,' . base64_encode($pngBytes));
        $this->assertSame('image/png', $r1['mime_type']);
        $this->assertSame('blog/post/chart.png', $r1['path']);

        $r2 = $this->externalMedia->uploadMedia('hero.webp', base64_encode($webpBytes), 'image/webp');
        $this->assertSame('image/webp', $r2['mime_type']);

        $r3 = $this->externalMedia->uploadMedia('anim.gif', base64_encode($gifBytes));
        $this->assertSame('image/gif', $r3['mime_type']);
    }

    public function testAvoidsOverwritingExistingFilename(): void
    {
        $jpegBytes = "\xFF\xD8\xFF\xE0" . str_repeat("\x00", 16);

        $this->mediaDir->method('isExist')
            ->willReturnCallback(fn (string $p): bool => $p === 'blog/post/hero.jpg');

        $this->mediaDir->expects($this->once())
            ->method('writeFile')
            ->with('blog/post/hero-2.jpg', $jpegBytes);

        $result = $this->externalMedia->uploadMedia('hero.jpg', base64_encode($jpegBytes));
        $this->assertSame('blog/post/hero-2.jpg', $result['path']);
        $this->assertSame('hero-2.jpg', $result['filename']);
    }

    public function testRejectsPathTraversal(): void
    {
        $this->mediaDir->expects($this->never())->method('writeFile');
        $this->expectException(InputException::class);

        $this->externalMedia->uploadMedia('../evil.jpg', base64_encode("\xFF\xD8\xFF\xE0"));
    }

    public function testRejectsDisallowedExtension(): void
    {
        $this->mediaDir->expects($this->never())->method('writeFile');
        $this->expectException(InputException::class);

        $this->externalMedia->uploadMedia('shell.php', base64_encode('<?php echo 1;'));
    }

    public function testRejectsMagicByteMismatch(): void
    {
        $this->mediaDir->expects($this->never())->method('writeFile');
        $this->expectException(InputException::class);

        // PNG bytes masquerading as .jpg
        $pngBytes = "\x89PNG\r\n\x1a\n" . str_repeat("\x01", 16);
        $this->externalMedia->uploadMedia('fake.jpg', base64_encode($pngBytes));
    }

    public function testRejectsDeclaredMimeMismatch(): void
    {
        $this->mediaDir->expects($this->never())->method('writeFile');
        $this->expectException(InputException::class);

        $jpegBytes = "\xFF\xD8\xFF\xE0" . str_repeat("\x00", 16);
        $this->externalMedia->uploadMedia('hero.jpg', base64_encode($jpegBytes), 'image/png');
    }

    public function testRejectsInvalidBase64(): void
    {
        $this->mediaDir->expects($this->never())->method('writeFile');
        $this->expectException(InputException::class);

        $this->externalMedia->uploadMedia('hero.jpg', 'not-valid-base64!!!');
    }

    public function testRejectsOversizedPayload(): void
    {
        $this->mediaDir->expects($this->never())->method('writeFile');
        $this->expectException(InputException::class);

        $tooBig = "\xFF\xD8\xFF\xE0" . str_repeat('A', ExternalMedia::MAX_BYTES);
        $this->externalMedia->uploadMedia('huge.jpg', base64_encode($tooBig));
    }

    public function testAuthFailureBlocksWrite(): void
    {
        $this->apiKeyValidator->method('validate')
            ->willThrowException(new AuthorizationException(__('Invalid RequestDesk API key')));
        $this->mediaDir->expects($this->never())->method('writeFile');

        $this->expectException(AuthorizationException::class);
        $this->externalMedia->uploadMedia('hero.jpg', base64_encode("\xFF\xD8\xFF\xE0"));
    }
}
