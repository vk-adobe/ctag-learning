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

namespace Magento\CustomerSegment\Observer;

use Magento\Catalog\Api\ProductRepositoryInterface;
use Magento\Catalog\Test\Fixture\Product;
use Magento\Customer\Api\AccountManagementInterface;
use Magento\Customer\Model\Session;
use Magento\Customer\Test\Fixture\Customer as CustomerFixture;
use Magento\CustomerSegment\Model\Segment;
use Magento\CustomerSegment\Test\Fixture\SegmentWithComplexConditions;
use Magento\Quote\Api\CartRepositoryInterface;
use Magento\Quote\Test\Fixture\CustomerCart as CustomerCartFixture;
use Magento\TestFramework\Fixture\AppArea;
use Magento\TestFramework\Fixture\DataFixture;
use Magento\TestFramework\Fixture\DataFixtureStorage;
use Magento\TestFramework\Fixture\DataFixtureStorageManager;
use Magento\TestFramework\Fixture\DbIsolation;
use Magento\TestFramework\Helper\Bootstrap;
use PHPUnit\Framework\TestCase;

class ClearCustomerSegmentSessionDataAfterLogoutTest extends TestCase
{
    private const CUSTOMER_PASSWORD = 'Qwerty@123!';

    /**
     * @var AccountManagementInterface|null
     */
    private ?AccountManagementInterface $accountManagement;

    /**
     * @var Session|null
     */
    private ?Session $customerSession;

    /**
     * @var CartRepositoryInterface|null
     */
    private ?CartRepositoryInterface $cartRepository;

    /**
     * @var ProductRepositoryInterface|null
     */
    private ?ProductRepositoryInterface $productRepository;

    /**
     * @var DataFixtureStorage|null
     */
    private ?DataFixtureStorage $fixtures;

    /**
     * @inheritdoc
     */
    protected function setUp(): void
    {
        parent::setUp();
        $this->customerSession = Bootstrap::getObjectManager()->get(Session::class);
        $this->accountManagement = Bootstrap::getObjectManager()->create(AccountManagementInterface::class);
        $this->cartRepository = Bootstrap::getObjectManager()->get(CartRepositoryInterface::class);
        $this->productRepository = Bootstrap::getObjectManager()->get(ProductRepositoryInterface::class);
        $this->fixtures = DataFixtureStorageManager::getStorage();
    }

    /**
     * @inheritdoc
     */
    protected function tearDown(): void
    {
        $this->customerSession->logout();
        parent::tearDown();
    }

    #[
        AppArea('frontend'),
        DbIsolation(false),
        DataFixture(Product::class, as: 'product'),
        DataFixture(CustomerFixture::class, ['password' => self::CUSTOMER_PASSWORD], 'customer'),
        DataFixture(CustomerCartFixture::class, ['customer_id' => '$customer.id$'], 'cart'),
        DataFixture(
            SegmentWithComplexConditions::class,
            [
                'apply_to' => Segment::APPLY_TO_REGISTERED,
                'conditions' => [
                    '1' => [
                        'type' => \Magento\CustomerSegment\Model\Segment\Condition\Combine\Root::class,
                        'aggregator' => 'any',
                        'value' => '1',
                        'new_child' => ''
                    ],
                    '1--1' => [
                        'type' => \Magento\CustomerSegment\Model\Segment\Condition\Shoppingcart\Itemsquantity::class,
                        'aggregator' => 'any',
                        'value' => '1',
                        'operator' => '>=',
                        'new_child' => ''
                    ],
                ]
            ],
            'segment'
        ),
    ]
    public function testClearCustomerSegmentSessionDataAfterLogout()
    {
        $customer = $this->fixtures->get('customer');
        $segment = $this->fixtures->get('segment');
        $cart = $this->cartRepository->get($this->fixtures->get('cart')->getId());
        $product = $this->productRepository->getById($this->fixtures->get('product')->getId());

        // Login as customer
        $this->customerSession->setCustomerDataAsLoggedIn(
            $this->accountManagement->authenticate($customer->getEmail(), self::CUSTOMER_PASSWORD)
        );
        // Check that customer is logged in
        $this->assertTrue($this->customerSession->isLoggedIn());

        // Add product to cart to trigger segment condition
        $cart->addProduct($product, 1);
        $this->cartRepository->save($cart);
        // Check that segment is applied
        $this->assertEquals([1 => [$segment->getId()]], $this->customerSession->getCustomerSegmentIds());

        // Logout
        $this->customerSession->logout();
        // Check that segment data is cleared after logout
        $this->assertNull($this->customerSession->getCustomerSegmentIds());
    }
}
