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

use Exception;
use Magento\Catalog\Test\Fixture\Product as ProductFixture;
use Magento\Checkout\Test\Fixture\PlaceOrder as PlaceOrderFixture;
use Magento\Checkout\Test\Fixture\SetBillingAddress as SetBillingAddressFixture;
use Magento\Checkout\Test\Fixture\SetDeliveryMethod as SetDeliveryMethodFixture;
use Magento\Checkout\Test\Fixture\SetGuestEmail as SetGuestEmailFixture;
use Magento\Checkout\Test\Fixture\SetPaymentMethod as SetPaymentMethodFixture;
use Magento\Checkout\Test\Fixture\SetShippingAddress as SetShippingAddressFixture;
use Magento\Framework\Exception\LocalizedException;
use Magento\Framework\GraphQl\Exception\GraphQlInputException;
use Magento\Framework\GraphQl\Query\Uid;
use Magento\Framework\Serialize\SerializerInterface;
use Magento\Quote\Test\Fixture\AddProductToCart as AddProductToCartFixture;
use Magento\Quote\Test\Fixture\GuestCart;
use Magento\Rma\Api\RmaRepositoryInterface;
use Magento\Rma\Model\Rma\Source\Status;
use Magento\Sales\Api\Data\OrderInterface;
use Magento\Sales\Model\Order;
use Magento\Sales\Model\OrderRepository;
use Magento\Sales\Test\Fixture\Invoice as InvoiceFixture;
use Magento\Sales\Test\Fixture\Shipment as ShipmentFixture;
use Magento\SalesGraphQl\Model\Order\Token;
use Magento\TestFramework\Fixture\Config;
use Magento\TestFramework\Fixture\DataFixture;
use Magento\TestFramework\Fixture\DataFixtureStorageManager;
use Magento\TestFramework\Helper\Bootstrap;
use Magento\TestFramework\TestCase\GraphQl\ResponseContainsErrorsException;
use Magento\TestFramework\TestCase\GraphQlAbstract;

/**
 * Test for guest return order confirmation
 *
 * @SuppressWarnings(PHPMD.CouplingBetweenObjects)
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
class ConfirmReturnTest extends GraphQlAbstract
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
     * Test confirm guest return request without order id
     *
     * @return void
     * @throws Exception
     */
    #[
        Config('sales/magento_rma/enabled', 1)
    ]
    public function testAttemptToConfirmReturnWhenMissingOrderId()
    {
        $this->expectException(ResponseContainsErrorsException::class);
        $this->expectExceptionMessage(
            "Field ConfirmReturnInput.order_id of required type ID! was not provided."
        );
        $this->graphQlMutation(
            $this->getConfirmReturnRequest('{confirmation_key : "4f8d1e2a6c7e5b4f9a2d3e0f1c5a747d" }')
        );
    }

    /**
     * Test confirm guest return request with non-existing order
     *
     * @return void
     * @throws Exception
     */
    #[
        Config('sales/magento_rma/enabled', 1)
    ]
    public function testAttemptToConfirmReturnNonExistingOrder()
    {
        $this->expectException(ResponseContainsErrorsException::class);
        $this->expectExceptionMessage("The entity that was requested doesn't exist. Verify the entity and try again.");
        $this->graphQlMutation(
            $this->getConfirmReturnRequest(
                '{order_id: "MTAwMDA=", confirmation_key : "4f8d1e2a6c7e5b4f9a2d3e0f1c5a747d" }'
            )
        );
    }

    /**
     * Test confirm guest return request with missing confirmation key
     *
     * @return void
     * @throws Exception
     */
    #[
        Config('sales/magento_rma/enabled', 1)
    ]
    public function testAttemptToConfirmReturnWhenMissingKey()
    {
        $order = $this->fixtures->get('order');
        $this->expectException(ResponseContainsErrorsException::class);
        $this->expectExceptionMessage(
            "Field ConfirmReturnInput.confirmation_key of required type String! was not provided."
        );
        $this->graphQlMutation(
            $this->getConfirmReturnRequest(
                '{order_id: "' . $this->idEncoder->encode((string)$order->getEntityId()) . '" }'
            )
        );
    }

    /**
     * Test confirm guest return request when RMA is disabled
     *
     * @return void
     * @throws LocalizedException|Exception
     */
    #[
        Config('sales/magento_rma/enabled', 0)
    ]
    public function testAttemptToConfirmReturnWhenRmaDisabled()
    {
        $order = $this->fixtures->get('order');
        $this->expectException(ResponseContainsErrorsException::class);
        $this->expectExceptionMessage("RMA is disabled");
        $this->graphQlMutation(
            $this->getConfirmReturnRequest(
                '{order_id: "' . $this->idEncoder->encode((string)$order->getEntityId()) . '",
                confirmation_key: "4f8d1e2a6c7e5b4f9a2d3e0f1c5a747d" }'
            )
        );
    }

    /**
     * Test confirm guest return request with invalid order status
     *
     * @param string $status
     * @return void
     * @throws LocalizedException
     * @dataProvider orderStatusProvider
     */
    #[
        Config('sales/magento_rma/enabled', 1)
    ]
    public function testAttemptToConfirmReturnWithSomeStatuses(string $status)
    {
        $order = $this->fixtures->get('order');
        $order->setStatus($status);
        $order->setState($status);

        $orderRepo = Bootstrap::getObjectManager()->get(OrderRepository::class);
        $orderRepo->save($order);

        $this->expectException(\Exception::class);
        $this->expectExceptionMessage("The order return could not be confirmed.");

        $this->graphQlMutation(
            $this->getConfirmReturnRequest(
                '{order_id: "' . $this->idEncoder->encode((string)$order->getEntityId()) . '",
                 confirmation_key: "4f8d1e2a6c7e5b4f9a2d3e0f1c5a747d" }'
            )
        );
    }

    /**
     * Test confirm guest return request with wrong confirmation key
     *
     * @return void
     * @throws LocalizedException
     */
    #[
        Config('sales/magento_rma/enabled', 1)
    ]
    public function testAttemptToConfirmReturnWithWrongConfirmationKey()
    {
        $order = $this->fixtures->get('order');
        $this->expectException(ResponseContainsErrorsException::class);
        $this->expectExceptionMessage("The order return could not be confirmed.");
        $this->graphQlMutation(
            $this->getConfirmReturnRequest(
                '{order_id: "' . $this->idEncoder->encode((string)$order->getEntityId()) . '",
                 confirmation_key: "4f8d1e2a6c7e5b4f9a2d3e0f1c5a747d" }'
            )
        );
    }

    /**
     * Test confirm guest return request with guest user
     *
     * @return void
     * @throws LocalizedException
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
    public function testAttemptToConfirmReturnGuestOrder()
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

        $response = $this->graphQlMutation(
            $this->getConfirmReturnRequest(
                '{
                order_id: "' . $this->idEncoder->encode((string)$order->getEntityId()) . '",
                confirmation_key: "' . $rma->getData('confirmation_key') . '"
                }'
            )
        );

        $this->assertNotNull($response['confirmReturn']['return']);
        $this->assertEqualsIgnoringCase(
            Status::STATE_PENDING,
            $response['confirmReturn']['return']['status']
        );
        $this->assertRmaItems($response['confirmReturn']['return']['items']);

        self::assertEquals(
            'John Doe',
            $response['confirmReturn']['return']['comments'][0]['author_name']
        );

        self::assertEquals(
            'Return comment',
            $response['confirmReturn']['return']['comments'][0]['text']
        );

        $this->assertEquals(
            'returnemail@magento.com',
            $response['confirmReturn']['return']['customer']['email']
        );
    }

    /**
     * To test confirm guest return request with invalid order status
     *
     * @return array[]
     */
    public static function orderStatusProvider(): array
    {
        return [
            'New status' => [
                Order::STATE_NEW
            ],
            'On Hold status' => [
                Order::STATE_HOLDED
            ],
            'Canceled status' => [
                Order::STATE_CANCELED
            ],
            'Closed status' => [
                Order::STATE_CLOSED
            ]
        ];
    }

    /**
     * To get confirm return order request
     *
     * @param string $input
     * @return string
     */
    private function getConfirmReturnRequest(string $input): string
    {
        return <<<MUTATION
mutation {
    confirmReturn(input: {$input}) {
        return {
            uid
            status
            customer{email}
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
                created_at
                author_name
                text
            }
        }
    }
}
MUTATION;
    }

    /**
     * To get guest return request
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
        created_at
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
