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

namespace RequestDesk\Blog\Setup\Patch\Data;

use Magento\Framework\App\ResourceConnection;
use Magento\Framework\Setup\Patch\DataPatchInterface;
use RequestDesk\Blog\Model\OriginalImagePath;

/**
 * Points images already picked from the gallery at the original file.
 *
 * Up to 1.16.0 a "Select from Gallery" pick was stored as the reduced copy under
 * .renditions, see OriginalImagePath. New picks are stored as the original; this
 * repairs the posts, authors and calls to action saved before that. Rows whose
 * original is gone keep the copy. No image file is moved or deleted.
 */
class UseOriginalGalleryImages implements DataPatchInterface
{
    /**
     * Table => [id column, image column].
     */
    private const IMAGE_COLUMNS = [
        'requestdesk_blog_post' => ['post_id', 'featured_image'],
        'requestdesk_blog_author' => ['author_id', 'avatar'],
        'requestdesk_blog_cta' => ['cta_id', 'image'],
    ];

    /**
     * @param ResourceConnection $resource
     * @param OriginalImagePath $originalImagePath
     */
    public function __construct(
        private readonly ResourceConnection $resource,
        private readonly OriginalImagePath $originalImagePath
    ) {
    }

    /**
     * @inheritdoc
     */
    public static function getDependencies(): array
    {
        return [];
    }

    /**
     * @inheritdoc
     */
    public function getAliases(): array
    {
        return [];
    }

    /**
     * @inheritdoc
     */
    public function apply(): self
    {
        $connection = $this->resource->getConnection();

        foreach (self::IMAGE_COLUMNS as $name => [$idColumn, $imageColumn]) {
            $table = $this->resource->getTableName($name);
            if (!$connection->isTableExists($table)) {
                continue;
            }

            $rows = $connection->fetchPairs(
                $connection->select()
                    ->from($table, [$idColumn, $imageColumn])
                    ->where($imageColumn . ' LIKE ?', OriginalImagePath::RENDITIONS_DIR . '%')
            );

            foreach ($rows as $id => $path) {
                $original = $this->originalImagePath->resolve((string)$path);
                if ($original !== $path) {
                    $connection->update($table, [$imageColumn => $original], [$idColumn . ' = ?' => (int)$id]);
                }
            }
        }

        return $this;
    }
}
