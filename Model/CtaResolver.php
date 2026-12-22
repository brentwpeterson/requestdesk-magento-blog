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

use RequestDesk\Blog\Model\ResourceModel\Cta\CollectionFactory;

/**
 * Chooses the call to action a post shows. A post shows one at most.
 *
 * The post's own choice wins: "None" shows nothing, and a named one is shown
 * whatever its rules say. A named one that is disabled, outside its dates or
 * deleted never shows, and the post goes back to the rules. Among several that
 * match, the lowest Priority number wins, then the newest.
 */
class CtaResolver
{
    /**
     * @param CollectionFactory $collectionFactory
     * @param PostCategoryResolver $categoryResolver
     * @param TagResolver $tagResolver
     */
    public function __construct(
        private readonly CollectionFactory $collectionFactory,
        private readonly PostCategoryResolver $categoryResolver,
        private readonly TagResolver $tagResolver
    ) {
    }

    /**
     * The call to action for a post, or null when it shows none.
     *
     * @param int $postId
     * @param int|null $choice The post's cta_id
     * @return Cta|null
     */
    public function resolve(int $postId, ?int $choice): ?Cta
    {
        if ($choice === Cta::POST_NONE) {
            return null;
        }

        $live = $this->getLive();
        if ($choice !== null && isset($live[$choice])) {
            return $live[$choice];
        }

        $categoryIds = null;
        $tagIds = null;
        $default = null;
        foreach ($live as $cta) {
            if ($cta->getData('applies_to') === Cta::APPLIES_TO_DEFAULT) {
                $default ??= $cta;
                continue;
            }
            if ($cta->getData('applies_to') === Cta::APPLIES_TO_ALL) {
                return $cta;
            }
            $categoryIds ??= array_map('intval', $this->categoryResolver->getCategoryIdsForPost($postId));
            $tagIds ??= array_map('intval', $this->tagResolver->getTagIdsForPost($postId));

            if (in_array($postId, $cta->getRuleIds('post_ids'), true)
                || array_intersect($categoryIds, $cta->getRuleIds('category_ids')) !== []
                || array_intersect($tagIds, $cta->getRuleIds('tag_ids')) !== []
            ) {
                return $cta;
            }
        }

        return $default;
    }

    /**
     * Live calls to action by id, in the order they win.
     *
     * @return array<int, Cta>
     */
    private function getLive(): array
    {
        $collection = $this->collectionFactory->create();
        $collection->addFieldToFilter('status', 1);
        $collection->setOrder('sort_order', 'ASC');
        $collection->setOrder('cta_id', 'DESC');

        $live = [];
        foreach ($collection->getItems() as $cta) {
            if ($cta->isLive()) {
                $live[(int) $cta->getId()] = $cta;
            }
        }

        return $live;
    }
}
