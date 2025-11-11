<?php
/**
 * Copyright 2024 Adobe
 * All rights reserved.
 * See COPYING.txt for license details.
 */
declare(strict_types=1);

namespace Magento\AdminGws\Test\Unit\Model;

use Magento\AdminGws\Model\Role;
use Magento\Framework\TestFramework\Unit\Helper\ObjectManager;
use Magento\Store\Model\ResourceModel\Website\Collection as WebsiteCollection;
use Magento\Store\Model\ResourceModel\Group\Collection as GroupCollection;
use Magento\Store\Model\ResourceModel\Store\Collection as StoreCollection;
use Magento\Store\Model\ResourceModel\Website\CollectionFactory as WebsiteCollectionFactory;
use Magento\Store\Model\ResourceModel\Group\CollectionFactory as GroupCollectionFactory;
use Magento\Store\Model\ResourceModel\Store\CollectionFactory as StoreCollectionFactory;
use Magento\Store\Model\StoreManagerInterface;
use PHPUnit\Framework\TestCase;

/**
 * Test for AdminGws Role model
 */
class RoleTest extends TestCase
{
    /**
     * @var Role
     */
    private $role;

    /**
     * @var ObjectManager
     */
    private $objectManagerHelper;

    /**
     * @inheritDoc
     */
    protected function setUp(): void
    {
        $this->objectManagerHelper = new ObjectManager($this);
        $storeManagerMock = $this->getMockBuilder(StoreManagerInterface::class)
            ->disableOriginalConstructor()
            ->getMockForAbstractClass();
        $websiteCollectionFactory = $this->createMock(WebsiteCollectionFactory::class);
        $groupCollectionFactory = $this->createMock(GroupCollectionFactory::class);
        $storeCollectionFactory = $this->createMock(StoreCollectionFactory::class);
        $websiteCollection = $this->createMock(WebsiteCollection::class);
        $groupCollection = $this->createMock(GroupCollection::class);
        $storeCollection = $this->createMock(StoreCollection::class);

        $websiteCollection->expects($this->once())
            ->method('getAllIds')
            ->willReturn([1]);
        $groupCollection->expects($this->once())
            ->method('getAllIds')
            ->willReturn([1]);
        $storeCollection->expects($this->once())
            ->method('getAllIds')
            ->willReturn([1]);

        $websiteCollectionFactory->expects($this->once())
            ->method('create')
            ->willReturn($websiteCollection);
        $groupCollectionFactory->expects($this->once())
            ->method('create')
            ->willReturn($groupCollection);
        $storeCollectionFactory->expects($this->once())
            ->method('create')
            ->willReturn($storeCollection);

        $this->role = $this->objectManagerHelper->getObject(
            Role::class,
            [
                'storeManager' => $storeManagerMock,
                'websiteCollectionFactory' => $websiteCollectionFactory,
                'groupCollectionFactory' => $groupCollectionFactory,
                'storeCollectionFactory' => $storeCollectionFactory
            ]
        );
    }

    /**
     * Tests setAdminRole method
     *
     * @param $gwsRelevantWebsites
     * @param $gwsStores
     * @param $gwsStoreGroups
     * @param $gwsWebsites
     * @return void
     * @dataProvider adminRoleDataProvider
     */
    public function testSetAdminRole(
        $gwsRelevantWebsites,
        $gwsStores,
        $gwsStoreGroups,
        $gwsWebsites
    ): void {
        $adminRole = $this->objectManagerHelper->getObject(
            \Magento\Authorization\Model\Role::class,
            [
                'data' => [
                    'gws_relevant_websites' => $gwsRelevantWebsites,
                    'gws_stores' => $gwsStores,
                    'gws_store_groups' => $gwsStoreGroups,
                    'gws_websites' => $gwsWebsites,
                ]
            ]
        );
        $this->role->setAdminRole($adminRole);
        $this->assertIsArray($this->role->getStoreGroupIds());
        $this->assertIsArray($this->role->getWebsiteIds());
        $this->assertIsArray($this->role->getStoreIds());
        $this->assertIsArray($this->role->getRelevantWebsiteIds());
    }

    /**
     * Admin role data provider
     *
     * @return array
     */
    public static function adminRoleDataProvider(): array
    {
        return [
            [null, null, null, null],
            [
                [1, 2, 3],
                [1, 2, 3],
                [1, 2, 3],
                [1, 2, 3],
            ],
        ];
    }

    /**
     * Tests hasExclusiveCategoryAccess method with null in category path
     *
     * @return void
     */
    public function testHasExclusiveCategoryAccessWithNullInCategoryPath(): void
    {
        $adminRole = $this->objectManagerHelper->getObject(
            \Magento\Authorization\Model\Role::class,
            [
                'data' => [
                    'gws_relevant_websites' => 1,
                    'gws_stores' => 2,
                    'gws_store_groups' => 3,
                ]
            ]
        );
        $this->role->setAdminRole($adminRole);
        $actual = $this->role->hasExclusiveCategoryAccess(null);
        $this->assertEquals(false, $actual);
    }
}
