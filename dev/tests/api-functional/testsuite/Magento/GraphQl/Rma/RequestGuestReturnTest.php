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
use Magento\Customer\Test\Fixture\Customer;
use Magento\Framework\GraphQl\Exception\GraphQlInputException;
use Magento\Framework\GraphQl\Query\Uid;
use Magento\Framework\Serialize\SerializerInterface;
use Magento\Quote\Test\Fixture\AddProductToCart as AddProductToCartFixture;
use Magento\Quote\Test\Fixture\CustomerCart;
use Magento\Quote\Test\Fixture\GuestCart;
use Magento\Rma\Api\RmaRepositoryInterface;
use Magento\Rma\Model\Rma\Source\Status;
use Magento\Sales\Api\Data\OrderInterface;
use Magento\Sales\Test\Fixture\Invoice as InvoiceFixture;
use Magento\Sales\Test\Fixture\Shipment as ShipmentFixture;
use Magento\SalesGraphQl\Model\Order\Token;
use Magento\TestFramework\Fixture\Config;
use Magento\TestFramework\Fixture\DataFixture;
use Magento\TestFramework\Fixture\DataFixtureStorageManager;
use Magento\TestFramework\Helper\Bootstrap;
use Magento\TestFramework\TestCase\GraphQlAbstract;

/**
 * Test for guest request return mutation
 */
#[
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
class RequestGuestReturnTest extends GraphQlAbstract
{
    /**
     * @var Uid
     */
    private $idEncoder;

    /**
     * @var SerializerInterface
     */
    private $serializer;

    /**
     * @var DataFixtureStorageManager
     */
    private $fixtures;

    /**
     * @var Token
     */
    private $token;

    /**
     * @var RmaRepositoryInterface
     */
    private $rmaRepository;

    /**
     * @inheritdoc
     */
    public function setUp(): void
    {
        $this->idEncoder = Bootstrap::getObjectManager()->get(Uid::class);
        $this->serializer = Bootstrap::getObjectManager()->get(SerializerInterface::class);
        $this->fixtures = Bootstrap::getObjectManager()->get(DataFixtureStorageManager::class)->getStorage();
        $this->token = Bootstrap::getObjectManager()->get(Token::class);
        $this->rmaRepository = Bootstrap::getObjectManager()->get(RmaRepositoryInterface::class);
    }

    /**
     * Test guest return request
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
    public function testRequestReturn()
    {
        $order = $this->fixtures->get('order');

        $token = $this->token->encrypt(
            $order->getIncrementId(),
            $order->getBillingAddress()->getEmail(),
            $order->getBillingAddress()->getLastname()
        );
        $items = $this->prepareItems($order);

        $response = $this->graphQlMutation($this->getGuestReturnRequest($token, $items), [], '', []);

        $rma = $this->rmaRepository->get(
            (int)$this->idEncoder->decode((string)$response['requestGuestReturn']['return']['uid'])
        );

        self::assertEqualsIgnoringCase(
            Status::STATE_UNCONFIRMED,
            $response['requestGuestReturn']['return']['status']
        );
        self::assertNotNull($rma->getData('confirmation_key'));
        $this->assertRmaItems($response['requestGuestReturn']['return']['items']);

        self::assertEquals(
            ['author_name' => 'John Doe', 'text' => 'Return comment'],
            $response['requestGuestReturn']['return']['comments'][0]
        );
    }

    /**
     * Test guest return request with customer order id
     */
    #[
        Config('sales/magento_rma/enabled', 1),
        DataFixture(Customer::class, as: 'customer'),
        DataFixture(ProductFixture::class, as: 'product'),
        DataFixture(CustomerCart::class, ['customer_id' => '$customer.id$'], as: 'cart'),
        DataFixture(AddProductToCartFixture::class, ['cart_id' => '$cart.id$', 'product_id' => '$product.id$']),
        DataFixture(SetBillingAddressFixture::class, ['cart_id' => '$cart.id$']),
        DataFixture(SetShippingAddressFixture::class, ['cart_id' => '$cart.id$']),
        DataFixture(SetGuestEmailFixture::class, ['cart_id' => '$cart.id$']),
        DataFixture(SetDeliveryMethodFixture::class, ['cart_id' => '$cart.id$']),
        DataFixture(SetPaymentMethodFixture::class, ['cart_id' => '$cart.id$']),
        DataFixture(PlaceOrderFixture::class, ['cart_id' => '$cart.id$'], 'order')
    ]
    public function testWithCustomerOrderId()
    {
        $order = $this->fixtures->get('order');

        $token = $this->token->encrypt(
            $order->getIncrementId(),
            $order->getBillingAddress()->getEmail(),
            $order->getBillingAddress()->getLastname()
        );
        $items = $this->prepareItems($order);

        $this->expectExceptionMessage('Please login to view the order.');

        $this->graphQlMutation($this->getGuestReturnRequest($token, $items), [], '', []);
    }

    /**
     * Test guest return request with wrong order id
     */
    #[
        Config('sales/magento_rma/enabled', 1)
    ]
    public function testWithWrongOrderId()
    {
        $order = $this->fixtures->get('order');
        $token = $this->token->encrypt(
            'incorrect',
            $order->getBillingAddress()->getEmail(),
            $order->getBillingAddress()->getLastname()
        );
        $items = $this->prepareItems($order);

        $this->expectException(\Exception::class);
        $this->expectExceptionMessage('We couldn\'t locate an order with the information provided.');

        $this->graphQlMutation($this->getGuestReturnRequest($token, $items), [], '', []);
    }

    /**
     * Test guest return request with wrong order item
     */
    #[
        Config('sales/magento_rma/enabled', 1)
    ]
    public function testWithWrongOrderItemId()
    {
        $order = $this->fixtures->get('order');
        $token = $this->token->encrypt(
            $order->getIncrementId(),
            $order->getBillingAddress()->getEmail(),
            $order->getBillingAddress()->getLastname()
        );
        $items = $this->prepareItems($order, true);

        $this->expectException(\Exception::class);
        $this->expectExceptionMessage('You cannot return');

        $this->graphQlMutation($this->getGuestReturnRequest($token, $items), [], '', []);
    }

    /**
     * Test guest return request with not encoded order item id
     */
    #[
        Config('sales/magento_rma/enabled', 1)
    ]
    public function testWithNotEncodedOrderItemId()
    {
        $order = $this->fixtures->get('order');
        $token = $this->token->encrypt(
            $order->getIncrementId(),
            $order->getBillingAddress()->getEmail(),
            $order->getBillingAddress()->getLastname()
        );
        $items = $this->prepareItems($order, false, false);
        $item = current($order->getItems());
        $itemId = $item->getItemId();

        $this->expectException(\Exception::class);
        $this->expectExceptionMessage("Value of uid \"{$itemId}\" is incorrect.");

        $this->graphQlMutation($this->getGuestReturnRequest($token, $items), [], '', []);
    }

    /**
     * Test guest return request with bigger item's quantity than ordered
     */
    #[
        Config('sales/magento_rma/enabled', 1)
    ]
    public function testWithBiggerQuantityToReturn()
    {
        $order = $this->fixtures->get('order');
        $token = $this->token->encrypt(
            $order->getIncrementId(),
            $order->getBillingAddress()->getEmail(),
            $order->getBillingAddress()->getLastname()
        );
        $items = $this->prepareItems($order, false, true, 1000);
        $product = $this->fixtures->get('product');

        $this->expectException(\Exception::class);
        $this->expectExceptionMessage("A quantity of " . $product->getName() . " is greater than you can return.");

        $this->graphQlMutation($this->getGuestReturnRequest($token, $items), [], '', []);
    }

    /**
     * Test guest return request with less than 1 quantity
     */
    #[
        Config('sales/magento_rma/enabled', 1)
    ]
    public function testWithLessQuantityToReturn()
    {
        $order = $this->fixtures->get('order');
        $token = $this->token->encrypt(
            $order->getIncrementId(),
            $order->getBillingAddress()->getEmail(),
            $order->getBillingAddress()->getLastname()
        );
        $items = $this->prepareItems($order, false, true, 0);

        $this->expectException(\Exception::class);
        $this->expectExceptionMessage("You cannot return less than 1 product.");

        $this->graphQlMutation($this->getGuestReturnRequest($token, $items), [], '', []);
    }

    /**
     * Test guest return request with disabled RMA
     */
    #[
        Config('sales/magento_rma/enabled', 0)
    ]
    public function testWithDisabledRma()
    {
        $order = $this->fixtures->get('order');
        $token = $this->token->encrypt(
            $order->getIncrementId(),
            $order->getBillingAddress()->getEmail(),
            $order->getBillingAddress()->getLastname()
        );
        $items = $this->prepareItems($order);

        $this->expectException(\Exception::class);
        $this->expectExceptionMessage("RMA is disabled.");

        $this->graphQlMutation($this->getGuestReturnRequest($token, $items), [], '', []);
    }

    /**
     * To get guest Order return request
     *
     * @param string|null $token
     * @param string|null $items
     * @return string
     */
    private function getGuestReturnRequest(?string $token = null, ?string $items = null): string
    {
        return <<<MUTATION
mutation {
  requestGuestReturn(
    input: {
      token: "{$token}"
      contact_email: "returnemail@magento.com"
      items: [{$items}],
      comment_text: "Return comment"
    }
  ) {
    return {
      uid
      status
      items {
        uid
        quantity
        request_quantity
        order_item {
          product_sku
          product_name
        }
        custom_attributes {
          uid
          label
          value
        }
        status
      }
      comments {
        author_name
        text
      }
    }
  }
}
MUTATION;
    }

    /**
     * Assert RMA items
     *
     * @param array $actualItems
     * @throws GraphQlInputException
     */
    private function assertRmaItems(array $actualItems): void
    {
        $product = $this->fixtures->get('product');
        $expectedItems = [
            [
                'quantity' => 0,
                'request_quantity' => 1,
                'order_item' => [
                    'product_sku' => $product->getSku(),
                    'product_name' => $product->getName()
                ],
                'status' => Status::STATE_PENDING,
                'custom_attributes' => [
                    [
                        'value' => "Exchange",
                        'label' => 'Resolution',
                    ],
                    [
                        'value' => "Opened",
                        'label' => 'Item Condition',
                    ],
                    [
                        'value' => 'Wrong Color',
                        'label' => 'Reason to Return',
                    ]
                ]
            ]
        ];

        foreach ($expectedItems as $key => $expectedItem) {
            $this->assertItem($expectedItem, $actualItems[$key]);
        }
    }

    /**
     * Assert RMA item
     *
     * @param array $expectedItem
     * @param array $actualItem
     * @throws GraphQlInputException
     */
    private function assertItem(array $expectedItem, array $actualItem): void
    {
        self::assertIsNumeric($this->idEncoder->decode($actualItem['uid']));
        self::assertEquals($expectedItem['quantity'], $actualItem['quantity']);
        self::assertEquals($expectedItem['request_quantity'], $actualItem['request_quantity']);
        self::assertEqualsCanonicalizing($expectedItem['order_item'], $actualItem['order_item']);
        self::assertEqualsIgnoringCase(Status::STATE_PENDING, $actualItem['status']);

        foreach ($expectedItem['custom_attributes'] as $key => $customAttribute) {
            $this->assertCustomAttribute($customAttribute, $actualItem['custom_attributes'][$key]);
        }
    }

    /**
     * Assert RMA item custom attribute
     *
     * @param array $expectedAttribute
     * @param array $actualAttribute
     * @throws GraphQlInputException
     */
    private function assertCustomAttribute(array $expectedAttribute, array $actualAttribute): void
    {
        self::assertIsNumeric($this->idEncoder->decode($actualAttribute['uid']));
        self::assertEquals($expectedAttribute['label'], $actualAttribute['label']);
        self::assertEquals($this->serializer->serialize($expectedAttribute['value']), $actualAttribute['value']);
    }

    /**
     * Prepare items for mutation
     *
     * @param OrderInterface $order
     * @param bool $isWrong
     * @param bool $isEncoded
     * @param int $qty
     * @return string
     */
    private function prepareItems(
        OrderInterface $order,
        bool $isWrong = false,
        bool $isEncoded = true,
        int $qty = 1
    ): string {
        $items = '';
        foreach ($order->getItems() as $item) {
            $itemId = $item->getItemId();
            if ($isWrong) {
                $itemId += 10;
            }
            if ($isEncoded) {
                $itemId = $this->idEncoder->encode((string)$itemId);
            }

            $items .= <<<ITEM
        {
          order_item_uid: "{$itemId}",
          quantity_to_return: {$qty},
          selected_custom_attributes: [
          {attribute_code: "resolution", value: "4"}
          {attribute_code: "condition", value: "8"}
          {attribute_code: "reason", value: "10"}
          ]
        }
ITEM;
        }
        return $items;
    }
}
