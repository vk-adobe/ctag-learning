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

namespace Magento\GraphQl\GiftCard;

use Exception;
use Magento\Checkout\Test\Fixture\SetGuestEmail as SetGuestEmailFixture;
use Magento\Framework\App\ResourceConnection;
use Magento\GiftCard\Test\Fixture\GiftCard;
use Magento\GiftCard\Test\Fixture\PhysicalGiftCard;
use Magento\GiftMessage\Test\Fixture\GiftMessage;
use Magento\Quote\Model\QuoteIdToMaskedQuoteIdInterface;
use Magento\Quote\Test\Fixture\AddProductToCart as AddProductToCartFixture;
use Magento\Quote\Test\Fixture\GuestCart;
use Magento\TestFramework\Fixture\Config;
use Magento\TestFramework\Fixture\DataFixture;
use Magento\TestFramework\Fixture\DataFixtureStorage;
use Magento\TestFramework\Fixture\DataFixtureStorageManager;
use Magento\TestFramework\Helper\Bootstrap;
use Magento\TestFramework\TestCase\GraphQlAbstract;

/**
 * Test to retrieve the gift message for a gift card item using a cart item query
 */
class CartItemWithGiftMessageForGiftCardTest extends GraphQlAbstract
{
    /**
     * @var DataFixtureStorage
     */
    private $fixtures;

    /**
     * @var ResourceConnection
     */
    private $resourceConnection;

    /**
     * @var QuoteIdToMaskedQuoteIdInterface
     */
    private $quoteIdToMaskedQuoteId;

    /**
     * @inheritdoc
     */
    protected function setUp(): void
    {
        $this->fixtures = Bootstrap::getObjectManager()->get(DataFixtureStorageManager::class)->getStorage();
        $this->resourceConnection = Bootstrap::getObjectManager()->get(ResourceConnection::class);
        $this->quoteIdToMaskedQuoteId= Bootstrap::getObjectManager()->get(QuoteIdToMaskedQuoteIdInterface::class);
    }

    #[
        DataFixture(GiftMessage::class, as: 'message'),
        DataFixture(
            GiftCard::class,
            [
                'open_amount_min' => 1,
                'open_amount_max' => 20,
                'gift_message_available' => 1
            ],
            as: 'product'
        ),
        DataFixture(GuestCart::class, ['message_id' => '$message.id$'], as: 'quote'),
        DataFixture(SetGuestEmailFixture::class, ['cart_id' => '$quote.id$']),
        DataFixture(
            AddProductToCartFixture::class,
            [
                'cart_id' => '$quote.id$',
                'product_id' => '$product.id$',
                'buy_request' => [
                    'custom_giftcard_amount' => 10,
                    'giftcard_sender_name' => 'Sender',
                    'giftcard_sender_email' => 'sender@email.com',
                    'giftcard_recipient_name' => 'Recipient',
                    'giftcard_recipient_email' => 'recipient@email.com',
                    'giftcard_message' => 'Message'
                ]
            ]
        ),
        Config('sales/gift_options/allow_order', 1),
        Config('sales/gift_options/allow_items', 1)
    ]
    public function testCartQueryWithVirtualGiftCardItem(): void
    {
        $maskedQuoteId = $this->quoteIdToMaskedQuoteId->execute((int)$this->fixtures->get('quote')->getId());
        $this->updateGiftMessageForCartItems($maskedQuoteId);
        self::assertEquals(
            [
                'cart' => [
                    'itemsV2' => [
                        'items' => [
                            '0' => [
                                'product' => [
                                    'gift_message_available' => false
                                ],
                                'gift_message' => null
                            ]
                        ]
                    ]
                ]
            ],
            $this->graphQlQuery($this->getCartItemsGraphQlQuery($maskedQuoteId))
        );
    }

    #[
        DataFixture(GiftMessage::class, as: 'message'),
        DataFixture(
            PhysicalGiftCard::class,
            [
                'open_amount_min' => 1,
                'open_amount_max' => 20,
                'gift_message_available' => 1
            ],
            as: 'product'
        ),
        DataFixture(GuestCart::class, ['message_id' => '$message.id$'], as: 'quote'),
        DataFixture(SetGuestEmailFixture::class, ['cart_id' => '$quote.id$']),
        DataFixture(
            AddProductToCartFixture::class,
            [
                'cart_id' => '$quote.id$',
                'product_id' => '$product.id$',
                'buy_request' => [
                    'custom_giftcard_amount' => 10,
                    'giftcard_sender_name' => 'Sender',
                    'giftcard_recipient_name' => 'Recipient',
                    'giftcard_message' => 'Message'
                ]
            ]
        ),
        Config('sales/gift_options/allow_order', 1),
        Config('sales/gift_options/allow_items', 1)
    ]
    public function testCartQueryWithPhysicalGiftCardItem(): void
    {
        $maskedQuoteId = $this->quoteIdToMaskedQuoteId->execute((int)$this->fixtures->get('quote')->getId());
        $this->updateGiftMessageForCartItems($maskedQuoteId);

        self::assertEquals(
            [
                'cart' => [
                    'itemsV2' => [
                        'items' => [
                            '0' => [
                                'product' => [
                                    'gift_message_available' => true
                                ],
                                'gift_message' => [
                                    'from' => 'Romeo',
                                    'to' => 'Mercutio',
                                    'message' => 'Fixture Test message.'
                                ]
                            ]
                        ]
                    ]
                ]
            ],
            $this->graphQlQuery($this->getCartItemsGraphQlQuery($maskedQuoteId))
        );
    }

    /**
     * Get cart items query with gift message
     *
     * @param string $maskedQuoteId
     * @return string
     */
    private function getCartItemsGraphQlQuery(string $maskedQuoteId): string
    {
        return <<<QUERY
        {
          cart(cart_id: "$maskedQuoteId") {
            itemsV2 {
              items {
                product {
                  gift_message_available
                }
                ... on GiftCardCartItem {
                  gift_message {
                    from
                    to
                    message
                  }
                }
                ... on SimpleCartItem {
                  gift_message {
                    from
                    to
                    message
                  }
                }
              }
            }
          }
        }
        QUERY;
    }

    /**
     * Update gift message mutation
     *
     * @param array $giftData
     * @param string $maskedQuoteId
     * @param int $itemId
     * @return string
     */
    private function updateGiftMessageMutation(array $giftData, string $maskedQuoteId, int $itemId): string
    {
        return <<<MUTATION
            mutation {
              updateCartItems(
                input: {
                  cart_id: "$maskedQuoteId",
                  cart_items: [
                    {
                      cart_item_id: $itemId
                      gift_message: {
                        to: "{$giftData['message_to']}"
                        from: "{$giftData['message_from']}"
                        message: "{$giftData['message']}"
                      }
                      quantity: 2
                    }
                  ]
                }
              ) {
                cart {
                  items {
                    id
                  }
                }
              }
            }
        MUTATION;
    }

    /**
     * Update gift message for cart items
     *
     * @param string $maskedQuoteId
     * @return void
     * @throws Exception
     */
    private function updateGiftMessageForCartItems(string $maskedQuoteId): void
    {
        $giftMessage = $this->fixtures->get('message');

        $this->graphQlMutation(
            $this->updateGiftMessageMutation(
                [
                    'message_to' => $giftMessage->getRecipient(),
                    'message_from' => $giftMessage->getSender(),
                    'message' => $giftMessage->getMessage(),
                ],
                $maskedQuoteId,
                $this->getItemId(
                    (int)$this->fixtures->get('quote')->getId(),
                    (int)$this->fixtures->get('product')->getId()
                )
            )
        );
    }

    /**
     * Get item id from quote_id and product_id
     *
     * @param int $cartId
     * @param int $productId
     * @return int
     */
    private function getItemId(int $cartId, int $productId): int
    {
        $connection = $this->resourceConnection->getConnection();
        return (int)$connection->fetchOne(
            $connection->select()
                ->from($this->resourceConnection->getTableName('quote_item'))
                ->reset('columns')
                ->columns('item_id')
                ->where('quote_id = ?', $cartId)
                ->where('product_id = ?', $productId)
        );
    }
}
