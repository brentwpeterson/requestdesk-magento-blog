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

namespace RequestDesk\Blog\Controller\Adminhtml\Cta;

use Magento\Backend\App\Action;
use Magento\Backend\App\Action\Context;
use Magento\Catalog\Model\ImageUploader;
use Magento\Framework\App\Request\DataPersistorInterface;
use Magento\Framework\Exception\LocalizedException;
use Psr\Log\LoggerInterface;
use RequestDesk\Blog\Model\Cta;
use RequestDesk\Blog\Model\Cta\Source\AppliesTo;
use RequestDesk\Blog\Model\Cta\Source\Placement;
use RequestDesk\Blog\Model\CtaFactory;
use RequestDesk\Blog\Model\ResourceModel\Cta as CtaResource;
use RequestDesk\Blog\Model\UploaderImagePath;

class Save extends Action
{
    /**
     * Authorization level
     */
    public const ADMIN_RESOURCE = 'RequestDesk_Blog::ctas';

    /**
     * @param Context $context
     * @param CtaFactory $ctaFactory
     * @param CtaResource $ctaResource
     * @param ImageUploader $imageUploader
     * @param UploaderImagePath $uploaderImagePath
     * @param DataPersistorInterface $dataPersistor
     * @param LoggerInterface $logger
     */
    public function __construct(
        Context $context,
        private readonly CtaFactory $ctaFactory,
        private readonly CtaResource $ctaResource,
        private readonly ImageUploader $imageUploader,
        private readonly UploaderImagePath $uploaderImagePath,
        private readonly DataPersistorInterface $dataPersistor,
        private readonly LoggerInterface $logger
    ) {
        parent::__construct($context);
    }

    /**
     * Save a call to action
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

        $ctaId = (int) ($data['cta_id'] ?? 0);

        try {
            $cta = $this->ctaFactory->create();
            if ($ctaId) {
                $this->ctaResource->load($cta, $ctaId);
                if (!$cta->getId()) {
                    throw new LocalizedException(__('This call to action no longer exists.'));
                }
            }

            $cta->addData($this->readFields($data));
            $cta->setData('image', $this->resolveImage($data, (string) $cta->getData('image')));
            $cta->setData('is_live', (int) $cta->isLive());
            $this->ctaResource->save($cta);

            $this->messageManager->addSuccessMessage(__('The call to action has been saved.'));
            if ($this->getRequest()->getParam('back')) {
                return $resultRedirect->setPath('*/*/edit', ['cta_id' => $cta->getId()]);
            }
            return $resultRedirect->setPath('*/*/');
        } catch (LocalizedException $e) {
            $this->messageManager->addErrorMessage($e->getMessage());
        } catch (\Exception $e) {
            $this->logger->error('RequestDesk Blog: failed to save call to action', ['exception' => $e]);
            $this->messageManager->addErrorMessage(__('An error occurred while saving the call to action.'));
        }

        $this->dataPersistor->set('requestdesk_blog_cta', $data);
        return $resultRedirect->setPath('*/*/edit', $ctaId ? ['cta_id' => $ctaId] : []);
    }

    /**
     * The posted fields, checked, as column values.
     *
     * @param array $data
     * @return array
     * @throws LocalizedException
     */
    private function readFields(array $data): array
    {
        $required = [
            'name' => __('Name'),
            'heading' => __('Heading'),
            'button_label' => __('Button Text'),
            'button_url' => __('Button Link'),
        ];
        $fields = [];
        foreach ($required as $key => $label) {
            $fields[$key] = trim((string) ($data[$key] ?? ''));
            if ($fields[$key] === '') {
                throw new LocalizedException(__('%1 is required.', $label));
            }
        }
        if (mb_strlen($fields['button_url'], 'UTF-8') > 1024) {
            throw new LocalizedException(__('Button Link must be 1024 characters or fewer.'));
        }
        if (!preg_match('#^(https?://|/|\#|mailto:|tel:)#i', $fields['button_url'])) {
            throw new LocalizedException(__('Button Link must start with https://, http://, /, #, mailto: or tel:.'));
        }

        $fields['applies_to'] = $this->readOption($data, 'applies_to', array_column(
            (new AppliesTo())->toOptionArray(),
            'value'
        ));
        foreach (['category_ids', 'tag_ids', 'post_ids'] as $key) {
            $ids = array_filter(array_map('intval', (array) ($data[$key] ?? [])));
            $fields[$key] = $ids !== [] ? implode(',', array_unique($ids)) : null;
        }
        if ($fields['applies_to'] === Cta::APPLIES_TO_SELECTED
            && !$fields['category_ids'] && !$fields['tag_ids'] && !$fields['post_ids']
        ) {
            throw new LocalizedException(__('Choose at least one category, tag or post, or show it on all posts.'));
        }

        $fields['placement'] = $this->readOption($data, 'placement', array_column(
            (new Placement())->toOptionArray(),
            'value'
        ));
        $fields['paragraph_number'] = max(1, (int) ($data['paragraph_number'] ?? 1));

        $fields['start_at'] = $this->readDate((string) ($data['start_at'] ?? ''));
        $fields['end_at'] = $this->readDate((string) ($data['end_at'] ?? ''));
        if ($fields['start_at'] && $fields['end_at'] && $fields['end_at'] <= $fields['start_at']) {
            throw new LocalizedException(__('End Date must be after Start Date.'));
        }

        $fields['body'] = trim((string) ($data['body'] ?? '')) ?: null;
        $fields['image_alt'] = trim((string) ($data['image_alt'] ?? '')) ?: null;
        $fields['status'] = (int) (bool) ($data['status'] ?? 0);
        $fields['sort_order'] = max(0, (int) ($data['sort_order'] ?? 0));

        return $fields;
    }

    /**
     * A posted select value, refused when it is not one of the options.
     *
     * @param array $data
     * @param string $key
     * @param string[] $allowed
     * @return string
     * @throws LocalizedException
     */
    private function readOption(array $data, string $key, array $allowed): string
    {
        $value = (string) ($data[$key] ?? '');
        if (!in_array($value, $allowed, true)) {
            throw new LocalizedException(__('Please choose a valid option for %1.', $key));
        }
        return $value;
    }

    /**
     * A posted date as a UTC datetime, null when empty. The date field posts UTC,
     * having converted from the store time zone in the browser.
     *
     * @param string $value
     * @return string|null
     * @throws LocalizedException
     */
    private function readDate(string $value): ?string
    {
        if (trim($value) === '') {
            return null;
        }
        try {
            return (new \DateTimeImmutable($value, new \DateTimeZone('UTC')))
                ->setTimezone(new \DateTimeZone('UTC'))
                ->format('Y-m-d H:i:s');
        } catch (\Exception $e) {
            throw new LocalizedException(__('"%1" is not a valid date.', $value));
        }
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
