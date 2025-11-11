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

namespace Magento\AdminGws\Plugin\Customer\Model\ResourceModel\Grid;

use Magento\Authorization\Test\Fixture\Role;
use Magento\Backend\Model\Auth\Session;
use Magento\Customer\Test\Fixture\Customer;
use Magento\Framework\App\Area;
use Magento\Framework\Exception\LocalizedException;
use Magento\Indexer\Test\Fixture\Indexer;
use Magento\Store\Test\Fixture\Group as GroupFixture;
use Magento\Store\Test\Fixture\Store as StoreFixture;
use Magento\Store\Test\Fixture\Website as WebsiteFixture;
use Magento\TestFramework\Bootstrap;
use Magento\TestFramework\Fixture\AppArea;
use Magento\TestFramework\Fixture\DataFixture;
use Magento\TestFramework\Fixture\DataFixtureStorage;
use Magento\TestFramework\Fixture\DataFixtureStorageManager;
use Magento\TestFramework\Fixture\DbIsolation;
use Magento\TestFramework\Helper\Bootstrap as BootstrapHelper;
use Magento\User\Model\User as AdminUser;
use Magento\User\Model\UserFactory;
use Magento\User\Test\Fixture\User;
use Magento\Customer\Model\ResourceModel\Grid\Collection as CustomerGridCollection;
use PHPUnit\Framework\TestCase;

#[
    AppArea(Area::AREA_ADMINHTML),
    DbIsolation(false)
]
class CollectionTest extends TestCase
{

    /**
     * @var DataFixtureStorage
     */
    private $fixtures;

    /**
     * @var UserFactory
     */
    private $userFactory;

    /**
     * @var Session
     */
    private $backendAuthSession;

    /**
     * @inheritdoc
     */
    protected function setUp(): void
    {
        $this->fixtures = BootstrapHelper::getObjectManager()->get(DataFixtureStorageManager::class)->getStorage();
        $this->userFactory = BootstrapHelper::getObjectManager()->create(UserFactory::class);
    }

    /**
     * @inheritdoc
     */
    protected function tearDown(): void
    {
        $this->backendAuthSession->clearStorage();
    }

    /**
     * @throws LocalizedException
     */
    #[
        DataFixture(WebsiteFixture::class, as: 'w2'),
        DataFixture(GroupFixture::class, ['website_id' => '$w2.id$'], 'g2'),
        DataFixture(StoreFixture::class, ['store_group_id' => '$g2.id$'], 's2'),
        DataFixture(Role::class, as: 'allRole'),
        DataFixture(User::class, ['role_id' => '$allRole.id$'], as: 'allUser'),
        DataFixture(Role::class, [
            'gws_is_all' => 0,
            'gws_websites' => ['$w2.id$'],
            'gws_store_groups' => ['$g2.id$']
        ], as: 'websiteRole'),
        DataFixture(User::class, ['role_id' => '$websiteRole.id$'], as: 'websiteUser'),
        DataFixture(Role::class, ['gws_is_all' => 0, 'gws_store_groups' => ['$g2.id$']], as: 'storeGroupRole'),
        DataFixture(User::class, ['role_id' => '$storeGroupRole.id$'], as: 'storeGroupUser'),
        DataFixture(Customer::class, ['website_id' => 1], as: 'customer1'),
        DataFixture(Customer::class, ['website_id' => '$w2.id$'], as: 'customer2'),
        DataFixture(Indexer::class, as: 'indexer')
    ]
    public function testUserWithRestrictedWebsiteAndStoreGroup(): void
    {
        $users = [
            'allUser' => $this->fixtures->get('allUser'),
            'websiteUser' => $this->fixtures->get('websiteUser'),
            'storeGroupUser' => $this->fixtures->get('storeGroupUser')
        ];

        $expectedResults = [
            'allUser' => [
                    $this->fixtures->get('customer1')->getId(),
                    $this->fixtures->get('customer2')->getId()
                ],
            'websiteUser' => [
                    $this->fixtures->get('customer2')->getId()
                ],
            'storeGroupUser' => []
        ];

        foreach ($users as $key => $user) {
            $this->loginAsAdminUser($user);
            $this->checkResult($expectedResults[$key], $key);
        }
    }

    /**
     * @param AdminUser $user
     * @return void
     * @throws LocalizedException
     */
    private function loginAsAdminUser(AdminUser $user): void
    {
        $this->backendAuthSession = BootstrapHelper::getObjectManager()->get(Session::class);
        $this->backendAuthSession->clearStorage();
        $username = $user->getDataByKey('username');
        $adminUser = $this->userFactory->create();
        $adminUser->login($username, Bootstrap::ADMIN_PASSWORD);
        $this->backendAuthSession->setUser($adminUser);
        $this->backendAuthSession->processLogin();
    }

    /**
     * Validate response
     *
     * @param array $customerIds
     * @param string $user
     * @return void
     */
    private function checkResult(array $customerIds, string $user): void
    {
        $gridCollection = BootstrapHelper::getObjectManager()->create(CustomerGridCollection::class);
        $items = $gridCollection->load();
        $ids = $items->getAllIds();

        if (empty($customerIds)) {
            $this->assertEmpty($ids, 'Empty test failed for user: ' . $user);
        }

        foreach ($customerIds as $customerId) {
            $this->assertContains($customerId, $ids, 'Customer test failed for user: ' . $user);
        }
    }
}
