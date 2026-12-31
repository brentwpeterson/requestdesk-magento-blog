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
 * How often one visitor sees a popup.
 */
class Frequency implements OptionSourceInterface
{
    /**
     * @inheritdoc
     */
    public function toOptionArray(): array
    {
        return [
            ['value' => Popup::FREQUENCY_DAYS, 'label' => __('Again after a number of days')],
            ['value' => Popup::FREQUENCY_VISIT, 'label' => __('Once per visit')],
            ['value' => Popup::FREQUENCY_ONCE, 'label' => __('Once')],
            ['value' => Popup::FREQUENCY_ALWAYS, 'label' => __('On every page view')],
        ];
    }
}
