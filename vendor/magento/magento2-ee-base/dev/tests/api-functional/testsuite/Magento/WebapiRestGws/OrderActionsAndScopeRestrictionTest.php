<?php
/************************************************************************
 *
 * ADOBE CONFIDENTIAL
 * ___________________
 *
 * Copyright 2024 year Adobe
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

namespace Magento\WebapiRestGws;

use Magento\Framework\Module\Manager;
use Magento\Sales\Model\Order;
use Magento\TestFramework\Helper\Bootstrap;
use Magento\TestFramework\TestCase\WebapiAbstract;

class OrderActionsAndScopeRestrictionTest extends WebapiAbstract
{
    /**
     * @var Manager
     */
    private $moduleManager;

    /**
     * @var \Magento\Framework\ObjectManagerInterface
     */
    private $objectManager;

    protected function setUp(): void
    {
        $this->objectManager = Bootstrap::getObjectManager();
        $this->moduleManager = $this->objectManager->get(Manager::class);
        if ($this->moduleManager->isEnabled('Magento_TwoFactorAuth')) {
            $this->markTestSkipped('Skipped, because this token obtaining logic is rewritten in TwoFactorAuth.');
        }
    }
    /**
     * @magentoDataFixture Magento/AdminGws/_files/role_on_second_website_login.php
     * @magentoDataFixture Magento/Sales/_files/order.php
     * @return void
     */
    public function testGetOrderForRestrictedScope()
    {
        $this->_markTestAsRestOnly();
        $order = Bootstrap::getObjectManager()->get(Order::class);
        $order->loadByIncrementId('100000001');

        $accessToken = $this->getAccessTocken('admingws_user', 'admingws_password1');

        $serviceInfo = [
            'rest' => [
                'resourcePath' => '/V1/orders/' . $order->getId(),
                'httpMethod' => 'GET',
                'token' => $accessToken
            ],
        ];
        $this->expectExceptionMessage('More permissions are needed to access this item');
        $this->_webApiCall($serviceInfo);
    }

    /**
     * @param string $username
     * @param string $password
     * @return string
     */
    private function getAccessTocken($username, $password)
    {
        $serviceInfo = [
            'rest' => [
                'resourcePath' => '/V1/integration/admin/token',
                'httpMethod' => 'POST',
            ],
        ];
        return $this->_webApiCall($serviceInfo, ['username' => $username, 'password' => $password]);
    }
}
