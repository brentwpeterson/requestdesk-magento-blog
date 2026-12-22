<?php
/**
 * RequestDesk Blog - Podcast Show Delete Controller
 *
 * @category  RequestDesk
 * @package   RequestDesk_Blog
 */

declare(strict_types=1);

namespace RequestDesk\Blog\Controller\Adminhtml\Show;

use Magento\Backend\App\Action;
use Magento\Backend\App\Action\Context;
use Magento\Framework\Exception\LocalizedException;
use RequestDesk\Blog\Model\ResourceModel\Podcast\Show as ShowResource;
use RequestDesk\Blog\Model\Podcast\ShowFactory;

class Delete extends Action
{
    /**
     * Authorization level
     */
    public const ADMIN_RESOURCE = 'RequestDesk_Blog::podcasts';

    /**
     * @param Context $context
     * @param ShowFactory $showFactory
     * @param ShowResource $showResource
     */
    public function __construct(
        Context $context,
        private readonly ShowFactory $showFactory,
        private readonly ShowResource $showResource
    ) {
        parent::__construct($context);
    }

    /**
     * Delete a podcast show.
     *
     * @return \Magento\Framework\Controller\Result\Redirect
     */
    public function execute()
    {
        $resultRedirect = $this->resultRedirectFactory->create();
        $showId = (int)$this->getRequest()->getParam('show_id');

        if (!$showId) {
            $this->messageManager->addErrorMessage(__('Podcast show ID is required.'));
            return $resultRedirect->setPath('*/*/');
        }

        try {
            $show = $this->showFactory->create();
            $this->showResource->load($show, $showId);
            if (!$show->getId()) {
                $this->messageManager->addErrorMessage(__('This podcast show no longer exists.'));
                return $resultRedirect->setPath('*/*/');
            }

            $this->showResource->delete($show);
            $this->messageManager->addSuccessMessage(__('The podcast show has been deleted.'));
        } catch (LocalizedException $e) {
            $this->messageManager->addErrorMessage($e->getMessage());
        } catch (\Exception $e) {
            $this->messageManager->addErrorMessage(__('An error occurred while deleting the podcast show.'));
        }

        return $resultRedirect->setPath('*/*/');
    }
}
