<?php
/************************************************************************
 *
 * ADOBE CONFIDENTIAL
 * ___________________
 *
 * Copyright 2021 Adobe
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

namespace Magento\CheckoutAddressSearch\Block\Checkout;

use Magento\Catalog\Test\Fixture\Product as ProductFixture;
use Magento\Customer\Api\CustomerRepositoryInterface;
use Magento\Customer\Model\Address\CustomerAddressDataProvider;
use Magento\Customer\Test\Fixture\Customer;
use Magento\Quote\Api\CartRepositoryInterface;
use Magento\Quote\Test\Fixture\AddProductToCart as AddProductToCartFixture;
use Magento\Quote\Test\Fixture\CustomerCart;
use Magento\TestFramework\Fixture\Config;
use Magento\TestFramework\Fixture\DataFixture;
use Magento\TestFramework\Fixture\DataFixtureStorage;
use Magento\TestFramework\Fixture\DataFixtureStorageManager;
use Magento\TestFramework\Helper\Bootstrap;
use PHPUnit\Framework\TestCase;

/**
 * @magentoAppArea frontend
 */
class CustomerAddressProcessorTest extends TestCase
{
    /** @var CustomerAddressProcessor */
    private $customerAddressProcessor;

    /**
     * @var CustomerRepositoryInterface
     */
    private $customerRepository;

    /**
     * @var CartRepositoryInterface
     */
    private $cartRepository;

    /**
     * @var CustomerAddressDataProvider
     */
    private $customerAddressDataProvider;

    /**
     * @var DataFixtureStorage
     */
    private $fixtures;

    protected function setUp(): void
    {
        // create new instance for each test to avoid side effects
        $this->customerAddressProcessor = Bootstrap::getObjectManager()->create(CustomerAddressProcessor::class);
        $this->customerRepository = Bootstrap::getObjectManager()->get(CustomerRepositoryInterface::class);
        $this->cartRepository = Bootstrap::getObjectManager()->get(CartRepositoryInterface::class);
        $this->customerAddressDataProvider = Bootstrap::getObjectManager()->get(CustomerAddressDataProvider::class);
        $this->fixtures = DataFixtureStorageManager::getStorage();
    }

    /**
     * Tests that initial number of address is rendered according to config setting.
     *
     * @return void
     */
    #[
        Config('checkout/options/address_search_page_size', 1),
        DataFixture(
            Customer::class,
            ['addresses' => [[/*address 1*/ 'default_billing' => true, 'default_shipping' => true], [/*address 2*/]]],
            as: 'customer'
        ),
        DataFixture(CustomerCart::class, ['customer_id' => '$customer.id$'], as: 'cart'),
        DataFixture(ProductFixture::class, ['price' => 100.00], as: 'product'),
        DataFixture(AddProductToCartFixture::class, ['cart_id' => '$cart.id$', 'product_id' => '$product.id$']),
    ]
    public function testNumberOfAddresses(): void
    {
        $quote = $this->cartRepository->get($this->fixtures->get('cart')->getId());
        $addresses = $this->customerAddressProcessor->getFormattedOptions($quote);

        $this->assertCount(
            1,
            $addresses,
            'Only 1 element expected to be on the page'
        );

        $address = reset($addresses);
        // technically address 2 would be returned because addresses are sorted in descending order
        // but default shipping address is always returned if exists
        $this->assertTrue($address['default_shipping']);
    }

    #[
        DataFixture(Customer::class, ['addresses' => [[/*address 1*/], [/*address 2*/]]], as: 'customer'),
        DataFixture(CustomerCart::class, ['customer_id' => '$customer.id$'], as: 'cart'),
        DataFixture(ProductFixture::class, ['price' => 100.00], as: 'product'),
        DataFixture(AddProductToCartFixture::class, ['cart_id' => '$cart.id$', 'product_id' => '$product.id$']),
    ]
    public function testGetCustomerAddressesDataFormatting(): void
    {
        $customer = $this->customerRepository->getById($this->fixtures->get('customer')->getId());
        $cart = $this->cartRepository->get($this->fixtures->get('cart')->getId());

        // Check that address formatting is according to the customer address data provider
        $this->assertEquals(
            $this->customerAddressDataProvider->getAddressDataByCustomer($customer),
            $this->customerAddressProcessor->getCustomerAddressesData($customer, $cart)
        );
    }
}
