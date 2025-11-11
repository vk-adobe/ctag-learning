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

namespace Magento\CheckoutAddressSearch\Plugin\Customer\Model\Address;

use Magento\Checkout\Model\Session as CheckoutSession;
use Magento\CheckoutAddressSearch\Block\Checkout\CustomerAddressProcessor;
use Magento\Customer\Model\Address\CustomerAddressDataProvider as AddressDataProvider;
use Magento\Customer\Api\Data\CustomerInterface;
use Magento\CheckoutAddressSearch\Model\Config as CustomerAddressSearchConfig;
use Magento\Framework\Exception\LocalizedException;
use Magento\Framework\Exception\NoSuchEntityException;

/**
 * @SuppressWarnings(PHPMD.CookieAndSessionMisuse)
 */
class CustomerAddressDataProvider
{
    /**
     * @param CustomerAddressSearchConfig $config
     * @param CustomerAddressProcessor $customerAddressProcessor
     * @param CheckoutSession $checkoutSession
     */
    public function __construct(
        private readonly CustomerAddressSearchConfig $config,
        private readonly CustomerAddressProcessor $customerAddressProcessor,
        private readonly CheckoutSession $checkoutSession
    ) {
    }

    /**
     * If address search is enabled we should limit the number of addresses required
     *
     * @param AddressDataProvider $subject
     * @param callable $proceed
     * @param CustomerInterface $customer
     * @param int|null $addressLimit
     * @return array
     * @throws LocalizedException
     * @throws NoSuchEntityException
     * @SuppressWarnings(PHPMD.UnusedFormalParameter)
     */
    public function aroundGetAddressDataByCustomer(
        AddressDataProvider $subject,
        callable            $proceed,
        CustomerInterface   $customer,
        ?int                $addressLimit = null
    ): array {
        if ($this->config->isEnabledAddressSearch()) {
            return $this->customerAddressProcessor->getCustomerAddressesData(
                $customer,
                $this->checkoutSession->getQuote()
            );
        }

        return $proceed($customer, $addressLimit);
    }
}
