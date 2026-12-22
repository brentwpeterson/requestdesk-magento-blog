<?php
/**
 * RequestDesk Blog - Call to Action Delete Controller
 *
 * @category  RequestDesk
 * @package   RequestDesk_Blog
 */

declare(strict_types=1);

namespace RequestDesk\Blog\Controller\Adminhtml\Cta;

use Magento\Backend\App\Action;
use Magento\Backend\App\Action\Context;
use Magento\Framework\Exception\LocalizedException;
use RequestDesk\Blog\Model\ResourceModel\Cta as CtaResource;
use RequestDesk\Blog\Model\CtaFactory;

class Delete extends Action
{
    /**
     * Authorization level
     */
    public const ADMIN_RESOURCE = 'RequestDesk_Blog::ctas';

    /**
     * @param Context $context
     * @param CtaFactory $ctaFactory
     * @param CtaResource $ctaResource
     */
    public function __construct(
        Context $context,
        private readonly CtaFactory $ctaFactory,
        private readonly CtaResource $ctaResource
    ) {
        parent::__construct($context);
    }

    /**
     * Delete a call to action. Posts that named it go back to the rules, see CtaResolver.
     *
     * @return \Magento\Framework\Controller\Result\Redirect
     */
    public function execute()
    {
        $resultRedirect = $this->resultRedirectFactory->create();
        $ctaId = (int)$this->getRequest()->getParam('cta_id');

        if (!$ctaId) {
            $this->messageManager->addErrorMessage(__('Call to action ID is required.'));
            return $resultRedirect->setPath('*/*/');
        }

        try {
            $cta = $this->ctaFactory->create();
            $this->ctaResource->load($cta, $ctaId);
            if (!$cta->getId()) {
                $this->messageManager->addErrorMessage(__('This call to action no longer exists.'));
                return $resultRedirect->setPath('*/*/');
            }

            $this->ctaResource->delete($cta);
            $this->messageManager->addSuccessMessage(__('The call to action has been deleted.'));
        } catch (LocalizedException $e) {
            $this->messageManager->addErrorMessage($e->getMessage());
        } catch (\Exception $e) {
            $this->messageManager->addErrorMessage(__('An error occurred while deleting the call to action.'));
        }

        return $resultRedirect->setPath('*/*/');
    }
}
