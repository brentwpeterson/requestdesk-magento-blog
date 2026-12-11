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

namespace RequestDesk\Blog\Api;

interface ExternalMediaInterface
{
    /**
     * Upload a blog featured image into Magento pub/media/blog/post.
     *
     * Authenticated via the X-RequestDesk-Key header (same as ExternalBlogInterface).
     * Returns the media-relative path (e.g. "blog/post/my-post.jpg") suitable for
     * ExternalBlogInterface::createPost(featuredImage: ...) along with the resolved URL.
     *
     * @param string $filename Target filename with allowed image extension (jpg, jpeg, png, gif, webp)
     * @param string $contentBase64 Raw base64-encoded image bytes (optional data:image/...;base64, prefix accepted)
     * @param string|null $mimeType Optional declared MIME type; if supplied, must match detected image bytes
     * @return mixed[]
     */
    public function uploadMedia(
        string $filename,
        string $contentBase64,
        ?string $mimeType = null
    ): array;
}
