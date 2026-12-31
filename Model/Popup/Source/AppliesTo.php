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

namespace RequestDesk\Blog\Model\Popup\Source;

use Magento\Framework\Data\OptionSourceInterface;
use RequestDesk\Blog\Model\Popup;

/**
 * Pages a popup shows on.
 */
class AppliesTo implements OptionSourceInterface
{
    /**
     * @inheritdoc
     */
    public function toOptionArray(): array
    {
        return [
            ['value' => Popup::APPLIES_TO_ALL, 'label' => __('Whole site')],
            ['value' => Popup::APPLIES_TO_HOME, 'label' => __('Home page')],
            ['value' => Popup::APPLIES_TO_BLOG, 'label' => __('Blog pages')],
            ['value' => Popup::APPLIES_TO_SELECTED, 'label' => __('Selected pages or product categories')],
        ];
    }
}
