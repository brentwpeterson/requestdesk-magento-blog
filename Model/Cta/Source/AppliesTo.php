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
 * Which posts a call to action is for.
 */
class AppliesTo implements OptionSourceInterface
{
    /**
     * @inheritdoc
     */
    public function toOptionArray(): array
    {
        return [
            ['value' => Cta::APPLIES_TO_ALL, 'label' => __('All posts')],
            ['value' => Cta::APPLIES_TO_SELECTED, 'label' => __('Selected categories, tags or posts')],
            ['value' => Cta::APPLIES_TO_DEFAULT, 'label' => __('Default: posts with no other call to action')],
        ];
    }
}
