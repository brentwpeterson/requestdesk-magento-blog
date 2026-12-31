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

namespace RequestDesk\Blog\Block;

use Magento\Catalog\Model\Product;
use Magento\Cms\Block\Block as CmsBlock;
use Magento\Framework\DataObject\IdentityInterface;
use Magento\Framework\Registry;
use Magento\Framework\View\Element\Template;
use Magento\Framework\View\Element\Template\Context;
use RequestDesk\Blog\Model\Popup as PopupModel;
use RequestDesk\Blog\Model\PopupResolver;

/**
 * Prints the popups that belong on the current page, closed.
 */
class Popup extends Template implements IdentityInterface
{
    /**
     * @param Context $context
     * @param PopupResolver $popupResolver
     * @param Registry $registry
     * @param array $data
     */
    public function __construct(
        Context $context,
        private readonly PopupResolver $popupResolver,
        private readonly Registry $registry,
        array $data = []
    ) {
        parent::__construct($context, $data);
    }

    /**
     * Popups with their rendered parts. One with nothing to show is left out.
     *
     * @return array<int, array{popup: PopupModel, image_url: string, cms_html: string}>
     */
    public function getPopups(): array
    {
        $request = $this->getRequest();
        $path = method_exists($request, 'getOriginalPathInfo') ? (string) $request->getOriginalPathInfo() : '';
        $popups = $this->popupResolver->resolve(
            (int) $this->_storeManager->getStore()->getId(),
            (string) $request->getFullActionName(),
            $path,
            $this->getPageCategoryIds((string) $request->getFullActionName())
        );

        $rendered = [];
        foreach ($popups as $popup) {
            $cmsHtml = $this->renderCmsBlock((int) $popup->getData('cms_block_id'));
            if ($cmsHtml === '' && (string) $popup->getData('heading') === '') {
                continue;
            }
            $rendered[] = [
                'popup' => $popup,
                'image_url' => ImageUrl::resolve((string) $popup->getData('image'), $this->_storeManager),
                'cms_html' => $cmsHtml,
            ];
        }

        return $rendered;
    }

    /**
     * On every page, with or without a popup, so that the first popup saved
     * reaches pages that are already cached.
     *
     * @return string[]
     */
    public function getIdentities(): array
    {
        return [PopupModel::CACHE_TAG];
    }

    /**
     * A popup that fails is logged and left out. It never takes the page down.
     *
     * @return string
     */
    protected function _toHtml(): string
    {
        try {
            return (string) parent::_toHtml();
        } catch (\Throwable $e) {
            $this->_logger->error('RequestDesk Blog: could not render popups', ['exception' => $e]);
            return '';
        }
    }

    /**
     * The category shown, or the categories of the product shown.
     *
     * @param string $action
     * @return int[]
     */
    private function getPageCategoryIds(string $action): array
    {
        if ($action === 'catalog_category_view') {
            return [(int) $this->getRequest()->getParam('id')];
        }
        $product = $action === 'catalog_product_view' ? $this->registry->registry('current_product') : null;

        return $product instanceof Product ? array_map('intval', $product->getCategoryIds()) : [];
    }

    /**
     * Content of a CMS block, empty when it is disabled or not in this store.
     *
     * @param int $blockId
     * @return string
     */
    private function renderCmsBlock(int $blockId): string
    {
        if ($blockId === 0) {
            return '';
        }

        return trim($this->getLayout()->createBlock(CmsBlock::class)->setBlockId($blockId)->toHtml());
    }
}
