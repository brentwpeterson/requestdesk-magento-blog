<?php
/**
 * RequestDesk Blog - Podcast Show Form Data Provider
 *
 * @category  RequestDesk
 * @package   RequestDesk_Blog
 */

declare(strict_types=1);

namespace RequestDesk\Blog\Model\Podcast\Show;

use Magento\Framework\App\Request\DataPersistorInterface;
use Magento\Ui\DataProvider\AbstractDataProvider;
use RequestDesk\Blog\Model\ResourceModel\Podcast\Show\CollectionFactory;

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
     * @param array $meta
     * @param array $data
     */
    public function __construct(
        $name,
        $primaryFieldName,
        $requestFieldName,
        CollectionFactory $collectionFactory,
        private readonly DataPersistorInterface $dataPersistor,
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
        foreach ($this->collection->getItems() as $show) {
            $row = $show->getData();
            // The select matches option values as strings.
            $row['status'] = (string) (int) $show->getData('status');
            $this->loadedData[(int) $show->getId()] = $row;
        }

        // What was typed into a save that failed, so it is not lost.
        $rejected = $this->dataPersistor->get('requestdesk_blog_show');
        if (!empty($rejected)) {
            $this->loadedData[(int) ($rejected['show_id'] ?? 0) ?: ''] = $rejected;
            $this->dataPersistor->clear('requestdesk_blog_show');
        }

        return $this->loadedData;
    }
}
