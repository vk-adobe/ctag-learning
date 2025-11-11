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

namespace Magento\WebapiRestGws\Plugin;

use Magento\User\Model\UserFactory;
use Magento\Authorization\Model\UserContextInterface;
use Magento\AdminGws\Model\Role as RoleGws;
use Magento\Webapi\Controller\Rest\Router;
use Magento\AdminGws\Model\ConfigInterface;
use Magento\AdminGws\Model\CallbackInvoker;
use Magento\Framework\Exception\AuthorizationException;
use Magento\Webapi\Controller\Rest\Router\Route;

class ScopeAuthorization
{
    /**
     * @var RoleGws
     */
    private $role;

    /**
     * @var ConfigInterface
     */
    private $config;

    /**
     * @var UserContextInterface
     */
    private $userContext;

    /**
     * @var UserFactory
     */
    private $userFactory;

    /**
     * @var array|null
     */
    private $controllersMap = null;

    /**
     * @var CallbackInvoker
     */
    private $callbackInvoker;

    /**
     * @param UserContextInterface $userContext
     * @param RoleGws $role
     * @param UserFactory $userFactory
     * @param ConfigInterface $config
     * @param CallbackInvoker $callbackInvoker
     */
    public function __construct(
        UserContextInterface $userContext,
        RoleGws $role,
        UserFactory $userFactory,
        ConfigInterface $config,
        CallbackInvoker $callbackInvoker
    ) {
        $this->userContext = $userContext;
        $this->role = $role;
        $this->userFactory = $userFactory;
        $this->config = $config;
        $this->callbackInvoker = $callbackInvoker;
    }

    /**
     * Check scope permissions
     *
     * @param Router $subject
     * @param Route $result
     * @throws AuthorizationException
     * @SuppressWarnings(PHPMD.UnusedFormalParameter)
     */
    public function afterMatch(
        Router $subject,
        Route $result
    ) {
        $route = $result;
        if ($this->isAnonymous($route)) {
            return $result;
        }

        $userId = $this->userContext->getUserId();
        $userType = $this->userContext->getUserType();
        if ($userType !== UserContextInterface::USER_TYPE_ADMIN) {
            return $result;
        }

        $user = $this->userFactory->create();
        $user->setId($userId);
        $adminRole = $user->getRole();
        $this->role->setAdminRole($adminRole);

        if ($this->role->getIsAll()) {
            return $result;
        }

        if (null === $this->controllersMap) {
            $this->controllersMap = $this->config->getCallbacks('rest_api');
        }

        $serviceMethodName = $route->getServiceMethod();
        $serviceClassName = $route->getServiceClass();

        $callback = false;
        if (isset($this->controllersMap["$serviceClassName\\$serviceMethodName"])) {
            $callback = $this->controllersMap["$serviceClassName\\$serviceMethodName"];
        }

        $scopeCheck = null;
        if ($callback) {
            $scopeCheck = $this->callbackInvoker->invoke(
                $callback,
                $this->config->getGroupProcessor('rest_api'),
                null
            );
        }
        if ($scopeCheck === false) {
            throw new AuthorizationException(
                __("More permissions are needed to access this item.")
            );
        }
        return $result;
    }

    /**
     * Checks acl resources for the route
     *
     * @param Route $route
     * @return bool
     */
    private function isAnonymous(Route $route)
    {
        foreach ($route->getAclResources() as $aclResource) {
            if ($aclResource !== "anonymous") {
                return false;
            }
        }
        return true;
    }
}
