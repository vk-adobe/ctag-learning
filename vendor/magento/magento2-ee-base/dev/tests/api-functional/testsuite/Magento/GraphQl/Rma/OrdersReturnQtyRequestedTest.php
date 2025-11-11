<?php
/**
 * Copyright 2025 Adobe
 * All Rights Reserved.
 *
 * NOTICE: All information contained herein is, and remains
 * the property of Adobe and its suppliers, if any. The intellectual
 * and technical concepts contained herein are proprietary to Adobe
 * and its suppliers and are protected by all applicable intellectual
 * property laws, including trade secret and copyright laws.
 * Dissemination of this information or reproduction of this material
 * is strictly forbidden unless prior written permission is obtained from
 * Adobe.
 */
declare(strict_types=1);

namespace Magento\GraphQl\Rma;

use Exception;
use Magento\Catalog\Test\Fixture\Product as ProductFixture;
use Magento\Checkout\Test\Fixture\PlaceOrder as PlaceOrderFixture;
use Magento\Checkout\Test\Fixture\SetBillingAddress as SetBillingAddressFixture;
use Magento\Checkout\Test\Fixture\SetDeliveryMethod as SetDeliveryMethodFixture;
use Magento\Checkout\Test\Fixture\SetPaymentMethod as SetPaymentMethodFixture;
use Magento\Checkout\Test\Fixture\SetShippingAddress as SetShippingAddressFixture;
use Magento\Customer\Test\Fixture\Customer as CustomerFixture;
use Magento\Framework\Exception\AuthenticationException;
use Magento\Integration\Api\CustomerTokenServiceInterface;
use Magento\Quote\Test\Fixture\AddProductToCart as AddProductToCartFixture;
use Magento\Quote\Test\Fixture\CustomerCart as CustomerCartFixture;
use Magento\Rma\Test\Fixture\Rma as RmaFixture;
use Magento\Rma\Test\Fixture\RmaItem as RmaItemFixture;
use Magento\Sales\Test\Fixture\Invoice as InvoiceFixture;
use Magento\Sales\Test\Fixture\Shipment as ShipmentFixture;
use Magento\TestFramework\Fixture\DataFixture;
use Magento\TestFramework\Fixture\DataFixtureStorage;
use Magento\TestFramework\Fixture\DataFixtureStorageManager;
use Magento\TestFramework\Helper\Bootstrap;
use Magento\TestFramework\TestCase\GraphQlAbstract;
use Magento\Rma\Model\Rma\Source\Status as RmaStatus;
use Magento\Rma\Model\Item\Attribute\Source\Status;

/**
 * Test for Orders.items.items.quantity_return_requested
 */
class OrdersReturnQtyRequestedTest extends GraphQlAbstract
{
    /**
     * @var CustomerTokenServiceInterface
     */
    private $customerTokenService;

    /**
     * @var DataFixtureStorage
     */
    private $fixtures;

    protected function setUp(): void
    {
        $this->customerTokenService = Bootstrap::getObjectManager()->get(CustomerTokenServiceInterface::class);
        $this->fixtures = Bootstrap::getObjectManager()->get(DataFixtureStorageManager::class)->getStorage();
    }

    /**
     * @throws Exception
     */
    #[
        DataFixture(ProductFixture::class, as: 'product'),
        DataFixture(CustomerFixture::class, as: 'customer'),
        DataFixture(
            CustomerCartFixture::class,
            ['customer_id' => '$customer.id$', 'reserved_order_id' => 'test_order_with_simple_product'],
            as: 'cart'
        ),
        DataFixture(AddProductToCartFixture::class, ['cart_id' => '$cart.id$', 'product_id' => '$product.id$']),
        DataFixture(SetBillingAddressFixture::class, ['cart_id' => '$cart.id$']),
        DataFixture(SetShippingAddressFixture::class, ['cart_id' => '$cart.id$']),
        DataFixture(SetDeliveryMethodFixture::class, ['cart_id' => '$cart.id$']),
        DataFixture(SetPaymentMethodFixture::class, ['cart_id' => '$cart.id$']),
        DataFixture(PlaceOrderFixture::class, ['cart_id' => '$cart.id$'], 'order'),
        DataFixture(InvoiceFixture::class, ['order_id' => '$order.id$'], 'invoice'),
        DataFixture(ShipmentFixture::class, ['order_id' => '$order.id$']),
        DataFixture(RmaFixture::class, ['order_id' => '$order.id$'], 'rma'),
        DataFixture(
            RmaItemFixture::class,
            [
                'sku' => '$product.sku$',
                'name' => '$product.name$',
                'rma_entity_id' => '$rma.id$',
                'id' => '$rma.id$'
            ],
            'rma_item'
        ),
    ]
    public function testOrderItemReturnRequestedQty(): void
    {
        $this->assertResponse(
            [
                'items' => [
                    0 => [
                        'quantity_returned' => 0,
                        'quantity_return_requested' => 1
                    ]
                ]
            ]
        );
    }

    /**
     * @throws Exception
     */
    #[
        DataFixture(ProductFixture::class, as: 'product'),
        DataFixture(CustomerFixture::class, as: 'customer'),
        DataFixture(
            CustomerCartFixture::class,
            ['customer_id' => '$customer.id$', 'reserved_order_id' => 'test_order_with_simple_product'],
            as: 'cart'
        ),
        DataFixture(AddProductToCartFixture::class, ['cart_id' => '$cart.id$', 'product_id' => '$product.id$']),
        DataFixture(SetBillingAddressFixture::class, ['cart_id' => '$cart.id$']),
        DataFixture(SetShippingAddressFixture::class, ['cart_id' => '$cart.id$']),
        DataFixture(SetDeliveryMethodFixture::class, ['cart_id' => '$cart.id$']),
        DataFixture(SetPaymentMethodFixture::class, ['cart_id' => '$cart.id$']),
        DataFixture(PlaceOrderFixture::class, ['cart_id' => '$cart.id$'], 'order'),
    ]
    public function testOrderItemReturnRequestedQtyWithoutReturning(): void
    {
        $this->assertResponse(
            [
                'items' => [
                    0 => [
                        'quantity_returned' => 0,
                        'quantity_return_requested' => 0
                    ]
                ]
            ]
        );
    }

    /**
     * @throws Exception
     */
    #[
        DataFixture(ProductFixture::class, as: 'product'),
        DataFixture(CustomerFixture::class, as: 'customer'),
        DataFixture(
            CustomerCartFixture::class,
            ['customer_id' => '$customer.id$', 'reserved_order_id' => 'test_order_with_simple_product'],
            as: 'cart'
        ),
        DataFixture(AddProductToCartFixture::class, ['cart_id' => '$cart.id$', 'product_id' => '$product.id$']),
        DataFixture(SetBillingAddressFixture::class, ['cart_id' => '$cart.id$']),
        DataFixture(SetShippingAddressFixture::class, ['cart_id' => '$cart.id$']),
        DataFixture(SetDeliveryMethodFixture::class, ['cart_id' => '$cart.id$']),
        DataFixture(SetPaymentMethodFixture::class, ['cart_id' => '$cart.id$']),
        DataFixture(PlaceOrderFixture::class, ['cart_id' => '$cart.id$'], 'order'),
        DataFixture(InvoiceFixture::class, ['order_id' => '$order.id$'], 'invoice'),
        DataFixture(ShipmentFixture::class, ['order_id' => '$order.id$']),
        DataFixture(RmaFixture::class, ['order_id' => '$order.id$', 'status' => RmaStatus::STATE_CLOSED], 'rma'),
        DataFixture(
            RmaItemFixture::class,
            [
                'sku' => '$product.sku$',
                'name' => '$product.name$',
                'rma_entity_id' => '$rma.id$',
                'id' => '$rma.id$',
                'status' => Status::STATE_DENIED,
                'qty_requested' => 1,
                'qty_returned' => 0,
                'qty_authorized' => 0,
                'qty_approved' => 0,
            ],
            'rma_item'
        ),
    ]
    public function testOrderItemReturnRequestedQtyItemStatusDenied(): void
    {
        $this->assertResponse(
            [
                'items' => [
                    0 => [
                        'quantity_returned' => 0,
                        'quantity_return_requested' => 0
                    ]
                ]
            ]
        );
    }

    /**
     * @throws Exception
     */
    #[
        DataFixture(ProductFixture::class, as: 'product'),
        DataFixture(CustomerFixture::class, as: 'customer'),
        DataFixture(
            CustomerCartFixture::class,
            ['customer_id' => '$customer.id$', 'reserved_order_id' => 'test_order_with_simple_product'],
            as: 'cart'
        ),
        DataFixture(AddProductToCartFixture::class, ['cart_id' => '$cart.id$', 'product_id' => '$product.id$']),
        DataFixture(SetBillingAddressFixture::class, ['cart_id' => '$cart.id$']),
        DataFixture(SetShippingAddressFixture::class, ['cart_id' => '$cart.id$']),
        DataFixture(SetDeliveryMethodFixture::class, ['cart_id' => '$cart.id$']),
        DataFixture(SetPaymentMethodFixture::class, ['cart_id' => '$cart.id$']),
        DataFixture(PlaceOrderFixture::class, ['cart_id' => '$cart.id$'], 'order'),
        DataFixture(InvoiceFixture::class, ['order_id' => '$order.id$'], 'invoice'),
        DataFixture(ShipmentFixture::class, ['order_id' => '$order.id$']),
        DataFixture(RmaFixture::class, ['order_id' => '$order.id$', 'status' => RmaStatus::STATE_CLOSED], 'rma'),
        DataFixture(
            RmaItemFixture::class,
            [
                'sku' => '$product.sku$',
                'name' => '$product.name$',
                'rma_entity_id' => '$rma.id$',
                'id' => '$rma.id$',
                'status' => Status::STATE_PENDING,
                'qty_requested' => 1,
                'qty_returned' => 0,
                'qty_authorized' => 0,
                'qty_approved' => 0,
            ],
            'rma_item'
        ),
    ]
    public function testOrderItemReturnRequestedQtyClosedRma(): void
    {
        $this->assertResponse(
            [
                'items' => [
                    0 => [
                        'quantity_returned' => 0,
                        'quantity_return_requested' => 0
                    ]
                ]
            ]
        );
    }

    /**
     * Assert Order Response
     *
     * @param array $expectedResponse
     * @return void
     * @throws Exception
     */
    private function assertResponse(array $expectedResponse): void
    {
        $response = $this->graphQlQuery(
            $this->getCustomerOrdersQuery(),
            [],
            '',
            $this->getCustomerAuthHeaders($this->fixtures->get('customer')->getEmail())
        );
        self::assertEquals(
            $expectedResponse,
            $response['customer']['orders']['items'][0]
        );
    }

    /**
     * Get Customer Orders query with quantity_return_requested field
     *
     * @return string
     */
    private function getCustomerOrdersQuery(): string
    {
        return <<<QUERY
            query {
              customer {
                orders {
                  items {
                    items {
                        quantity_returned
                        quantity_return_requested
                    }
                  }
                }
              }
            }
        QUERY;
    }

    /**
     * Returns the header with customer token for GQL Mutation
     *
     * @param string $email
     * @return array
     * @throws AuthenticationException
     */
    private function getCustomerAuthHeaders(string $email): array
    {
        return [
            'Authorization' => 'Bearer ' . $this->customerTokenService->createCustomerAccessToken($email, 'password')
        ];
    }
}
