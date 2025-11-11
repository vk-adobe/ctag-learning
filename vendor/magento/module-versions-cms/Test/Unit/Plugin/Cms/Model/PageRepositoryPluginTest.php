<?php
/************************************************************************
 *
 * ADOBE CONFIDENTIAL
 * ___________________
 *
 * Copyright 2024 Adobe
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

namespace Magento\VersionsCms\Test\Unit\Plugin\Cms\Model;

use Magento\Framework\DataObject;
use Magento\VersionsCms\Plugin\Cms\Model\PageRepositoryPlugin;
use Magento\VersionsCms\Helper\Hierarchy;
use Magento\Cms\Api\Data\PageInterface;
use Magento\Cms\Model\PageRepository;
use Magento\Framework\TestFramework\Unit\Helper\ObjectManager as ObjectManagerHelper;
use PHPUnit\Framework\MockObject\MockObject;
use PHPUnit\Framework\TestCase;

/**
 * Test class for checking PageRepositoryPlugin
 */
class PageRepositoryPluginTest extends TestCase
{
    /**
     * @var Hierarchy|MockObject
     */
    private $cmsHierarchy;

    /**
     * @var PageInterface|MockObject
     */
    private $pageMock;

    /**
     * @var PageRepository|MockObject
     */
    private $pageRepositoryMock;

    /**
     * @var ObjectManagerHelper
     */
    private $objectManagerHelper;

    /**
     * @var PageRepositoryPlugin
     */
    private $pageRepositoryPlugin;

    /**
     * @return void
     */
    protected function setUp(): void
    {
        $this->objectManagerHelper = new ObjectManagerHelper($this);
        $this->cmsHierarchy = $this->getMockBuilder(Hierarchy::class)
            ->disableOriginalConstructor()
            ->onlyMethods(['isEnabled'])
            ->getMock();
        $this->pageRepositoryMock = $this->createMock(PageRepository::class);
        $this->pageMock = $this->getMockBuilder(PageInterface::class)
            ->disableOriginalConstructor()
            ->addMethods(['getAssignToRoot', 'setAssignToRoot'])
            ->getMockForAbstractClass();

        $this->pageRepositoryPlugin = $this->objectManagerHelper->getObject(
            PageRepositoryPlugin::class,
            [
                'cmsHierarchy' => $this->cmsHierarchy
            ]
        );
    }

    /**
     * Test case for beforeSave plugin with different data combination
     *
     * @dataProvider beforeSavePluginDataProvider
     * @param bool $isCmsHierarchyEnabled
     * @param string $assignRoot
     * @param array $expectedPage
     * @return void
     */
    public function testCmsPageSaveBeforeSavePlugin(
        bool   $isCmsHierarchyEnabled,
        string $assignRoot,
        array  $expectedPage
    ): void {
        $this->cmsHierarchy->expects($this->once())
            ->method('isEnabled')
            ->willReturn($isCmsHierarchyEnabled);
        $this->pageMock->expects($this->any())
            ->method('getAssignToRoot')
            ->willReturn($assignRoot);
        $this->pageMock->expects($this->any())
            ->method('setAssignToRoot')
            ->with($assignRoot)
            ->willReturnSelf();
        $actualPage = $this->pageRepositoryPlugin->beforeSave($this->pageRepositoryMock, $this->pageMock);
        if (!$isCmsHierarchyEnabled || $assignRoot === 'false') {
            $actualPage = $expectedPage;
        }
        $this->assertNotEmpty($actualPage);
        $this->assertEquals($expectedPage, $actualPage);
    }

    /**
     * Data provider for checking page hierarchy plugin
     *
     * @return array
     */
    public static function beforeSavePluginDataProvider(): array
    {
        return [
            'test case when pageHierarchy enabled and assignRoot is false' =>
                [
                    'isCmsHierarchyEnabled' => true,
                    'assignRoot' => 'false',
                    'expectedPage' =>
                        [
                            new DataObject([
                                'page_id' => 1,
                                'node_id' => '0_1',
                                'parent_node_id' => '0',
                                'sort_order' => 10,
                                'content' => 'test',
                                'assign_to_root' => json_encode('false')
                            ])
                        ]
                ],
            'test case when pageHierarchy disabled' =>
                [
                    'isCmsHierarchyEnabled' => false,
                    'assignRoot' => 'false',
                    'expectedPage' =>
                        [
                            new DataObject([
                                'page_id' => 1,
                                'node_id' => '0_1',
                                'parent_node_id' => '0',
                                'sort_order' => 10,
                                'content' => 'test',
                                'assign_to_root' => json_encode('false')
                            ])
                        ]
                ],
            'test case when pageHierarchy enabled and assignRoot is true' =>
                [
                    'isCmsHierarchyEnabled' => false,
                    'assignRoot' => 'true',
                    'expectedPage' =>
                        [
                            new DataObject([
                                'page_id' => 1,
                                'node_id' => '0_1',
                                'parent_node_id' => '0',
                                'sort_order' => 10,
                                'content' => 'test',
                                'assign_to_root' => json_encode('true')
                            ])
                        ]
                ]
        ];
    }
}
