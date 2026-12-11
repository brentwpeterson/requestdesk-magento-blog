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

// phpcs:disable Generic.Files.LineLength.TooLong

namespace RequestDesk\Blog\Model;

use Magento\Framework\App\Filesystem\DirectoryList;
use Magento\Framework\Exception\InputException;
use Magento\Framework\Filesystem;
use Magento\Store\Model\StoreManagerInterface;
use Psr\Log\LoggerInterface;
use RequestDesk\Blog\Api\ExternalMediaInterface;
use RequestDesk\Blog\Block\ImageUrl;

/**
 * External Blog Media Upload Service
 *
 * Writes validated featured images into pub/media/blog/post (matching PostImageUploader's
 * basePath) for posts pushed through ExternalBlogInterface, authenticated by X-RequestDesk-Key.
 */
class ExternalMedia implements ExternalMediaInterface
{
    public const MEDIA_SUBDIR = 'blog/post';
    public const MAX_BYTES = 10485760; // 10 MiB

    private const ALLOWED_EXTENSION_MIME = [
        'jpg' => 'image/jpeg',
        'jpeg' => 'image/jpeg',
        'png' => 'image/png',
        'gif' => 'image/gif',
        'webp' => 'image/webp',
    ];

    /**
     * @param ApiKeyValidator $apiKeyValidator
     * @param Filesystem $filesystem
     * @param StoreManagerInterface $storeManager
     * @param LoggerInterface $logger
     */
    public function __construct(
        private readonly ApiKeyValidator $apiKeyValidator,
        private readonly Filesystem $filesystem,
        private readonly StoreManagerInterface $storeManager,
        private readonly LoggerInterface $logger
    ) {
    }

    /**
     * @inheritDoc
     */
    public function uploadMedia(
        string $filename,
        string $contentBase64,
        ?string $mimeType = null
    ): array {
        $this->apiKeyValidator->validate('External Blog Media');

        [$stem, $ext, $expectedMime] = $this->parseFilename($filename);
        $binary = $this->decodePayload($contentBase64);
        $detectedMime = $this->detectImageMime($binary);

        if ($detectedMime === null) {
            throw new InputException(__('Uploaded file is not a supported JPEG, PNG, GIF, or WebP image.'));
        }
        if ($detectedMime !== $expectedMime) {
            throw new InputException(
                __('File extension ".%1" does not match detected image type "%2".', $ext, $detectedMime)
            );
        }

        if ($mimeType !== null && trim($mimeType) !== '') {
            $normalizedDeclared = $this->normalizeMime($mimeType);
            if ($normalizedDeclared !== $detectedMime) {
                throw new InputException(
                    __('Declared MIME type "%1" does not match detected image type "%2".', $mimeType, $detectedMime)
                );
            }
        }

        $mediaDir = $this->filesystem->getDirectoryWrite(DirectoryList::MEDIA);
        $mediaDir->create(self::MEDIA_SUBDIR);

        $finalName = $this->pickUniqueFilename($mediaDir, $stem, $ext);
        $relativePath = self::MEDIA_SUBDIR . '/' . $finalName;

        $mediaDir->writeFile($relativePath, $binary);

        $resolvedUrl = ImageUrl::resolve($relativePath, $this->storeManager);
        $this->logger->info('RequestDesk External Blog Media: Uploaded image', [
            'path' => $relativePath,
            'mime_type' => $detectedMime,
            'bytes' => strlen($binary),
        ]);

        return [
            'success' => true,
            'path' => $relativePath,
            'url' => $resolvedUrl,
            'filename' => $finalName,
            'mime_type' => $detectedMime,
            'bytes' => strlen($binary),
        ];
    }

    /**
     * Validate and sanitize filename into [stem, extension, expectedMime].
     *
     * @param string $filename
     * @return array{0: string, 1: string, 2: string}
     * @throws InputException
     */
    private function parseFilename(string $filename): array
    {
        $raw = trim($filename);
        if (
            $raw === ''
            || str_contains($raw, '/')
            || str_contains($raw, '\\')
            || str_contains($raw, '..')
            || str_contains($raw, "\0")
        ) {
            throw new InputException(__('Invalid filename: path separators and traversal sequences are not allowed.'));
        }

        $dotPos = strrpos($raw, '.');
        if ($dotPos === false || $dotPos === 0 || $dotPos === strlen($raw) - 1) {
            throw new InputException(__('Filename must include a valid image extension (jpg, jpeg, png, gif, webp).'));
        }

        $ext = strtolower(substr($raw, $dotPos + 1));
        if (!isset(self::ALLOWED_EXTENSION_MIME[$ext])) {
            throw new InputException(__('Unsupported image extension ".%1". Allowed: jpg, jpeg, png, gif, webp.', $ext));
        }

        $stem = strtolower(substr($raw, 0, $dotPos));
        $stem = preg_replace('/[^a-z0-9]+/', '-', $stem) ?? '';
        $stem = trim(substr(trim($stem, '-'), 0, 90), '-');
        if ($stem === '') {
            $stem = 'image';
        }

        return [$stem, $ext, self::ALLOWED_EXTENSION_MIME[$ext]];
    }

    /**
     * Decode base64 payload and enforce size bounds.
     *
     * @param string $contentBase64
     * @return string
     * @throws InputException
     */
    private function decodePayload(string $contentBase64): string
    {
        $payload = trim($contentBase64);
        if ($payload === '') {
            throw new InputException(__('Image contentBase64 is empty.'));
        }

        if (preg_match('/^data:image\/[a-z0-9.+-]+;base64,(.*)$/is', $payload, $matches)) {
            $payload = $matches[1];
        }

        $payload = preg_replace('/\s+/', '', $payload) ?? '';
        // Fast pre-check before allocating decoded buffer
        if ((int) ceil(strlen($payload) * 3 / 4) > self::MAX_BYTES + 4) {
            throw new InputException(__('Image exceeds maximum allowed size of 10 MB.'));
        }

        $binary = base64_decode($payload, true);
        if ($binary === false || $binary === '') {
            throw new InputException(__('Invalid base64 image payload.'));
        }

        if (strlen($binary) > self::MAX_BYTES) {
            throw new InputException(__('Image exceeds maximum allowed size of 10 MB.'));
        }

        return $binary;
    }

    /**
     * Detect image MIME type strictly from binary magic bytes.
     *
     * @param string $binary
     * @return string|null
     */
    private function detectImageMime(string $binary): ?string
    {
        $len = strlen($binary);
        if ($len >= 3 && substr($binary, 0, 3) === "\xFF\xD8\xFF") {
            return 'image/jpeg';
        }
        if ($len >= 8 && substr($binary, 0, 8) === "\x89PNG\r\n\x1a\n") {
            return 'image/png';
        }
        if ($len >= 6 && (str_starts_with($binary, 'GIF87a') || str_starts_with($binary, 'GIF89a'))) {
            return 'image/gif';
        }
        if ($len >= 12 && substr($binary, 0, 4) === 'RIFF' && substr($binary, 8, 4) === 'WEBP') {
            return 'image/webp';
        }
        return null;
    }

    /**
     * Normalize common image MIME aliases.
     *
     * @param string $mime
     * @return string
     */
    private function normalizeMime(string $mime): string
    {
        $clean = strtolower(trim(explode(';', $mime, 2)[0]));
        return $clean === 'image/jpg' ? 'image/jpeg' : $clean;
    }

    /**
     * Pick a non-colliding filename under MEDIA_SUBDIR without overwriting existing files.
     *
     * @param \Magento\Framework\Filesystem\Directory\WriteInterface $mediaDir
     * @param string $stem
     * @param string $ext
     * @return string
     */
    private function pickUniqueFilename($mediaDir, string $stem, string $ext): string
    {
        $candidate = $stem . '.' . $ext;
        $suffix = 2;
        while ($mediaDir->isExist(self::MEDIA_SUBDIR . '/' . $candidate)) {
            $candidate = $stem . '-' . $suffix . '.' . $ext;
            $suffix++;
        }
        return $candidate;
    }
}
