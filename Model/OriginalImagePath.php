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

namespace RequestDesk\Blog\Model;

use Magento\Framework\App\Filesystem\DirectoryList;
use Magento\Framework\Filesystem;

/**
 * Swaps the reduced copy of a gallery image for the image it was made from.
 *
 * With Enable Image Optimization on (the Magento default), picking an image with
 * "Select from Gallery" hands the form the path of a copy scaled down to fit
 * 1000 x 1000, under media/.renditions, instead of the file that was picked.
 * Featured images run the full width of the post, so the copy looks soft there.
 *
 * The original keeps the same path without the .renditions folder. When it is no
 * longer on disk the copy is all there is, so the path is left alone.
 */
class OriginalImagePath
{
    /**
     * Folder Magento_MediaGalleryRenditions writes to, relative to media.
     */
    public const RENDITIONS_DIR = '.renditions/';

    /**
     * @param Filesystem $filesystem
     */
    public function __construct(
        private readonly Filesystem $filesystem
    ) {
    }

    /**
     * The original's media-relative path, or the path as given.
     *
     * @param string $path Media-relative path
     * @return string
     */
    public function resolve(string $path): string
    {
        if (!str_starts_with($path, self::RENDITIONS_DIR)) {
            return $path;
        }

        $original = substr($path, strlen(self::RENDITIONS_DIR));
        if ($original === '') {
            return $path;
        }

        return $this->filesystem->getDirectoryRead(DirectoryList::MEDIA)->isFile($original) ? $original : $path;
    }
}
