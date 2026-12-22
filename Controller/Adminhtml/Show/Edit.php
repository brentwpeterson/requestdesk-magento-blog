<?php
/**
 * RequestDesk Blog - Podcast Show Edit/New Controller
 *
 * @category  RequestDesk
 * @package   RequestDesk_Blog
 */

declare(strict_types=1);

namespace RequestDesk\Blog\Controller\Adminhtml\Show;

use Magento\Backend\App\Action;
use Magento\Backend\App\Action\Context;
use Magento\Framework\View\Result\PageFactory;
use RequestDesk\Blog\Model\ResourceModel\Podcast\Show as ShowResource;
use RequestDesk\Blog\Model\Podcast\ShowFactory;

class Edit extends Action
{
    /**
     * Authorization level
     */
    public const ADMIN_RESOURCE = 'RequestDesk_Blog::podcasts';

    /**
     * @var PageFactory
     */
    protected PageFactory $resultPageFactory;

    /**
     * @param Context $context
     * @param PageFactory $resultPageFactory
     * @param ShowFactory $showFactory
     * @param ShowResource $showResource
     */
    public function __construct(
        Context $context,
        PageFactory $resultPageFactory,
        private readonly ShowFactory $showFactory,
        private readonly ShowResource $showResource
    ) {
        parent::__construct($context);
        $this->resultPageFactory = $resultPageFactory;
    }

    /**
     * Edit or create a podcast show
     *
     * @return \Magento\Framework\View\Result\Page|\Magento\Framework\Controller\Result\Redirect
     */
    public function execute()
    {
        $showId = (int)$this->getRequest()->getParam('show_id');

        if ($showId) {
            $show = $this->showFactory->create();
            $this->showResource->load($show, $showId);
            if (!$show->getId()) {
                $this->messageManager->addErrorMessage(__('This podcast show no longer exists.'));
                $resultRedirect = $this->resultRedirectFactory->create();
                return $resultRedirect->setPath('*/*/');
            }
        }

        $resultPage = $this->resultPageFactory->create();
        $resultPage->setActiveMenu('RequestDesk_Blog::podcast_shows_menu');
        $resultPage->getConfig()->getTitle()->prepend(
            $showId ? __('Edit Podcast Show') : __('New Podcast Show')
        );

        return $resultPage;
    }
}
