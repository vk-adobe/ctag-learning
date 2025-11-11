<?php
/**
 * Copyright 2024 Adobe
 * All rights reserved.
 * See COPYING.txt for license details.
 */
declare(strict_types=1);

namespace Magento\AdminGws\Test\Unit\Model\Plugin;

use Magento\AdminGws\Model\Role;
use Magento\AdminGws\Plugin\StoreFilter;
use Magento\Framework\Exception\NoSuchEntityException;
use Magento\Framework\TestFramework\Unit\Helper\ObjectManager;
use Magento\Store\Api\Data\GroupInterface;
use Magento\Store\Api\Data\StoreInterface;
use Magento\Store\Api\Data\WebsiteInterface;
use Magento\Store\Model\StoreManagerInterface;
use PHPUnit\Framework\MockObject\MockObject;
use PHPUnit\Framework\TestCase;

class StoreFilterTest extends TestCase
{
    /**
     * @var Role|MockObject
     */
    private $roleMock;

    /**
     * @var StoreFilter
     */
    private $roleStoreManager;

    /**
     * @var StoreManagerInterface|MockObject
     */
    private $storeManagerMock;

    /**
     * @var StoreInterface|MockObject
     */

    /**
     * Class dependencies initialization
     *
     * @return void
     */
    protected function setUp(): void
    {
        $objectManager = new ObjectManager($this);
        $this->storeManagerMock = $this->getMockBuilder(StoreManagerInterface::class)
            ->getMockForAbstractClass();
        $this->roleMock = $this->getMockBuilder(Role::class)
            ->disableOriginalConstructor()
            ->getMock();

        $this->roleStoreManager = $objectManager->getObject(
            StoreFilter::class,
            [
                'role' => $this->roleMock,
            ]
        );
    }

    /**
     * @param bool $isAll
     * @param int[] $roleStoreIds
     * @param array $stores
     * @dataProvider storesDataProvider
     */
    public function testGetStores($isAll, $roleStoreIds, $stores)
    {
        $storeFinal = [];
        foreach ($stores as $store) {
            $storeFinal[] = $store($this);
        }
        $this->roleMock->expects($this->once())
            ->method('getIsAll')
            ->willReturn($isAll);
        $this->roleMock->expects($this->exactly($isAll ? 0 : 1))
            ->method('getStoreIds')
            ->willReturn($roleStoreIds);
        $expected = $storeFinal;
        $this->assertEquals($expected, $this->roleStoreManager->afterGetStores($this->storeManagerMock, $storeFinal));
    }

    public static function storesDataProvider() : array
    {
        $storeMockA = static fn (self $testCase) => $testCase->getMockForStoreClass(1);
        $storeMockB = static fn (self $testCase) => $testCase->getMockForStoreClass(2);

        return [
            'isAll' => [true, [1, 2], [$storeMockA, $storeMockB]],
            'A & B' => [false, [1, 2], [$storeMockA, $storeMockB]],
            'A' => [false, [1], [$storeMockA]],
        ];
    }

    /**
     * @param bool $isAll
     * @param int[] $roleWebsiteIds
     * @param array $websites
     * @dataProvider websitesDataProvider
     */
    public function testGetWebsites($isAll, $roleWebsiteIds, $websites)
    {
        $websitesFinal = [];
        foreach ($websites as $website) {
            $websitesFinal[] = $website($this);
        }
        $this->roleMock->expects($this->once())
            ->method('getIsAll')
            ->willReturn($isAll);
        $this->roleMock->expects($this->exactly($isAll ? 0 : 1))
            ->method('getRelevantWebsiteIds')
            ->willReturn($roleWebsiteIds);
        $expected = $websitesFinal;
        $this->assertEquals(
            $expected,
            $this->roleStoreManager->afterGetWebsites($this->storeManagerMock, $websitesFinal)
        );
    }

    protected function getMockForWebsiteInterface($return)
    {
        $websiteMock = $this->getMockBuilder(WebsiteInterface::class)
            ->getMockForAbstractClass();
        $websiteMock->method('getId')->willReturn($return);

        return $websiteMock;
    }

    public static function websitesDataProvider() : array
    {
        $websiteMockA = static fn (self $testCase) => $testCase->getMockForWebsiteInterface(1);
        $websiteMockB = static fn (self $testCase) => $testCase->getMockForWebsiteInterface(2);

        return [
            'isAll' => [true, [1, 2], [$websiteMockA, $websiteMockB]],
            'A & B' => [false, [1, 2], [$websiteMockA, $websiteMockB]],
            'A' => [false, [1], [$websiteMockA]],
        ];
    }

    /**
     * @param bool $isAll
     * @param int[] $roleGroupIds
     * @param array $groups
     * @dataProvider groupsDataProvider
     */
    public function testGetGroups($isAll, $roleGroupIds, $groups)
    {
        $groupsFinal = [];
        foreach ($groups as $group) {
            $groupsFinal[] = $group($this);
        }
        $this->roleMock->expects($this->once())
            ->method('getIsAll')
            ->willReturn($isAll);
        $this->roleMock->expects($this->exactly($isAll ? 0 : 1))
            ->method('getStoreGroupIds')
            ->willReturn($roleGroupIds);
        $expected = $groupsFinal;
        $this->assertEquals($expected, $this->roleStoreManager->afterGetGroups($this->storeManagerMock, $groupsFinal));
    }

    protected function getMockForGroupInterface($return)
    {
        $groupMock = $this->getMockBuilder(GroupInterface::class)
            ->getMockForAbstractClass();
        $groupMock->method('getId')->willReturn($return);
        return $groupMock;
    }

    public static function groupsDataProvider() : array
    {
        $groupMockA = static fn (self $testCase) => $testCase->getMockForGroupInterface(1);
        $groupMockB = static fn (self $testCase) => $testCase->getMockForGroupInterface(2);

        return [
            'isAll' => [true, [1, 2], [$groupMockA, $groupMockB]],
            'A & B' => [false, [1, 2], [$groupMockA, $groupMockB]],
            'A' => [false, [1], [$groupMockA]],
        ];
    }

    /**
     * @param bool $isAll
     * @param \Closure|null $defaultStore
     * @param int[] $storeIds
     * @param \Closure|null $expected
     *
     * @dataProvider getDefaultStoreViewDataProvider
     * @throws NoSuchEntityException
     */
    public function testGetDefaultStoreView($isAll, $defaultStore, $storeIds, $expected)
    {
        if ($defaultStore!=null) {
            $defaultStore = $defaultStore($this);
        }
        if ($expected!=null) {
            $expected = $expected($this);
        }
        $this->roleMock->expects($this->once())
            ->method('getIsAll')
            ->willReturn($isAll);
        $this->roleMock->expects($this->any())
            ->method('getStoreIds')
            ->willReturn($storeIds);

        if (!$isAll) {
            $this->storeManagerMock->expects($this->any())
                ->method('getStore')
                ->with(current($storeIds))
                ->willReturn($expected);
        }

        $this->assertEquals(
            $expected,
            $this->roleStoreManager->afterGetDefaultStoreView($this->storeManagerMock, $defaultStore)
        );
    }

    public static function getDefaultStoreViewDataProvider() : array
    {
        $storeMockA = static fn (self $testCase) => $testCase->getMockForStoreClass(1);
        $storeMockB = static fn (self $testCase) => $testCase->getMockForStoreClass(3);
        $storeMockC = static fn (self $testCase) => $testCase->getMockForStoreClass(2);

        return [
            [true, $storeMockA, null, $storeMockA],
            [false, null, [1, 77, 777], $storeMockA],
            [false, $storeMockA, [1, 77, 777], $storeMockA],
            [false, $storeMockB, [2, 77, 777], $storeMockC]
        ];
    }

    protected function getMockForStoreClass($return)
    {
        $storeMock = $this->getMockBuilder(StoreInterface::class)
            ->getMockForAbstractClass();
        $storeMock->method('getId')->willReturn($return);

        return $storeMock;
    }
}
