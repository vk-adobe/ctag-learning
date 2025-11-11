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

namespace Magento\Banner\Test\Unit\Block\Adminhtml\Banner\Edit;

use Magento\Backend\Block\Widget\Context;
use Magento\Backend\Helper\Data;
use Magento\Backend\Model\UrlInterface as BackendUrlInterface;
use Magento\Banner\Block\Adminhtml\Banner\Grid;
use Magento\Banner\Model\Config;
use Magento\Banner\Model\ResourceModel\Banner\CollectionFactory;
use Magento\Framework\DataObject;
use Magento\Framework\App\Filesystem\DirectoryList;
use Magento\Framework\Filesystem;
use Magento\Framework\Filesystem\Directory\WriteInterface;
use Magento\Framework\UrlInterface;
use PHPUnit\Framework\TestCase;

/**
 * Test case for Banner Grid row URL
 */
class GridTest extends TestCase
{
    /**
     * @var Grid
     */
    private $model;

    /**
     * @var Data
     */
    private $helper;

    /**
     * @var CollectionFactory
     */
    private $bannerColFactory;

    /**
     * @var Config
     */
    private $bannerConfig;

    /**
     * @var BackendUrlInterface
     */
    private $urlBuilder;

    /**
     * @var Context
     */
    private $context;

    /**
     * @var Filesystem
     */
    private $filesystem;

    protected function setUp(): void
    {
        $this->helper = $this->createMock(Data::class);
        $this->bannerColFactory = $this->createPartialMock(
            CollectionFactory::class,
            ['create']
        );
        $this->bannerConfig = $this->createMock(Config::class);
        $this->urlBuilder = $this->getMockForAbstractClass(UrlInterface::class, [], '', false);

        $this->context = $this->getMockBuilder(Context::class)
            ->disableOriginalConstructor()
            ->getMock();
        $writeInterface = $this->getMockForAbstractClass(WriteInterface::class);
        $this->filesystem = $this->createMock(Filesystem::class);
        $this->filesystem
            ->expects($this->once())
            ->method('getDirectoryWrite')
            ->with(DirectoryList::VAR_DIR)
            ->willReturn($writeInterface);
        $this->context
            ->expects($this->once())
            ->method('getUrlBuilder')
            ->willReturn($this->urlBuilder);
        $this->context
            ->expects($this->once())
            ->method('getFilesystem')
            ->willReturn($this->filesystem);

        $this->model = new Grid(
            $this->context,
            $this->helper,
            $this->bannerColFactory,
            $this->bannerConfig,
            []
        );
    }

    protected function tearDown(): void
    {
        unset(
            $this->model,
            $this->helper,
            $this->bannerColFactory,
            $this->bannerConfig,
            $this->context,
            $this->filesystem
        );
    }

    public function testGetRowUrl()
    {
        $this->model->setId(1);
        $this->model->setStore(0);
        $row = new DataObject(['banner_id' => 1, 'store' => 0]);

        $this->urlBuilder
            ->expects($this->any())
            ->method('getUrl')
            ->with('adminhtml/*/edit', ['id' => $this->model->getId(), 'store' => $this->model->getStore()])
            ->willReturn('http://some_url/adminhtml/'.$row->getBannerId().'/store/'.$row->getStore());

        $this->assertStringContainsString('http://some_url/adminhtml/', (string)$this->model->getRowUrl($row));
    }

    public function testGetRowUrlNull()
    {
        $this->model->setIsChooserMode(true);

        $row = new DataObject(['banner_id' => 1, 'store' => 0]);

        $this->assertNull($this->model->getRowUrl($row));
    }
}
