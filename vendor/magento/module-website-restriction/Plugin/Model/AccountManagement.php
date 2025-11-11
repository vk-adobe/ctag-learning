<?php
/**
 * Copyright © Magento, Inc. All rights reserved.
 * See COPYING.txt for license details.
 */

namespace Magento\WebsiteRestriction\Plugin\Model;

use Magento\Customer\Api\Data\CustomerInterface;
use Magento\Framework\Exception\LocalizedException;
use Magento\WebsiteRestriction\Model\ConfigInterface;
use Magento\WebsiteRestriction\Model\Mode;
use Magento\Framework\App\ObjectManager;
use Magento\Authorization\Model\UserContextInterface;

/**
 * Check access to registration new customer.
 */
class AccountManagement
{
    /**
     * @var UserContextInterface
     */
    private $userContext;

    /**
     * Website Restriction config.
     *
     * @var ConfigInterface
     */
    private $restrictionConfig;

    /**
     * @param ConfigInterface $restrictionConfig
     * @param UserContextInterface|null $userContext
     */
    public function __construct(ConfigInterface $restrictionConfig, ?UserContextInterface $userContext = null)
    {
        $this->restrictionConfig = $restrictionConfig;
        $this->userContext = $userContext ?? ObjectManager::getInstance()->get(UserContextInterface::class);
    }

    /**
     * Check there is access to registration.
     *
     * @param \Magento\Customer\Model\AccountManagement $subject
     * @param CustomerInterface $customer
     * @param string|null $password
     * @param string|null $redirectUrl
     * @return null
     * @throws LocalizedException in case there is no access to registration.
     *
     * @SuppressWarnings(PHPMD.UnusedFormalParameter)
     */
    public function beforeCreateAccount(
        \Magento\Customer\Model\AccountManagement $subject,
        CustomerInterface $customer,
        $password = null,
        $redirectUrl = ''
    ) {
        if ((!$customer->getId() && $this->restrictionConfig->isRestrictionEnabled()
                && Mode::ALLOW_REGISTER !== $this->restrictionConfig->getMode()
                && $this->userContext->getUserType() !== UserContextInterface::USER_TYPE_INTEGRATION
                && $this->userContext->getUserType() !== UserContextInterface::USER_TYPE_ADMIN)
            || (($this->userContext->getUserType() === UserContextInterface::USER_TYPE_ADMIN
                    || $this->userContext->getUserType() === UserContextInterface::USER_TYPE_INTEGRATION)
                && !$this->userContext->getUserId())
        ) {
            throw new LocalizedException(__('Can not register new customer due to restrictions are enabled.'));
        }

        return null;
    }
}
