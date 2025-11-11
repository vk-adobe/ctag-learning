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

use Exception;
use Magento\Catalog\Test\Fixture\Product as ProductFixture;
use Magento\Checkout\Test\Fixture\PlaceOrder as PlaceOrderFixture;
use Magento\Checkout\Test\Fixture\SetBillingAddress as SetBillingAddressFixture;
use Magento\Checkout\Test\Fixture\SetDeliveryMethod as SetDeliveryMethodFixture;
use Magento\Checkout\Test\Fixture\SetPaymentMethod as SetPaymentMethodFixture;
use Magento\Checkout\Test\Fixture\SetShippingAddress as SetShippingAddressFixture;
use Magento\Customer\Test\Fixture\Customer as CustomerFixture;
use Magento\Framework\Exception\AuthenticationException;
use Magento\Framework\Exception\EmailNotConfirmedException;
use Magento\Framework\GraphQl\Query\Uid as IdEncoder;
use Magento\Integration\Api\CustomerTokenServiceInterface;
use Magento\Quote\Test\Fixture\AddProductToCart as AddProductToCartFixture;
use Magento\Quote\Test\Fixture\CustomerCart as CustomerCartFixture;
use Magento\Rma\Test\Fixture\RmaItem as RmaItemFixture;
use Magento\Sales\Test\Fixture\Invoice as InvoiceFixture;
use Magento\Sales\Test\Fixture\Shipment as ShipmentFixture;
use Magento\TestFramework\Fixture\Config;
use Magento\TestFramework\Fixture\DataFixture;
use Magento\TestFramework\Fixture\DataFixtureStorage;
use Magento\TestFramework\Fixture\DataFixtureStorageManager;
use Magento\TestFramework\Helper\Bootstrap;
use Magento\TestFramework\TestCase\GraphQlAbstract;
use Magento\Rma\Test\Fixture\Rma as RmaFixture;
use Magento\Rma\Model\Rma\Source\Status;

#[
    DataFixture(ProductFixture::class, as: 'product'),
    DataFixture(CustomerFixture::class, as: 'customer'),
    DataFixture(CustomerCartFixture::class, ['customer_id' => '$customer.id$'], as: 'cart'),
    DataFixture(AddProductToCartFixture::class, ['cart_id' => '$cart.id$', 'product_id' => '$product.id$']),
    DataFixture(SetBillingAddressFixture::class, ['cart_id' => '$cart.id$']),
    DataFixture(SetShippingAddressFixture::class, ['cart_id' => '$cart.id$']),
    DataFixture(SetDeliveryMethodFixture::class, ['cart_id' => '$cart.id$']),
    DataFixture(SetPaymentMethodFixture::class, ['cart_id' => '$cart.id$']),
    DataFixture(PlaceOrderFixture::class, ['cart_id' => '$cart.id$'], 'order'),
    DataFixture(InvoiceFixture::class, ['order_id' => '$order.id$'], 'invoice'),
    DataFixture(ShipmentFixture::class, ['order_id' => '$order.id$']),
    DataFixture(RmaFixture::class, ['order_id' => '$order.id$', 'status' =>Status::STATE_PROCESSED_CLOSED], 'rma'),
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
class CustomerReturnsConfigDisabledTest extends GraphQlAbstract
{
    /**
     * @var CustomerTokenServiceInterface
     */
    private $customerTokenService;

    /**
     * @var DataFixtureStorage
     */
    private $fixtures;

    /**
     * @var IdEncoder
     */
    private $idEncoder;

    /**
     * @inheritdoc
     */
    public function setUp(): void
    {
        $this->customerTokenService = Bootstrap::getObjectManager()->get(CustomerTokenServiceInterface::class);
        $this->fixtures = Bootstrap::getObjectManager()->get(DataFixtureStorageManager::class)->getStorage();
        $this->idEncoder = Bootstrap::getObjectManager()->get(IdEncoder::class);
    }

    /**
     * @throws Exception
     */
    #[
        Config('sales/magento_rma/use_store_address', 0),
        Config('sales/magento_rma/store_name', 'test'),
        Config('sales/magento_rma/address', 'street'),
        Config('sales/magento_rma/address1', '1'),
        Config('sales/magento_rma/region_id', 'wrong region'),
        Config('sales/magento_rma/city', 'Montgomery'),
        Config('sales/magento_rma/zip', '12345'),
        Config('sales/magento_rma/country_id', 'US'),
        Config('sales/magento_rma/enabled', 0)
    ]
    public function testCustomerReturnsWithRmaDisabled(): void
    {
        $response = $this->graphQlQuery(
            $this->getReturnsQuery(),
            [],
            '',
            $this->getCustomerAuthHeaders($this->fixtures->get('customer')->getEmail())
        );

        self::assertNotEmpty($response['customer']['returns']['items']);
    }

    /**
     * @throws Exception
     */
    #[
        Config('sales/magento_rma/use_store_address', 0),
        Config('sales/magento_rma/store_name', 'test'),
        Config('sales/magento_rma/address', 'street'),
        Config('sales/magento_rma/address1', '1'),
        Config('sales/magento_rma/region_id', 'wrong region'),
        Config('sales/magento_rma/city', 'Montgomery'),
        Config('sales/magento_rma/zip', '12345'),
        Config('sales/magento_rma/country_id', 'US'),
        Config('sales/magento_rma/enabled', 0)
    ]
    public function testCustomerOrdersReturnsWithRmaDisabled(): void
    {
        $response = $this->graphQlQuery(
            $this->getCustomerOrdersReturnsQuery($this->fixtures->get('order')->getIncrementId()),
            [],
            '',
            $this->getCustomerAuthHeaders($this->fixtures->get('customer')->getEmail())
        );

        self::assertNotEmpty($response['customer']['orders']['items'][0]['returns']);
    }

    #[
        Config('sales/magento_rma/use_store_address', 0),
        Config('sales/magento_rma/store_name', 'test'),
        Config('sales/magento_rma/address', 'street'),
        Config('sales/magento_rma/address1', '1'),
        Config('sales/magento_rma/region_id', 'wrong region'),
        Config('sales/magento_rma/city', 'Montgomery'),
        Config('sales/magento_rma/zip', '12345'),
        Config('sales/magento_rma/country_id', 'US'),
        Config('sales/magento_rma/enabled', 0)
    ]
    public function testCustomerReturnDetailsWithRmaDisabled(): void
    {
        $response = $this->graphQlQuery(
            $this->getCustomerReturnQuery($this->idEncoder->encode($this->fixtures->get('rma')->getEntityId())),
            [],
            '',
            $this->getCustomerAuthHeaders($this->fixtures->get('customer')->getEmail())
        );

        self::assertNotEmpty($response['customer']['return']);
    }

    /**
     * Get customer auth headers
     *
     * @param string $email
     * @return array
     * @throws AuthenticationException
     * @throws EmailNotConfirmedException
     */
    private function getCustomerAuthHeaders(string $email): array
    {
        $customerToken = $this->customerTokenService->createCustomerAccessToken($email, 'password');
        return ['Authorization' => 'Bearer ' . $customerToken];
    }

    /**
     * Get Customer returns query
     *
     * @return string
     */
    private function getReturnsQuery(): string
    {
        return <<<QUERY
            query {
                customer {
                    returns {
                        items {
                            status
                        }
                    }
                }
            }
        QUERY;
    }

    /**
     * Get customer orders returns query
     *
     * @param string $orderNumber
     * @return string
     */
    private function getCustomerOrdersReturnsQuery(string $orderNumber): string
    {
        return <<<QUERY
            query Customer {
                customer {
                    orders(filter: { number: { eq: "{$orderNumber}" } }, currentPage: 1, pageSize: 1) {
                        items {
                            returns {
                                items {
                                    number
                                    status
                                    uid
                                }
                            }
                        }
                    }
                }
            }
        QUERY;
    }

    /**
     * Get customer return details query
     *
     * @param string $uId
     * @return string
     */
    private function getCustomerReturnQuery(string $uId): string
    {
        return <<<QUERY
            query Customer {
                customer {
                    return(uid: "{$uId}") {
                        number
                        status
                        uid
                    }
                }
            }
        QUERY;
    }
}
