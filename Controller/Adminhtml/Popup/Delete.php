<?php
/**
 * RequestDesk Blog - Popup Delete Controller
 *
 * @category  RequestDesk
 * @package   RequestDesk_Blog
 */

declare(strict_types=1);

namespace RequestDesk\Blog\Controller\Adminhtml\Popup;

use Magento\Backend\App\Action;
use Magento\Backend\App\Action\Context;
use Magento\Framework\Exception\LocalizedException;
use RequestDesk\Blog\Model\ResourceModel\Popup as PopupResource;
use RequestDesk\Blog\Model\PopupFactory;

class Delete extends Action
{
    /**
     * Authorization level
     */
    public const ADMIN_RESOURCE = 'RequestDesk_Blog::popups';

    /**
     * @param Context $context
     * @param PopupFactory $popupFactory
     * @param PopupResource $popupResource
     */
    public function __construct(
        Context $context,
        private readonly PopupFactory $popupFactory,
        private readonly PopupResource $popupResource
    ) {
        parent::__construct($context);
    }

    /**
     * Delete a popup.
     *
     * @return \Magento\Framework\Controller\Result\Redirect
     */
    public function execute()
    {
        $resultRedirect = $this->resultRedirectFactory->create();
        $popupId = (int)$this->getRequest()->getParam('popup_id');

        if (!$popupId) {
            $this->messageManager->addErrorMessage(__('popup ID is required.'));
            return $resultRedirect->setPath('*/*/');
        }

        try {
            $popup = $this->popupFactory->create();
            $this->popupResource->load($popup, $popupId);
            if (!$popup->getId()) {
                $this->messageManager->addErrorMessage(__('This popup no longer exists.'));
                return $resultRedirect->setPath('*/*/');
            }

            $this->popupResource->delete($popup);
            $this->messageManager->addSuccessMessage(__('The popup has been deleted.'));
        } catch (LocalizedException $e) {
            $this->messageManager->addErrorMessage($e->getMessage());
        } catch (\Exception $e) {
            $this->messageManager->addErrorMessage(__('An error occurred while deleting the popup.'));
        }

        return $resultRedirect->setPath('*/*/');
    }
}
