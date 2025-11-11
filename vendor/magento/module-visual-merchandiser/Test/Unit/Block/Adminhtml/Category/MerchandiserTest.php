<?php
/************************************************************************
 *
 * ADOBE CONFIDENTIAL
 * ___________________
 *
 * Copyright 2023 Adobe
 * All Rights Reserved.
 *
 * NOTICE: All information contained herein is, and remains
 * the property of Adobe and its suppliers, if any. The intellectual
 * and technical concepts contained herein are proprietary to Adobe
 * and its suppliers and are protected by all applicable intellectual
 * property laws, including trade secret and copyright laws.
 * Dissemination of this information or reproduction of this material
 * is strictly forbidden unless prior written permission is obtained
 * from Adobe.
 * ************************************************************************
 */
declare(strict_types=1);

namespace Magento\VisualMerchandiser\Test\Unit\Block\Adminhtml\Category;

use Magento\Backend\Block\Widget\Context;
use Magento\Framework\App\RequestInterface;
use Magento\Framework\Exception\NoSuchEntityException;
use Magento\Framework\UrlInterface;
use Magento\Store\Api\Data\StoreInterface;
use Magento\Store\Model\StoreManagerInterface;
use Magento\VisualMerchandiser\Block\Adminhtml\Category\Merchandiser;
use Magento\VisualMerchandiser\Model\Position\Cache;
use Magento\Framework\Registry;
use PHPUnit\Framework\MockObject\MockObject;
use PHPUnit\Framework\TestCase;

class MerchandiserTest extends TestCase
{
    /**
     * @var Registry|MockObject
     */
    private Registry $_coreRegistry;

    /**
     * @var Cache|MockObject
     */
    private Cache $_positionCache;

    /**
     * @var Context|MockObject
     */
    private Context $context;

    /**
     * Set up instances and mock objects
     */
    protected function setUp(): void
    {
        $this->_coreRegistry = $this->createMock(Registry::class);
        $this->_positionCache = $this->createMock(Cache::class);
        $this->context = $this->createMock(Context::class);

        parent::setUp();
    }

    /**
     * @return void
     * @throws NoSuchEntityException
     */
    public function testGetDialogUrl(): void
    {
        $storeId = 1;
        $positionCacheKey = 'position';
        $categoryId = 1;
        $returnUrl = 'merchandiser/category/addproduct/cache_key/' . $positionCacheKey .
        '/componentJson/1/category_id/' . $categoryId . '/store_id/' . $storeId;

        $store = $this->createMock(StoreInterface::class);
        $store->expects($this->once())->method('getId')->willReturn($storeId);
        $storeManager = $this->createMock(StoreManagerInterface::class);
        $storeManager->expects($this->once())->method('getStore')->willReturn($store);
        $this->context->expects($this->any())->method('getStoreManager')->willReturn($storeManager);
        $request = $this->createMock(RequestInterface::class);
        $request->expects($this->once())->method('getParam')->with('id')->willReturn($categoryId);
        $this->context->expects($this->any())->method('getRequest')->willReturn($request);
        $urlBuilder = $this->createMock(UrlInterface::class);
        $urlBuilder->expects($this->once())
            ->method('getUrl')
            ->with(
                'merchandiser/*/addproduct',
                [
                    'cache_key' => $positionCacheKey,
                    'componentJson' => true,
                    'category_id' => $categoryId,
                    'store_id' => $storeId
                ]
            )
            ->willReturn($returnUrl);
        $this->context->expects($this->any())->method('getUrlBuilder')->willReturn($urlBuilder);
        $this->_coreRegistry->expects($this->once())->method('registry')->willReturn($positionCacheKey);

        $merchandiser = new Merchandiser(
            $this->context,
            $this->_coreRegistry,
            $this->_positionCache
        );

        $this->assertSame($returnUrl, $merchandiser->getDialogUrl());
    }
}
