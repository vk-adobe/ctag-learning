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

namespace Magento\AdminGws\Plugin\Customer\Model\ResourceModel\Customer;

use Magento\Authorization\Test\Fixture\Role;
use Magento\Customer\Test\Fixture\Customer;
use Magento\Framework\Exception\AuthenticationException;
use Magento\Framework\Exception\InputException;
use Magento\Framework\Exception\LocalizedException;
use Magento\Integration\Api\AdminTokenServiceInterface;
use Magento\Store\Test\Fixture\Group as GroupFixture;
use Magento\Store\Test\Fixture\Store as StoreFixture;
use Magento\Store\Test\Fixture\Website as WebsiteFixture;
use Magento\TestFramework\Fixture\DataFixture;
use Magento\TestFramework\Fixture\DataFixtureStorage;
use Magento\TestFramework\Fixture\DataFixtureStorageManager;
use Magento\TestFramework\Helper\Bootstrap as BootstrapHelper;
use Magento\TestFramework\TestCase\WebapiAbstract;
use Magento\User\Model\UserFactory;
use Magento\User\Test\Fixture\User;

class CollectionTest extends WebapiAbstract
{
    private const RESOURCE_PATH = '/V1/customers/search';

    /**
     * @var DataFixtureStorage
     */
    private $fixtures;

    /**
     * @var UserFactory
     */
    private $userFactory;

    /**
     * @var AdminTokenServiceInterface
     */
    private $adminToken;

    /**
     * @inheritdoc
     */
    protected function setUp(): void
    {
        $this->fixtures = BootstrapHelper::getObjectManager()->get(DataFixtureStorageManager::class)->getStorage();
        $this->userFactory = BootstrapHelper::getObjectManager()->create(UserFactory::class);
        $this->adminToken = BootstrapHelper::getObjectManager()->get(AdminTokenServiceInterface::class);
    }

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
        DataFixture(Customer::class, ['website_id' => 1, 'firstname' => 'Firstname']),
        DataFixture(Customer::class, ['website_id' => '$w2.id$', 'firstname' => 'Firstname'])
    ]
    public function testUserWithRestrictedWebsiteAndStoreGroup()
    {

        if (TESTS_WEB_API_ADAPTER == self::ADAPTER_SOAP) {
            $this->markTestSkipped('Customer search not available for SOAP API');
        }

        $requestData = [
            'searchCriteria' => [
                'filter_groups' => [
                    [
                        'filters' => [
                            [
                                'field' => 'firstname',
                                'value' => 'Firstname',
                                'condition_type' => 'eq'
                            ]
                        ]
                    ]
                ]
            ]
        ];

        $serviceInfo = [
            'rest' => [
                'resourcePath' => self::RESOURCE_PATH . '?' . http_build_query($requestData),
                'httpMethod' => 'GET',
            ]
        ];

        $user = $this->fixtures->get('allUser');
        $accessToken = $this->getAccessToken($user->getUsername());
        $serviceInfo['rest']['token'] = $accessToken;

        $result = $this->_webApiCall($serviceInfo);
        $this->assertEquals(2, $result['total_count']);

        $user = $this->fixtures->get('storeGroupUser');
        $accessToken = $this->getAccessToken($user->getUsername());
        $serviceInfo['rest']['token'] = $accessToken;

        $result = $this->_webApiCall($serviceInfo);
        $this->assertEquals(0, $result['total_count']);

        $user = $this->fixtures->get('websiteUser');
        $accessToken = $this->getAccessToken($user->getUsername());
        $serviceInfo['rest']['token'] = $accessToken;

        $result = $this->_webApiCall($serviceInfo);
        $this->assertEquals(1, $result['total_count']);
    }

    /**
     * @param string $username
     * @param string $password
     * @return string
     * @throws AuthenticationException
     * @throws InputException
     * @throws LocalizedException
     */
    private function getAccessToken(string $username, string $password = 'password1'): string
    {
        return $this->adminToken->createAdminAccessToken($username, $password);
    }
}
