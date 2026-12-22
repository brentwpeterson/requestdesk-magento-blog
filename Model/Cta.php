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

use Magento\Framework\DataObject\IdentityInterface;
use Magento\Framework\Model\AbstractModel;
use RequestDesk\Blog\Model\ResourceModel\Cta as CtaResource;

/**
 * A call to action shown inside blog posts.
 *
 * It is never written into a post. Block\PostView adds it to the rendered body,
 * so one edit here reaches every post that shows it.
 */
class Cta extends AbstractModel implements IdentityInterface
{
    public const APPLIES_TO_ALL = 'all';
    public const APPLIES_TO_SELECTED = 'selected';

    /** Shown on a post no other call to action matches. */
    public const APPLIES_TO_DEFAULT = 'default';

    public const PLACEMENT_AFTER_PARAGRAPH = 'after_paragraph';
    public const PLACEMENT_MIDDLE = 'middle';
    public const PLACEMENT_BEFORE_QA = 'before_qa';
    public const PLACEMENT_END = 'end';

    /**
     * Value of requestdesk_blog_post.cta_id that turns calls to action off for the
     * post. NULL means "follow the rules", any other number names one.
     */
    public const POST_NONE = 0;

    /**
     * @inheritdoc
     */
    protected function _construct(): void
    {
        $this->_init(CtaResource::class);
    }

    /**
     * Whether it is enabled and inside its dates.
     *
     * @param string|null $now UTC datetime, the current time when omitted
     * @return bool
     */
    public function isLive(?string $now = null): bool
    {
        $now ??= gmdate('Y-m-d H:i:s');
        $start = (string) $this->getData('start_at');
        $end = (string) $this->getData('end_at');

        return (int) $this->getData('status') === 1
            && ($start === '' || $start <= $now)
            && ($end === '' || $end > $now);
    }

    /**
     * Ids stored in one of the comma-separated rule columns.
     *
     * @param string $column category_ids, tag_ids or post_ids
     * @return int[]
     */
    public function getRuleIds(string $column): array
    {
        return array_values(array_filter(array_map('intval', explode(',', (string) $this->getData($column)))));
    }

    /**
     * Cache tag for full page cache invalidation, see BlogCache.
     *
     * @return string[]
     */
    public function getIdentities(): array
    {
        return [BlogCache::TAG];
    }
}
