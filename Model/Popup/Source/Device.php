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
 * Screens a popup shows on.
 */
class Device implements OptionSourceInterface
{
    /**
     * @inheritdoc
     */
    public function toOptionArray(): array
    {
        return [
            ['value' => Popup::DEVICE_ALL, 'label' => __('Desktop and mobile')],
            ['value' => Popup::DEVICE_DESKTOP, 'label' => __('Desktop only')],
            ['value' => Popup::DEVICE_MOBILE, 'label' => __('Mobile only')],
        ];
    }
}
