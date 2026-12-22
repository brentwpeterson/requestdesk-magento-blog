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

namespace RequestDesk\Blog\Model\Cta\Source;

use Magento\Framework\Data\OptionSourceInterface;
use RequestDesk\Blog\Model\Cta;

/**
 * Where in the post a call to action goes.
 */
class Placement implements OptionSourceInterface
{
    /**
     * @inheritdoc
     */
    public function toOptionArray(): array
    {
        return [
            ['value' => Cta::PLACEMENT_AFTER_PARAGRAPH, 'label' => __('After a paragraph')],
            ['value' => Cta::PLACEMENT_MIDDLE, 'label' => __('Halfway through the post')],
            ['value' => Cta::PLACEMENT_BEFORE_QA, 'label' => __('Before the Q&A')],
            ['value' => Cta::PLACEMENT_END, 'label' => __('At the end of the post')],
        ];
    }
}
