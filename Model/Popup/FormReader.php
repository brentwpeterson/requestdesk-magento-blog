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

namespace RequestDesk\Blog\Model\Popup;

use Magento\Framework\Data\OptionSourceInterface;
use Magento\Framework\Exception\LocalizedException;
use RequestDesk\Blog\Model\Popup;
use RequestDesk\Blog\Model\Popup\Source\AppliesTo;
use RequestDesk\Blog\Model\Popup\Source\Device;
use RequestDesk\Blog\Model\Popup\Source\Frequency;
use RequestDesk\Blog\Model\Popup\Source\Trigger;

/**
 * Turns the posted popup form into column values, and refuses what cannot work.
 */
class FormReader
{
    /**
     * The posted fields as column values. The image is handled by the controller.
     *
     * @param array $data
     * @return array
     * @throws LocalizedException
     */
    public function read(array $data): array
    {
        return $this->readMessage($data) + $this->readPages($data) + $this->readTiming($data) + [
            'status' => (int) (bool) ($data['status'] ?? 0),
            'sort_order' => $this->readNumber($data, 'sort_order', 0, 0, 1000000),
        ];
    }

    /**
     * What the popup says.
     *
     * @param array $data
     * @return array
     * @throws LocalizedException
     */
    private function readMessage(array $data): array
    {
        $fields = [];
        foreach (['name', 'heading', 'body', 'button_label', 'button_url', 'image_alt'] as $key) {
            $fields[$key] = trim((string) ($data[$key] ?? '')) ?: null;
        }
        $fields['cms_block_id'] = (int) ($data['cms_block_id'] ?? 0) ?: null;

        if ($fields['name'] === null) {
            throw new LocalizedException(__('%1 is required.', __('Name')));
        }
        if ($fields['heading'] === null && $fields['cms_block_id'] === null) {
            throw new LocalizedException(__('Enter a Heading or choose a CMS Block.'));
        }
        if (($fields['button_label'] === null) !== ($fields['button_url'] === null)) {
            throw new LocalizedException(__('A button needs both Button Text and Button Link.'));
        }
        if ($fields['button_url'] !== null) {
            if (mb_strlen($fields['button_url'], 'UTF-8') > 1024) {
                throw new LocalizedException(__('Button Link must be 1024 characters or fewer.'));
            }
            if (!preg_match('#^(https?://|/|\#|mailto:|tel:)#i', $fields['button_url'])) {
                throw new LocalizedException(
                    __('Button Link must start with https://, http://, /, #, mailto: or tel:.')
                );
            }
        }

        return $fields;
    }

    /**
     * Where the popup shows.
     *
     * @param array $data
     * @return array
     * @throws LocalizedException
     */
    private function readPages(array $data): array
    {
        $categoryIds = array_unique(array_filter(array_map('intval', (array) ($data['category_ids'] ?? []))));
        $storeIds = array_unique(array_map('intval', (array) ($data['store_ids'] ?? [0])));
        $fields = [
            'applies_to' => $this->readOption($data, 'applies_to', new AppliesTo()),
            'url_paths' => $this->readPaths((string) ($data['url_paths'] ?? '')),
            'category_ids' => $categoryIds !== [] ? implode(',', $categoryIds) : null,
            'store_ids' => $storeIds === [] || in_array(0, $storeIds, true) ? '0' : implode(',', $storeIds),
            'device' => $this->readOption($data, 'device', new Device()),
        ];
        if ($fields['applies_to'] === Popup::APPLIES_TO_SELECTED
            && $fields['url_paths'] === null
            && $fields['category_ids'] === null
        ) {
            throw new LocalizedException(__('Enter at least one page address or choose a product category.'));
        }

        return $fields;
    }

    /**
     * When the popup opens, how often, and between which dates.
     *
     * @param array $data
     * @return array
     * @throws LocalizedException
     */
    private function readTiming(array $data): array
    {
        $fields = [
            'trigger_type' => $this->readOption($data, 'trigger_type', new Trigger()),
            'delay_seconds' => $this->readNumber($data, 'delay_seconds', 5, 0, 3600),
            'scroll_percent' => $this->readNumber($data, 'scroll_percent', 50, 1, 100),
            'frequency' => $this->readOption($data, 'frequency', new Frequency()),
            'frequency_days' => $this->readNumber($data, 'frequency_days', 7, 1, 3650),
            'start_at' => $this->readDate((string) ($data['start_at'] ?? '')),
            'end_at' => $this->readDate((string) ($data['end_at'] ?? '')),
        ];
        if ($fields['start_at'] && $fields['end_at'] && $fields['end_at'] <= $fields['start_at']) {
            throw new LocalizedException(__('End Date must be after Start Date.'));
        }

        return $fields;
    }

    /**
     * Page addresses, one per line. A pasted full address keeps only its path.
     *
     * @param string $value
     * @return string|null
     */
    private function readPaths(string $value): ?string
    {
        $paths = [];
        foreach (preg_split('/\R/', $value) ?: [] as $line) {
            $line = trim($line);
            if ($line === '') {
                continue;
            }
            $line = (string) preg_replace('#^https?://[^/?\#]+#i', '', $line);
            $line = preg_split('/[?\#]/', $line)[0];
            $paths[] = str_starts_with($line, '/') || str_starts_with($line, '*') ? $line : '/' . $line;
        }

        return $paths !== [] ? implode("\n", array_unique($paths)) : null;
    }

    /**
     * A posted select value, refused when it is not one of the options.
     *
     * @param array $data
     * @param string $key
     * @param OptionSourceInterface $source
     * @return string
     * @throws LocalizedException
     */
    private function readOption(array $data, string $key, OptionSourceInterface $source): string
    {
        $value = (string) ($data[$key] ?? '');
        if (!in_array($value, array_column($source->toOptionArray(), 'value'), true)) {
            throw new LocalizedException(__('Please choose a valid option for %1.', $key));
        }

        return $value;
    }

    /**
     * A posted whole number kept inside its limits.
     *
     * @param array $data
     * @param string $key
     * @param int $default Used when the field is empty
     * @param int $min
     * @param int $max
     * @return int
     */
    private function readNumber(array $data, string $key, int $default, int $min, int $max): int
    {
        $value = trim((string) ($data[$key] ?? ''));

        return $value === '' ? $default : max($min, min($max, (int) $value));
    }

    /**
     * A posted date as a UTC datetime, null when empty. The date field posts UTC,
     * having converted from the store time zone in the browser.
     *
     * @param string $value
     * @return string|null
     * @throws LocalizedException
     */
    private function readDate(string $value): ?string
    {
        if (trim($value) === '') {
            return null;
        }
        try {
            return (new \DateTimeImmutable($value, new \DateTimeZone('UTC')))
                ->setTimezone(new \DateTimeZone('UTC'))
                ->format('Y-m-d H:i:s');
        } catch (\Exception $e) {
            throw new LocalizedException(__('"%1" is not a valid date.', $value));
        }
    }
}
