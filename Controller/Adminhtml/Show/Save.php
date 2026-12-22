<?php
/**
 * RequestDesk Blog - Admin Save Podcast Show
 *
 * @category  RequestDesk
 * @package   RequestDesk_Blog
 */

declare(strict_types=1);

namespace RequestDesk\Blog\Controller\Adminhtml\Show;

use Magento\Backend\App\Action;
use Magento\Backend\App\Action\Context;
use Magento\Framework\App\Request\DataPersistorInterface;
use Magento\Framework\Exception\LocalizedException;
use Psr\Log\LoggerInterface;
use RequestDesk\Blog\Model\Podcast\ShowFactory;
use RequestDesk\Blog\Model\ResourceModel\Podcast\Show as ShowResource;

class Save extends Action
{
    /**
     * Authorization level
     */
    public const ADMIN_RESOURCE = 'RequestDesk_Blog::podcasts';

    /**
     * @param Context $context
     * @param ShowFactory $showFactory
     * @param ShowResource $showResource
     * @param DataPersistorInterface $dataPersistor
     * @param LoggerInterface $logger
     */
    public function __construct(
        Context $context,
        private readonly ShowFactory $showFactory,
        private readonly ShowResource $showResource,
        private readonly DataPersistorInterface $dataPersistor,
        private readonly LoggerInterface $logger
    ) {
        parent::__construct($context);
    }

    /**
     * Save podcast show
     *
     * @return \Magento\Framework\Controller\Result\Redirect
     */
    public function execute()
    {
        $resultRedirect = $this->resultRedirectFactory->create();
        $data = $this->getRequest()->getPostValue();
        if (!$data) {
            return $resultRedirect->setPath('*/*/');
        }

        $showId = (int) ($data['show_id'] ?? 0);

        try {
            $show = $this->showFactory->create();
            if ($showId) {
                $this->showResource->load($show, $showId);
                if (!$show->getId()) {
                    throw new LocalizedException(__('This podcast show no longer exists.'));
                }
            }

            $name = trim((string) ($data['name'] ?? ''));
            if ($name === '') {
                throw new LocalizedException(__('%1 is required.', __('Name')));
            }
            $show->addData([
                'name' => $name,
                'description' => trim((string) ($data['description'] ?? '')) ?: null,
                'status' => (int) (bool) ($data['status'] ?? 0),
                'sort_order' => max(0, (int) ($data['sort_order'] ?? 0)),
            ]);
            $this->showResource->save($show);

            $this->messageManager->addSuccessMessage(__('The podcast show has been saved.'));
            if ($this->getRequest()->getParam('back')) {
                return $resultRedirect->setPath('*/*/edit', ['show_id' => $show->getId()]);
            }
            return $resultRedirect->setPath('*/*/');
        } catch (LocalizedException $e) {
            $this->messageManager->addErrorMessage($e->getMessage());
        } catch (\Exception $e) {
            $this->logger->error('RequestDesk Blog: failed to save podcast show', ['exception' => $e]);
            $this->messageManager->addErrorMessage(__('An error occurred while saving the podcast show.'));
        }

        $this->dataPersistor->set('requestdesk_blog_show', $data);
        return $resultRedirect->setPath('*/*/edit', $showId ? ['show_id' => $showId] : []);
    }
}
