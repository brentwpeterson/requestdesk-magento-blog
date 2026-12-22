<?php
/**
 * RequestDesk Blog - Call to Action Edit/New Controller
 *
 * @category  RequestDesk
 * @package   RequestDesk_Blog
 */

declare(strict_types=1);

namespace RequestDesk\Blog\Controller\Adminhtml\Cta;

use Magento\Backend\App\Action;
use Magento\Backend\App\Action\Context;
use Magento\Framework\View\Result\PageFactory;
use RequestDesk\Blog\Model\ResourceModel\Cta as CtaResource;
use RequestDesk\Blog\Model\CtaFactory;

class Edit extends Action
{
    /**
     * Authorization level
     */
    public const ADMIN_RESOURCE = 'RequestDesk_Blog::ctas';

    /**
     * @var PageFactory
     */
    protected PageFactory $resultPageFactory;

    /**
     * @param Context $context
     * @param PageFactory $resultPageFactory
     * @param CtaFactory $ctaFactory
     * @param CtaResource $ctaResource
     */
    public function __construct(
        Context $context,
        PageFactory $resultPageFactory,
        private readonly CtaFactory $ctaFactory,
        private readonly CtaResource $ctaResource
    ) {
        parent::__construct($context);
        $this->resultPageFactory = $resultPageFactory;
    }

    /**
     * Edit or create a call to action
     *
     * @return \Magento\Framework\View\Result\Page|\Magento\Framework\Controller\Result\Redirect
     */
    public function execute()
    {
        $ctaId = (int)$this->getRequest()->getParam('cta_id');

        if ($ctaId) {
            $cta = $this->ctaFactory->create();
            $this->ctaResource->load($cta, $ctaId);
            if (!$cta->getId()) {
                $this->messageManager->addErrorMessage(__('This call to action no longer exists.'));
                $resultRedirect = $this->resultRedirectFactory->create();
                return $resultRedirect->setPath('*/*/');
            }
        }

        $resultPage = $this->resultPageFactory->create();
        $resultPage->setActiveMenu('RequestDesk_Blog::ctas_menu');
        $resultPage->getConfig()->getTitle()->prepend(
            $ctaId ? __('Edit Call to Action') : __('New Call to Action')
        );

        return $resultPage;
    }
}
