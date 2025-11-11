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

namespace Magento\WebapiRestGws\Test\Unit\Plugin;

use Magento\Authorization\Model\UserContextInterface;
use Magento\User\Model\UserFactory;
use Magento\User\Model\User;
use Magento\WebapiRestGws\Plugin\ScopeAuthorization;
use Magento\AdminGws\Model\Role as RoleGws;
use Magento\AdminGws\Model\ConfigInterface;
use Magento\AdminGws\Model\CallbackInvoker;
use Magento\Webapi\Controller\Rest\Router;
use Magento\Webapi\Controller\Rest\Router\Route;
use PHPUnit\Framework\MockObject\MockObject;
use PHPUnit\Framework\TestCase;

class ScopeAuthorizationTest extends TestCase
{
    /**
     * @var RoleGws|MockObject
     */
    private $roleMock;

    /**
     * @var ConfigInterface|MockObject
     */
    private $configMock;

    /**
     * @var UserContextInterface|MockObject
     */
    private $userContextMock;

    /**
     * @var UserFactory|MockObject
     */
    private $userFactoryMock;

    /**
     * @var CallbackInvoker|MockObject
     */
    private $callbackInvokerMock;

    /**
     * @var User|MockObject
     */
    private $userMock;

    /**
     * @var ScopeAuthorization
     */
    private $scopeAuthorization;

    protected function setUp(): void
    {
        $this->roleMock = $this->createMock(RoleGws::class);
        $this->configMock = $this->createMock(ConfigInterface::class);
        $this->userContextMock = $this->createMock(UserContextInterface::class);
        $this->userFactoryMock = $this->createMock(UserFactory::class);
        $this->userMock = $this->createMock(User::class);
        $this->userFactoryMock->method('create')->willReturn($this->userMock);
        $this->callbackInvokerMock = $this->createMock(CallbackInvoker::class);
        $this->scopeAuthorization = new ScopeAuthorization(
            $this->userContextMock,
            $this->roleMock,
            $this->userFactoryMock,
            $this->configMock,
            $this->callbackInvokerMock
        );
    }

    public function testAfterMatchInsufficientPermissions()
    {
        $this->userContextMock->method('getUserId')->willReturn(1);
        $this->userContextMock->method('getUserType')->willReturn(UserContextInterface::USER_TYPE_ADMIN);

        $this->userMock->method('getRole')->willReturn($this->roleMock);

        $this->roleMock->method('getIsAll')->willReturn(false);
        $this->configMock->method('getCallbacks')->willReturn(['\\' => 1]);
        $this->callbackInvokerMock->method('invoke')->willReturn(false);

        $route = $this->createMock(Route::class);
        $route->method('getAclResources')->willReturn(['resource']);

        $this->expectExceptionMessage('More permissions are needed to access this item');
        $this->scopeAuthorization->afterMatch($this->createMock(Router::class), $route);
    }

    public function testIsAnonymous()
    {
        $route = $this->createMock(Route::class);
        $route->method('getAclResources')->willReturn(['anonymous']);
        $result = $this->scopeAuthorization->afterMatch($this->createMock(Router::class), $route);
        $this->assertSame($route, $result);
    }
}
