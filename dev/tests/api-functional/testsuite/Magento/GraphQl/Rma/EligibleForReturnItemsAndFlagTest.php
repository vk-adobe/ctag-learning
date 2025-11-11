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
 * is strictly forbidden unless prior written permission is obtained
 * from Adobe.
 */
declare(strict_types=1);

namespace Magento\GraphQl\Rma;

use Magento\Catalog\Test\Fixture\Product as ProductFixture;
use Magento\Checkout\Test\Fixture\PlaceOrder as PlaceOrderFixture;
use Magento\Checkout\Test\Fixture\SetBillingAddress as SetBillingAddressFixture;
use Magento\Checkout\Test\Fixture\SetDeliveryMethod as SetDeliveryMethodFixture;
use Magento\Checkout\Test\Fixture\SetPaymentMethod as SetPaymentMethodFixture;
use Magento\Checkout\Test\Fixture\SetShippingAddress as SetShippingAddressFixture;
use Magento\Customer\Test\Fixture\Customer as CustomerFixture;
use Magento\Framework\Exception\AuthenticationException;
use Magento\Framework\GraphQl\Query\Uid;
use Magento\GraphQl\GetCustomerAuthenticationHeader;
use Magento\Quote\Test\Fixture\AddProductToCart as AddProductToCartFixture;
use Magento\Quote\Test\Fixture\CustomerCart as CustomerCartFixture;
use Magento\Rma\Model\Item\Attribute\Source\Status;
use Magento\Rma\Model\Rma\Source\Status as RmaStatus;
use Magento\Rma\Test\Fixture\Rma as RmaFixture;
use Magento\Rma\Test\Fixture\RmaItem as RmaItemFixture;
use Magento\Sales\Api\OrderRepositoryInterface;
use Magento\Sales\Test\Fixture\Invoice as InvoiceFixture;
use Magento\Sales\Test\Fixture\Shipment as ShipmentFixture;
use Magento\TestFramework\Fixture\Config;
use Magento\TestFramework\Fixture\DataFixture;
use Magento\TestFramework\Fixture\DataFixtureStorageManager;
use Magento\TestFramework\Helper\Bootstrap;
use Magento\TestFramework\TestCase\GraphQlAbstract;

/**
 * Test for eligible for return items and flag
 */
#[
    Config('sales/magento_rma/enabled', 1),
    Config('sales/magento_rma/enabled_on_product', 1),
    Config('sales/magento_rma/use_store_address', 0),
    Config('sales/magento_rma/store_name', 'test'),
    Config('sales/magento_rma/address', 'street'),
    Config('sales/magento_rma/address1', '1'),
    Config('sales/magento_rma/region_id', 'wrong region'),
    Config('sales/magento_rma/city', 'Montgomery'),
    Config('sales/magento_rma/zip', '12345'),
    Config('sales/magento_rma/country_id', 'US'),
    Config('sales/magento_rma/enabled', 1),
    Config('sales/magento_rma/enabled_on_product', 1),
    DataFixture(ProductFixture::class, as: 'product'),
    DataFixture(CustomerFixture::class, ['email' => 'customer@example.com'], 'customer'),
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
    DataFixture(PlaceOrderFixture::class, ['cart_id' => '$cart.id$'], 'order')
]
class EligibleForReturnItemsAndFlagTest extends GraphQlAbstract
{
    /**
     * @var GetCustomerAuthenticationHeader
     */
    private $getCustomerAuthenticationHeader;

    /**
     * @var Uid
     */
    private $idEncoder;

    /**
     * @var DataFixtureStorageManager
     */
    private $fixtures;

    /**
     * @var OrderRepositoryInterface
     */
    private $orderRepository;

    public function setUp(): void
    {
        $this->fixtures = Bootstrap::getObjectManager()
            ->get(DataFixtureStorageManager::class)->getStorage();
        $this->getCustomerAuthenticationHeader = Bootstrap::getObjectManager()
            ->get(GetCustomerAuthenticationHeader::class);
        $this->idEncoder = Bootstrap::getObjectManager()->get(Uid::class);
        $this->orderRepository = Bootstrap::getObjectManager()->get(OrderRepositoryInterface::class);
    }

    /**
     * Test eligible items for return
     * @throws AuthenticationException
     */
    #[
        Config('sales/magento_rma/enabled', 1),
        Config('sales/magento_rma/enabled_on_product', 1),
        DataFixture(ProductFixture::class, as: 'product'),
        DataFixture(CustomerFixture::class, ['email' => 'customer@example.com'], 'customer'),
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
        DataFixture(RmaFixture::class, ['order_id' => '$order.id$', 'status' => RmaStatus::STATE_PENDING], 'rma')
    ]
    public function testEligibleForReturn(): void
    {
        $order = $this->fixtures->get('order');
        $response = $this->graphQlQuery(
            $this->getCustomerOrdersQuery($order->getIncrementId()),
            [],
            '',
            $this->getCustomerAuthenticationHeader->execute('customer@example.com', 'password')
        );

        $expectedResult = [
            'items' => [],
            'items_eligible_for_return' => []
        ];

        foreach ($order->getItems() as $item) {
            $expectedResult['items'][] = [
                'id' => $this->idEncoder->encode($item->getItemId()),
                'eligible_for_return' => true
            ];
            $expectedResult['items_eligible_for_return'][] = [
                'id' => $this->idEncoder->encode($item->getItemId()),
                'product_name' => $item->getName()
            ];
        }

        self::assertEqualsCanonicalizing(
            $expectedResult,
            $response['customer']['orders']['items'][0]
        );
    }

    /**
     * Test eligible items for return when all items already returned
     * @throws AuthenticationException
     */
    #[
        Config('sales/magento_rma/enabled', 1),
        Config('sales/magento_rma/enabled_on_product', 1),
        DataFixture(ProductFixture::class, as: 'product'),
        DataFixture(CustomerFixture::class, ['email' => 'customer@example.com'], 'customer'),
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
        DataFixture(
            RmaFixture::class,
            ['order_id' => '$order.id$', 'status' => RmaStatus::STATE_PROCESSED_CLOSED],
            'rma'
        ),
        DataFixture(
            RmaItemFixture::class,
            [
                'sku' => '$product.sku$',
                'name' => '$product.name$',
                'rma_entity_id' => '$rma.id$',
                'id' => '$rma.id$',
                'status' => Status::STATE_APPROVED_ON_ITEM,
                'qty_requested' => 1,
                'qty_authorized' => 1,
                'qty_approved' => 1,
                'qty_returned' => 1
            ],
            'rma_item'
        )
    ]
    public function testEligibleForReturnWithAllItemsReturned(): void
    {
        $order = $this->fixtures->get('order');
        $orderItems = $order->getItems();
        // update order items after RMA processed and closed
        foreach ($orderItems as $item) {
            $item->setData('qty_returned', 1);
        }
        $this->orderRepository->save($order);

        $response = $this->graphQlQuery(
            $this->getCustomerOrdersQuery($order->getIncrementId()),
            [],
            '',
            $this->getCustomerAuthenticationHeader->execute('customer@example.com', 'password')
        );

        $expectedResult = [
            'items' => [],
            'items_eligible_for_return' => []
        ];
        foreach ($orderItems as $item) {
            $expectedResult['items'][] = [
                'id' => $this->idEncoder->encode($item->getItemId()),
                'eligible_for_return' => false
            ];
        }

        self::assertEqualsCanonicalizing(
            $expectedResult,
            $response['customer']['orders']['items'][0]
        );
    }

    /**
     * Test eligible items for return with disabled RMA
     * @throws AuthenticationException
     */
    #[
        Config('sales/magento_rma/enabled', 0),
        Config('sales/magento_rma/enabled_on_product', 0)
    ]
    public function testWithDisabledRma(): void
    {
        $order = $this->fixtures->get('order');
        $response = $this->graphQlQuery(
            $this->getCustomerOrdersQuery($order->getIncrementId()),
            [],
            '',
            $this->getCustomerAuthenticationHeader->execute('customer@example.com', 'password')
        );

        $expectedResult = [
            'items' => [],
            'items_eligible_for_return' => []
        ];
        foreach ($order->getItems() as $item) {
            $expectedResult['items'][] = [
                'id' => $this->idEncoder->encode($item->getItemId()),
                'eligible_for_return' => false
            ];
        }

        self::assertEqualsCanonicalizing(
            $expectedResult,
            $response['customer']['orders']['items'][0]
        );
    }

    /**
     * Test eligible items for return with not existing order number
     */
    #[
        Config('sales/magento_rma/enabled', 1),
        Config('sales/magento_rma/enabled_on_product', 1)
    ]
    public function testWithNotExistingOrderNumber(): void
    {
        $response = $this->graphQlQuery(
            $this->getCustomerOrdersQuery("111000555"),
            [],
            '',
            $this->getCustomerAuthenticationHeader->execute('customer@example.com', 'password')
        );

        self::assertEmpty($response['customer']['orders']['items']);
    }

    /**
     * Test eligible items for return with unauthorized customer
     */
    #[
        Config('sales/magento_rma/enabled', 1),
        Config('sales/magento_rma/enabled_on_product', 1)
    ]
    public function testUnauthorized(): void
    {
        $this->expectException(\Exception::class);
        $this->expectExceptionMessage('The current customer isn\'t authorized.');

        $this->graphQlQuery($this->getCustomerOrdersQuery("100000555"));
    }

    /**
     * Get Customer Orders query with eligible items and flag for return
     *
     * @param string $orderNumber
     * @return string
     */
    public function getCustomerOrdersQuery(string $orderNumber): string
    {
        return <<<QUERY
{
  customer {
    orders(filter: {number: {eq: "{$orderNumber}"}}) {
      items {
        items {
          id
          eligible_for_return
        }
        items_eligible_for_return {
          id
          product_name
        }
      }
    }
  }
}
QUERY;
    }
}
