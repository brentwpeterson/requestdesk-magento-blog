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

namespace RequestDesk\Blog\Model\Cta;

use Magento\Framework\App\Request\DataPersistorInterface;
use Magento\Ui\DataProvider\AbstractDataProvider;
use RequestDesk\Blog\Model\ImagePreview;
use RequestDesk\Blog\Model\ResourceModel\Cta\CollectionFactory;

class DataProvider extends AbstractDataProvider
{
    /**
     * @var array|null
     */
    private ?array $loadedData = null;

    /**
     * @param string $name
     * @param string $primaryFieldName
     * @param string $requestFieldName
     * @param CollectionFactory $collectionFactory
     * @param DataPersistorInterface $dataPersistor
     * @param ImagePreview $imagePreview
     * @param array $meta
     * @param array $data
     */
    public function __construct(
        $name,
        $primaryFieldName,
        $requestFieldName,
        CollectionFactory $collectionFactory,
        private readonly DataPersistorInterface $dataPersistor,
        private readonly ImagePreview $imagePreview,
        array $meta = [],
        array $data = []
    ) {
        $this->collection = $collectionFactory->create();
        parent::__construct($name, $primaryFieldName, $requestFieldName, $meta, $data);
    }

    /**
     * Get data
     *
     * @return array
     */
    public function getData(): array
    {
        if ($this->loadedData !== null) {
            return $this->loadedData;
        }

        $this->loadedData = [];
        foreach ($this->collection->getItems() as $cta) {
            $row = $cta->getData();
            // Selects, toggles and multiselects match option values as strings.
            $row['status'] = (string) (int) $cta->getData('status');
            foreach (['category_ids', 'tag_ids', 'post_ids'] as $column) {
                $row[$column] = array_map('strval', $cta->getRuleIds($column));
            }
            $row['image'] = $this->imagePreview->forUploader((string) $cta->getData('image'));
            $this->loadedData[(int) $cta->getId()] = $row;
        }

        // What was typed into a save that failed, so it is not lost.
        $rejected = $this->dataPersistor->get('requestdesk_blog_cta');
        if (!empty($rejected)) {
            $this->loadedData[(int) ($rejected['cta_id'] ?? 0) ?: ''] = $rejected;
            $this->dataPersistor->clear('requestdesk_blog_cta');
        }

        return $this->loadedData;
    }
}
