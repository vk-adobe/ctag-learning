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

namespace Magento\CheckoutAddressSearch\Test\Unit\Plugin\Customer\Model\Address;

use Magento\Checkout\Model\Session;
use Magento\CheckoutAddressSearch\Block\Checkout\CustomerAddressProcessor;
use Magento\CheckoutAddressSearch\Model\Config as CustomerAddressSearchConfig;
use Magento\CheckoutAddressSearch\Plugin\Customer\Model\Address\CustomerAddressDataProvider;
use Magento\Customer\Api\Data\CustomerInterface;
use Magento\Customer\Model\Address\CustomerAddressDataProvider as AddressDataProvider;
use PHPUnit\Framework\MockObject\MockObject;
use PHPUnit\Framework\TestCase;

class CustomerAddressDataProviderTest extends TestCase
{
    /**
     * @var CustomerAddressSearchConfig|MockObject
     */
    private $config;

    /**
     * @var CustomerAddressDataProvider
     */
    private $provider;

    /**
     * @var CustomerAddressProcessor|MockObject
     */
    private $customerAddressProcessor;

    /**
     * @var Session|MockObject
     */
    private $checkoutSession;

    /**
     * @inheirtDoc
     */
    protected function setUp(): void
    {
        $this->config = $this->createMock(CustomerAddressSearchConfig::class);
        $this->customerAddressProcessor = $this->createMock(CustomerAddressProcessor::class);
        $this->checkoutSession = $this->createMock(Session::class);
        $this->provider = new CustomerAddressDataProvider(
            $this->config,
            $this->customerAddressProcessor,
            $this->checkoutSession
        );

        parent::setUp();
    }

    public function testAroundGetAddressDataByCustomerWhenAddressSearchIsEnabled(): void
    {
        $subject = $this->createMock(AddressDataProvider::class);
        $customer = $this->createMock(CustomerInterface::class);
        $quote = $this->createMock(\Magento\Quote\Model\Quote::class);
        $mockCallableAction = $this->createMock(\IteratorAggregate::class);
        $callable = function () use ($mockCallableAction) {
            $mockCallableAction->getIterator();
            return [];
        };
        $addressLimit = null;
        $expectedResult = [];
        $this->config->expects($this->once())
            ->method('isEnabledAddressSearch')
            ->willReturn(true);
        $this->checkoutSession->expects($this->once())
            ->method('getQuote')
            ->willReturn($quote);
        $this->customerAddressProcessor
            ->expects($this->once())
            ->method('getCustomerAddressesData')
            ->with($customer, $quote)
            ->willReturn($expectedResult);
        $mockCallableAction->expects($this->never())
            ->method('getIterator');

        $this->assertSame(
            $expectedResult,
            $this->provider->aroundGetAddressDataByCustomer($subject, $callable, $customer, $addressLimit)
        );
    }

    public function testAroundGetAddressDataByCustomerWhenAddressSearchIsDisabled(): void
    {
        $subject = $this->createMock(AddressDataProvider::class);
        $customer = $this->createMock(CustomerInterface::class);
        $mockCallableAction = $this->createMock(\IteratorAggregate::class);
        $callable = function () use ($mockCallableAction) {
            $mockCallableAction->getIterator();
            return [];
        };
        $addressLimit = null;
        $expectedResult = [];
        $this->config->expects($this->once())
            ->method('isEnabledAddressSearch')
            ->willReturn(false);
        $this->checkoutSession->expects($this->never())
            ->method('getQuote');
        $this->customerAddressProcessor
            ->expects($this->never())
            ->method('getCustomerAddressesData');
        $mockCallableAction->expects($this->once())
            ->method('getIterator');

        $this->assertSame(
            $expectedResult,
            $this->provider->aroundGetAddressDataByCustomer($subject, $callable, $customer, $addressLimit)
        );
    }
}
