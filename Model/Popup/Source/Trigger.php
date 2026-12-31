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
 * What opens a popup.
 */
class Trigger implements OptionSourceInterface
{
    /**
     * @inheritdoc
     */
    public function toOptionArray(): array
    {
        return [
            ['value' => Popup::TRIGGER_LOAD, 'label' => __('When the page loads')],
            ['value' => Popup::TRIGGER_DELAY, 'label' => __('After a number of seconds')],
            ['value' => Popup::TRIGGER_SCROLL, 'label' => __('After scrolling down the page')],
            ['value' => Popup::TRIGGER_EXIT, 'label' => __('When the visitor is about to leave')],
        ];
    }
}
