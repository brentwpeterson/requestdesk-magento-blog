<?php
/**
 * RequestDesk Blog - Popup Edit/New Controller
 *
 * @category  RequestDesk
 * @package   RequestDesk_Blog
 */

declare(strict_types=1);

namespace RequestDesk\Blog\Controller\Adminhtml\Popup;

use Magento\Backend\App\Action;
use Magento\Backend\App\Action\Context;
use Magento\Framework\View\Result\PageFactory;
use RequestDesk\Blog\Model\ResourceModel\Popup as PopupResource;
use RequestDesk\Blog\Model\PopupFactory;

class Edit extends Action
{
    /**
     * Authorization level
     */
    public const ADMIN_RESOURCE = 'RequestDesk_Blog::popups';

    /**
     * @var PageFactory
     */
    protected PageFactory $resultPageFactory;

    /**
     * @param Context $context
     * @param PageFactory $resultPageFactory
     * @param PopupFactory $popupFactory
     * @param PopupResource $popupResource
     */
    public function __construct(
        Context $context,
        PageFactory $resultPageFactory,
        private readonly PopupFactory $popupFactory,
        private readonly PopupResource $popupResource
    ) {
        parent::__construct($context);
        $this->resultPageFactory = $resultPageFactory;
    }

    /**
     * Edit or create a popup
     *
     * @return \Magento\Framework\View\Result\Page|\Magento\Framework\Controller\Result\Redirect
     */
    public function execute()
    {
        $popupId = (int)$this->getRequest()->getParam('popup_id');

        if ($popupId) {
            $popup = $this->popupFactory->create();
            $this->popupResource->load($popup, $popupId);
            if (!$popup->getId()) {
                $this->messageManager->addErrorMessage(__('This popup no longer exists.'));
                $resultRedirect = $this->resultRedirectFactory->create();
                return $resultRedirect->setPath('*/*/');
            }
        }

        $resultPage = $this->resultPageFactory->create();
        $resultPage->setActiveMenu('RequestDesk_Blog::popups_menu');
        $resultPage->getConfig()->getTitle()->prepend(
            $popupId ? __('Edit Popup') : __('New Popup')
        );

        return $resultPage;
    }
}
