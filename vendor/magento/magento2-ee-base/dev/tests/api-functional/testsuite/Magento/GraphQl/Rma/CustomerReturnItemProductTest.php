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
use Magento\Catalog\Api\Data\ProductInterface;
use Magento\Catalog\Test\Fixture\Product as ProductFixture;
use Magento\CatalogInventory\Api\Data\StockItemInterface;
use Magento\CatalogInventory\Api\StockRegistryInterface;
use Magento\Checkout\Test\Fixture\PlaceOrder as PlaceOrderFixture;
use Magento\Checkout\Test\Fixture\SetBillingAddress as SetBillingAddressFixture;
use Magento\Checkout\Test\Fixture\SetDeliveryMethod as SetDeliveryMethodFixture;
use Magento\Checkout\Test\Fixture\SetPaymentMethod as SetPaymentMethodFixture;
use Magento\Checkout\Test\Fixture\SetShippingAddress as SetShippingAddressFixture;
use Magento\Customer\Test\Fixture\Customer as CustomerFixture;
use Magento\Framework\Exception\AuthenticationException;
use Magento\Framework\Exception\LocalizedException;
use Magento\Integration\Api\CustomerTokenServiceInterface;
use Magento\Quote\Test\Fixture\AddProductToCart as AddProductToCartFixture;
use Magento\Quote\Test\Fixture\CustomerCart as CustomerCartFixture;
use Magento\Rma\Test\Fixture\Rma as RmaFixture;
use Magento\Rma\Test\Fixture\RmaItem as RmaItemFixture;
use Magento\Sales\Test\Fixture\Invoice as InvoiceFixture;
use Magento\Sales\Test\Fixture\Shipment as ShipmentFixture;
use Magento\TestFramework\Fixture\Config;
use Magento\TestFramework\Fixture\DataFixture;
use Magento\TestFramework\Fixture\DataFixtureStorage;
use Magento\TestFramework\Fixture\DataFixtureStorageManager;
use Magento\TestFramework\Helper\Bootstrap;
use Magento\TestFramework\TestCase\GraphQl\ResponseContainsErrorsException;
use Magento\TestFramework\TestCase\GraphQlAbstract;

class CustomerReturnItemProductTest extends GraphQlAbstract
{
    private const ORDERS_QUERY = <<<QUERY
        query {
              customer {
                orders {
                  items {
                    id
                    number
                    items {
                        id
                        status
                        product {
                            sku
                            stock_status
                        }
                    }
                  }
                }
              }
            }
        QUERY;

    private const RETURNS_QUERY = <<<QUERY
        query {
          customer {
              returns {
                items {
                  order {
                    number
                    token
                  }
                  items {
                    order_item {
                      id
                      product_sku
                      product {
                        sku
                        stock_status
                      }
                    }
                  }
                }
              }
          }
        }
        QUERY;

    /**
     * @var CustomerTokenServiceInterface
     */
    private $customerTokenService;

    /**
     * @var DataFixtureStorage
     */
    private $fixtures;

    /**
     * @var StockRegistryInterface
     */
    private $stockRegistry;

    /**
     * @return void
     * @throws LocalizedException
     */
    protected function setUp(): void
    {
        $this->customerTokenService = Bootstrap::getObjectManager()->get(CustomerTokenServiceInterface::class);
        $this->fixtures = Bootstrap::getObjectManager()->get(DataFixtureStorageManager::class)->getStorage();
        $this->stockRegistry = Bootstrap::getObjectManager()->get(StockRegistryInterface::class);
    }

    /**
     * @dataProvider customerOrdersAndReturnsQuery
     * @throws AuthenticationException
     * @throws Exception
     */
    #[
        Config('sales/magento_rma/enabled', 1),
        Config('sales/magento_rma/use_store_address', 0),
        Config('sales/magento_rma/store_name', 'test'),
        Config('sales/magento_rma/address', 'street'),
        Config('sales/magento_rma/address1', '1'),
        Config('sales/magento_rma/region_id', 'wrong region'),
        Config('sales/magento_rma/city', 'Montgomery'),
        Config('sales/magento_rma/zip', '12345'),
        Config('sales/magento_rma/country_id', 'US'),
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
                'rma_entity_id' => '$rma.id$'
            ],
            'rma_item1'
        )
    ]
    public function testReturnItemProductWhenOutOfStock(string $query): void
    {
        $this->expectException(ResponseContainsErrorsException::class);
        $this->expectExceptionMessage('This product is currently out of stock or not available.');
        $this->updateProductStock();
        $this->graphQlQuery(
            $query,
            [],
            '',
            $this->getCustomerAuthHeaders($this->fixtures->get('customer')->getEmail())
        );
    }

    /**
     * Update product stock to out of stock
     *
     * @throws Exception
     */
    private function updateProductStock(): void
    {
        /** @var ProductInterface $product */
        $product = $this->fixtures->get('product');
        $stockItem = $this->stockRegistry->getStockItem($product->getId());
        $stockItem->setData(StockItemInterface::IS_IN_STOCK, false);
        $stockItem->setData(StockItemInterface::QTY, 0);
        $stockItem->setData(StockItemInterface::MANAGE_STOCK, true);
        $stockItem->save();
    }

    /**
     * Get Customer Returns query with item product information
     *
     * @return array
     */
    public static function customerOrdersAndReturnsQuery(): array
    {
        return [
            [self::RETURNS_QUERY],
            [self::ORDERS_QUERY]
        ];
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
        $customerToken = $this->customerTokenService->createCustomerAccessToken($email, 'password');
        return ['Authorization' => 'Bearer ' . $customerToken];
    }
}
