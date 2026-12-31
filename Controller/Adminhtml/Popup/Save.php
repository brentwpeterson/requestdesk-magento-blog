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

namespace RequestDesk\Blog\Controller\Adminhtml\Popup;

use Magento\Backend\App\Action;
use Magento\Backend\App\Action\Context;
use Magento\Catalog\Model\ImageUploader;
use Magento\Framework\App\Request\DataPersistorInterface;
use Magento\Framework\Exception\LocalizedException;
use Psr\Log\LoggerInterface;
use RequestDesk\Blog\Model\Popup\FormReader;
use RequestDesk\Blog\Model\PopupFactory;
use RequestDesk\Blog\Model\ResourceModel\Popup as PopupResource;
use RequestDesk\Blog\Model\UploaderImagePath;

class Save extends Action
{
    /**
     * Authorization level
     */
    public const ADMIN_RESOURCE = 'RequestDesk_Blog::popups';

    /**
     * @param Context $context
     * @param PopupFactory $popupFactory
     * @param PopupResource $popupResource
     * @param FormReader $formReader
     * @param ImageUploader $imageUploader
     * @param UploaderImagePath $uploaderImagePath
     * @param DataPersistorInterface $dataPersistor
     * @param LoggerInterface $logger
     */
    public function __construct(
        Context $context,
        private readonly PopupFactory $popupFactory,
        private readonly PopupResource $popupResource,
        private readonly FormReader $formReader,
        private readonly ImageUploader $imageUploader,
        private readonly UploaderImagePath $uploaderImagePath,
        private readonly DataPersistorInterface $dataPersistor,
        private readonly LoggerInterface $logger
    ) {
        parent::__construct($context);
    }

    /**
     * Save a popup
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

        $popupId = (int) ($data['popup_id'] ?? 0);

        try {
            $popup = $this->popupFactory->create();
            if ($popupId) {
                $this->popupResource->load($popup, $popupId);
                if (!$popup->getId()) {
                    throw new LocalizedException(__('This popup no longer exists.'));
                }
            }

            $popup->addData($this->formReader->read($data));
            $popup->setData('image', $this->resolveImage($data, (string) $popup->getData('image')));
            $popup->setData('is_live', (int) $popup->isLive());
            $this->popupResource->save($popup);

            $this->messageManager->addSuccessMessage(__('The popup has been saved.'));
            if ($this->getRequest()->getParam('back')) {
                return $resultRedirect->setPath('*/*/edit', ['popup_id' => $popup->getId()]);
            }
            return $resultRedirect->setPath('*/*/');
        } catch (LocalizedException $e) {
            $this->messageManager->addErrorMessage($e->getMessage());
        } catch (\Exception $e) {
            $this->logger->error('RequestDesk Blog: failed to save popup', ['exception' => $e]);
            $this->messageManager->addErrorMessage(__('An error occurred while saving the popup.'));
        }

        $this->dataPersistor->set('requestdesk_blog_popup', $data);
        return $resultRedirect->setPath('*/*/edit', $popupId ? ['popup_id' => $popupId] : []);
    }

    /**
     * The image path to store, see UploaderImagePath for what the uploader posts.
     *
     * @param array $data
     * @param string $current
     * @return string|null
     * @throws LocalizedException
     */
    private function resolveImage(array $data, string $current): ?string
    {
        $image = $data['image'] ?? null;
        $file = is_array($image) ? reset($image) : null;
        if (!is_array($file) || empty($file['name'])) {
            return null;
        }
        if (empty($file['tmp_name'])) {
            return $this->uploaderImagePath->resolve($file, $current) ?: null;
        }

        return $this->imageUploader->moveFileFromTmp((string) $file['name'], true);
    }
}
