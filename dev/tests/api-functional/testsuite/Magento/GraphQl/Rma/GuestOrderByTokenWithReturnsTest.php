<?php
/**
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
 */
declare(strict_types=1);

namespace Magento\GraphQl\Rma;

use Magento\Catalog\Test\Fixture\Product as ProductFixture;
use Magento\Checkout\Test\Fixture\PlaceOrder as PlaceOrderFixture;
use Magento\Checkout\Test\Fixture\SetBillingAddress as SetBillingAddressFixture;
use Magento\Checkout\Test\Fixture\SetDeliveryMethod as SetDeliveryMethodFixture;
use Magento\Checkout\Test\Fixture\SetGuestEmail as SetGuestEmailFixture;
use Magento\Checkout\Test\Fixture\SetPaymentMethod as SetPaymentMethodFixture;
use Magento\Checkout\Test\Fixture\SetShippingAddress as SetShippingAddressFixture;
use Magento\Framework\Api\SearchCriteriaBuilder;
use Magento\Framework\GraphQl\Query\Uid;
use Magento\Quote\Test\Fixture\AddProductToCart as AddProductToCartFixture;
use Magento\Quote\Test\Fixture\GuestCart;
use Magento\Rma\Api\Data\RmaInterface;
use Magento\Rma\Api\RmaRepositoryInterface;
use Magento\Rma\Model\Rma;
use Magento\Rma\Model\Rma\Source\Status;
use Magento\Rma\Test\Fixture\Rma as RmaFixture;
use Magento\Rma\Test\Fixture\RmaItem as RmaItemFixture;
use Magento\Sales\Api\Data\OrderInterface;
use Magento\Sales\Test\Fixture\Invoice as InvoiceFixture;
use Magento\Sales\Test\Fixture\Shipment as ShipmentFixture;
use Magento\TestFramework\Fixture\Config;
use Magento\TestFramework\Fixture\DataFixture;
use Magento\SalesGraphQl\Model\Order\Token;
use Magento\TestFramework\Fixture\DataFixtureStorageManager;
use Magento\TestFramework\Helper\Bootstrap;
use Magento\TestFramework\TestCase\GraphQlAbstract;

/**
 * Test for guestOrderByToken query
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
    DataFixture(GuestCart::class, as: 'cart'),
    DataFixture(AddProductToCartFixture::class, ['cart_id' => '$cart.id$', 'product_id' => '$product.id$']),
    DataFixture(SetBillingAddressFixture::class, ['cart_id' => '$cart.id$']),
    DataFixture(SetShippingAddressFixture::class, ['cart_id' => '$cart.id$']),
    DataFixture(SetGuestEmailFixture::class, ['cart_id' => '$cart.id$']),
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
            'shoe_size' => '42',
            'id' => '$rma.id$'
        ],
        'rma_item'
    )
]
class GuestOrderByTokenWithReturnsTest extends GraphQlAbstract
{
    private const GUEST_ORDER_BY_TOKEN = <<<QUERY
{
  guestOrderByToken(input: {
      token: "%token"
  }) {
    number
    email
    billing_address {
      firstname
      lastname
    }
    returns(pageSize: "%pagesize", currentPage: "%currentpage") {
          items {
            uid
            created_at
            customer{firstname lastname email}
            status
            number
          }
          page_info {
            current_page
            page_size
            total_pages
          }
          total_count
    }
  }
}
QUERY;

    /**
     * @var SearchCriteriaBuilder
     */
    private $searchCriteriaBuilder;

    /**
     * @var RmaRepositoryInterface
     */
    private $rmaRepository;

    /**
     * @var Uid
     */
    private $idEncoder;

    /**
     * @var DataFixtureStorageManager
     */
    private $fixtures;

    /**
     * @var Token
     */
    private $token;

    /**
     * @inheritdoc
     */
    public function setUp(): void
    {
        $this->searchCriteriaBuilder = Bootstrap::getObjectManager()->get(SearchCriteriaBuilder::class);
        $this->rmaRepository = Bootstrap::getObjectManager()->get(RmaRepositoryInterface::class);
        $this->idEncoder = Bootstrap::getObjectManager()->get(Uid::class);
        $this->fixtures = Bootstrap::getObjectManager()->get(DataFixtureStorageManager::class)->getStorage();
        $this->token = Bootstrap::getObjectManager()->get(Token::class);
    }

    #[
        Config('sales/magento_rma/enabled', 1)
    ]
    public function testGuestOrderIncorrectToken(): void
    {
        $this->expectException(\Exception::class);
        $this->expectExceptionMessage('We couldn\'t locate an order with the information provided.');
        $query = strtr(
            self::GUEST_ORDER_BY_TOKEN,
            [
                '%token' => 'incorrect',
                '%pagesize' => 10,
                '%currentpage' => 1
            ]
        );
        $this->graphQlQuery($query);
    }

    /**
     * Test guest returns with negative page size value
     */
    #[
        Config('sales/magento_rma/enabled', 1)
    ]
    public function testGuestOrderWithReturnsQueryWithNegativePageSize()
    {
        $this->expectException(\Exception::class);
        $this->expectExceptionMessage('pageSize value must be greater than 0.');
        /** @var OrderInterface $order */
        $order = $this->fixtures->get('order');
        $query = strtr(
            self::GUEST_ORDER_BY_TOKEN,
            [
                '%token' => $this->token->encrypt(
                    $order->getIncrementId(),
                    $order->getBillingAddress()->getEmail(),
                    $order->getBillingAddress()->getLastname()
                ),
                '%pagesize' => -1,
                '%currentpage' => 1
            ]
        );
        $this->graphQlQuery($query, [], '', []);
    }

    /**
     * Test customer order returns with zero page size value
     */
    #[
        Config('sales/magento_rma/enabled', 1)
    ]
    public function testGuestReturnsQueryWithZeroPageSize()
    {
        $this->expectException(\Exception::class);
        $this->expectExceptionMessage('pageSize value must be greater than 0.');
        /** @var OrderInterface $order */
        $order = $this->fixtures->get('order');
        $query = strtr(
            self::GUEST_ORDER_BY_TOKEN,
            [
                '%token' => $this->token->encrypt(
                    $order->getIncrementId(),
                    $order->getBillingAddress()->getEmail(),
                    $order->getBillingAddress()->getLastname()
                ),
                '%pagesize' => 0,
                '%currentpage' => 1
            ]
        );
        $this->graphQlQuery($query, [], '', []);
    }

    /**
     * Test guest returns with zero current page value
     */
    #[
        Config('sales/magento_rma/enabled', 1)
    ]
    public function testGuestReturnsQueryWithZeroCurrentPage()
    {
        $this->expectException(\Exception::class);
        $this->expectExceptionMessage('currentPage value must be greater than 0.');
        /** @var OrderInterface $order */
        $order = $this->fixtures->get('order');
        $query = strtr(
            self::GUEST_ORDER_BY_TOKEN,
            [
                '%token' => $this->token->encrypt(
                    $order->getIncrementId(),
                    $order->getBillingAddress()->getEmail(),
                    $order->getBillingAddress()->getLastname()
                ),
                '%pagesize' => 10,
                '%currentpage' => 0
            ]
        );
        $this->graphQlQuery($query, [], '', []);
    }

    /**
     * Test guest returns with negative current page value
     */
    #[
        Config('sales/magento_rma/enabled', 1)
    ]
    public function testGuestReturnsQueryWithNegativeCurrentPage()
    {
        $this->expectException(\Exception::class);
        $this->expectExceptionMessage('currentPage value must be greater than 0.');
        /** @var OrderInterface $order */
        $order = $this->fixtures->get('order');
        $query = strtr(
            self::GUEST_ORDER_BY_TOKEN,
            [
                '%token' => $this->token->encrypt(
                    $order->getIncrementId(),
                    $order->getBillingAddress()->getEmail(),
                    $order->getBillingAddress()->getLastname()
                ),
                '%pagesize' => 10,
                '%currentpage' => -1
            ]
        );
        $this->graphQlQuery($query, [], '', []);
    }

    /**
     * Get guest return by order id
     *
     * @param int $orderId
     * @return RmaInterface
     */
    private function getGuestReturnByOrder(int $orderId): RmaInterface
    {
        $this->searchCriteriaBuilder->addFilter(Rma::ORDER_ID, $orderId);
        $searchResults = $this->rmaRepository->getList($this->searchCriteriaBuilder->create());
        return $searchResults->getFirstItem();
    }

    /**
     * Test guest returns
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
        Config('sales/magento_rma/country_id', 'US')
    ]
    public function testGuestOrdersWithReturnsQuery()
    {
        /** @var OrderInterface $order */
        $order = $this->fixtures->get('order');
        $query = strtr(
            self::GUEST_ORDER_BY_TOKEN,
            [
                '%token' => $this->token->encrypt(
                    $order->getIncrementId(),
                    $order->getBillingAddress()->getEmail(),
                    $order->getBillingAddress()->getLastname()
                ),
                '%pagesize' => 10,
                '%currentpage' => 1
            ]
        );

        $response = $this->graphQlQuery($query, [], '', []);
        $rma = $this->getGuestReturnByOrder((int)$order->getEntityId());

        self::assertEquals(
            $rma->getDateRequested(),
            $response['guestOrderByToken']['returns']['items'][0]['created_at']
        );
        self::assertEquals(
            $rma->getIncrementId(),
            $response['guestOrderByToken']['returns']['items'][0]['number']
        );
        self::assertEqualsIgnoringCase(
            Status::STATE_APPROVED,
            $response['guestOrderByToken']['returns']['items'][0]['status']
        );
        self::assertEquals(
            $this->idEncoder->encode((string)$rma->getEntityId()),
            $response['guestOrderByToken']['returns']['items'][0]['uid']
        );
        self::assertEquals(
            1,
            $response['guestOrderByToken']['returns']['page_info']['current_page']
        );
        self::assertEquals(
            10,
            $response['guestOrderByToken']['returns']['page_info']['page_size']
        );
        self::assertEquals(
            1,
            $response['guestOrderByToken']['returns']['page_info']['total_pages']
        );
        self::assertEquals(
            1,
            $response['guestOrderByToken']['returns']['total_count']
        );
    }
}
