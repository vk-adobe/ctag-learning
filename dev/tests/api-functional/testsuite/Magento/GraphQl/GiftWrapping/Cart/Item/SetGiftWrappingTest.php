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

namespace Magento\GraphQl\GiftWrapping\Cart\Item;

use Exception;
use Magento\Catalog\Test\Fixture\Product as ProductFixture;
use Magento\Checkout\Test\Fixture\SetGuestEmail as SetGuestEmailFixture;
use Magento\Downloadable\Test\Fixture\DownloadableProduct as DownloadableProductFixture;
use Magento\Framework\App\ResourceConnection;
use Magento\Framework\Exception\NoSuchEntityException;
use Magento\Framework\GraphQl\Query\Uid;
use Magento\GiftCard\Model\Catalog\Product\Type\Giftcard as GiftCardType;
use Magento\GiftCard\Test\Fixture\GiftCard;
use Magento\GiftCard\Test\Fixture\PhysicalGiftCard;
use Magento\GiftWrapping\Test\Fixture\GiftWrapping;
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
 * Test for getting gift wrapping with cart item query
 */
#[
    Config('sales/gift_options/wrapping_allow_order', 1),
    Config('sales/gift_options/wrapping_allow_items', 1)
]
class SetGiftWrappingTest extends GraphQlAbstract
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
     * @var Uid
     */
    private $idEncoder;

    /**
     * @inheritdoc
     */
    protected function setUp(): void
    {
        $this->fixtures = Bootstrap::getObjectManager()->get(DataFixtureStorageManager::class)->getStorage();
        $this->resourceConnection = Bootstrap::getObjectManager()->get(ResourceConnection::class);
        $this->quoteIdToMaskedQuoteId= Bootstrap::getObjectManager()->get(QuoteIdToMaskedQuoteIdInterface::class);
        $this->idEncoder = Bootstrap::getObjectManager()->get(Uid::class);
    }

    #[
        DataFixture(GiftWrapping::class, as: 'wrapping'),
        DataFixture(ProductFixture::class, ['type_id' => 'virtual'], as: 'product'),
        DataFixture(GuestCart::class, ['wrapping_id' => '$wrapping.id$'], as: 'quote'),
        DataFixture(SetGuestEmailFixture::class, ['cart_id' => '$quote.id$']),
        DataFixture(
            AddProductToCartFixture::class,
            [
                'cart_id' => '$quote.id$',
                'product_id' => '$product.id$'
            ]
        )
    ]
    public function testCartQueryWithVirtualItem(): void
    {
        $maskedQuoteId = $this->quoteIdToMaskedQuoteId->execute((int)$this->fixtures->get('quote')->getId());
        $this->updateGiftWrappingForCartItems($maskedQuoteId);

        self::assertEquals(
            [
                'cart' => [
                    'itemsV2' => [
                        'items' => [
                            '0' => []
                        ]
                    ]
                ]
            ],
            $this->graphQlQuery($this->getCartItemsGraphQlQuery($maskedQuoteId))
        );
    }

    #[
        DataFixture(GiftWrapping::class, as: 'wrapping'),
        DataFixture(DownloadableProductFixture::class, [
            'price' => 100,
            'type_id' => 'downloadable',
            'links_purchased_separately' => 0,
            'downloadable_product_links' => [
                [
                    'title' => 'Example 1',
                    'price' => 0.00,
                    'link_type' => 'url'
                ],
                [
                    'title' => 'Example 2',
                    'price' => 0.00,
                    'link_type' => 'url'
                ]
            ]
        ], as: 'product'),
        DataFixture(GuestCart::class, ['wrapping_id' => '$wrapping.id$'], as: 'quote'),
        DataFixture(SetGuestEmailFixture::class, ['cart_id' => '$quote.id$']),
        DataFixture(
            AddProductToCartFixture::class,
            [
                'cart_id' => '$quote.id$',
                'product_id' => '$product.id$'
            ]
        )
    ]
    public function testCartQueryWithDownloadableItem(): void
    {
        $maskedQuoteId = $this->quoteIdToMaskedQuoteId->execute((int)$this->fixtures->get('quote')->getId());
        $this->updateGiftWrappingForCartItems($maskedQuoteId);

        self::assertEquals(
            [
                'cart' => [
                    'itemsV2' => [
                        'items' => [
                            '0' => []
                        ]
                    ]
                ]
            ],
            $this->graphQlQuery($this->getCartItemsGraphQlQuery($maskedQuoteId))
        );
    }

    #[
        DataFixture(GiftWrapping::class, as: 'wrapping'),
        DataFixture(
            ProductFixture::class,
            ['type_id' => 'simple', 'weight' => 10, 'gift_wrapping_available' => 1],
            as: 'product'
        ),
        DataFixture(GuestCart::class, ['wrapping_id' => '$wrapping.id$'], as: 'quote'),
        DataFixture(SetGuestEmailFixture::class, ['cart_id' => '$quote.id$']),
        DataFixture(
            AddProductToCartFixture::class,
            [
                'cart_id' => '$quote.id$',
                'product_id' => '$product.id$'
            ]
        )
    ]
    public function testCartQueryWithSimpleItem(): void
    {
        $this->updateCartItemWithGiftWrapping();
    }

    #[
        DataFixture(GiftWrapping::class, as: 'wrapping'),
        DataFixture(
            GiftCard::class,
            [
                'open_amount_min' => 1,
                'open_amount_max' => 20,
                'gift_wrapping_available' => 1
            ],
            as: 'product'
        ),
        DataFixture(GuestCart::class, ['wrapping_id' => '$wrapping.id$'], as: 'quote'),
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
        )
    ]
    public function testCartQueryWithVirtualGiftCardItem(): void
    {
        $maskedQuoteId = $this->quoteIdToMaskedQuoteId->execute((int)$this->fixtures->get('quote')->getId());
        $this->updateGiftWrappingForCartItems($maskedQuoteId);
        self::assertEquals(
            [
                'cart' => [
                    'itemsV2' => [
                        'items' => [
                            '0' => [
                                'gift_wrapping' => null
                            ]
                        ]
                    ]
                ]
            ],
            $this->graphQlQuery($this->getCartItemsGraphQlQuery($maskedQuoteId))
        );
    }

    #[
        DataFixture(GiftWrapping::class, as: 'wrapping'),
        DataFixture(
            PhysicalGiftCard::class,
            [
                'open_amount_min' => 1,
                'open_amount_max' => 20,
                'gift_wrapping_available' => 1
            ],
            as: 'product'
        ),
        DataFixture(GuestCart::class, ['wrapping_id' => '$wrapping.id$'], as: 'quote'),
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
        )
    ]
    public function testCartQueryWithPhysicalGiftCardItem(): void
    {
        $this->updateCartItemWithGiftWrapping();
    }

    /**
     * Get cart items query with gift wrapping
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
                ... on GiftCardCartItem {
                  gift_wrapping {
                    uid
                    price {
                      value
                    }
                    design
                  }
                }
                ... on SimpleCartItem {
                  gift_wrapping {
                    uid
                    price {
                      value
                    }
                    design
                  }
                }
              }
            }
          }
        }
        QUERY;
    }

    /**
     * Update gift wrapping mutation
     *
     * @param array $giftData
     * @param string $maskedQuoteId
     * @param int $itemId
     * @return string
     */
    private function updateGiftWrappingMutation(array $giftData, string $maskedQuoteId, int $itemId): string
    {
        $customizableOptions = '[]';
        $uidMap = $this->getUidMap();

        if ($giftData['product_type'] === GiftCardType::TYPE_GIFTCARD) {
            // Convert JSON to GraphQL-compatible string
            $customizableOptions = preg_replace(
                '/"([^"]+)":/',
                '$1:',
                json_encode(
                    [
                        [
                            'uid' => $uidMap['Custom Giftcard Amount'],
                            'value_string' => "10"
                        ],
                        [
                            'uid' => $uidMap['Sender Name'],
                            'value_string' => "Sender"
                        ]
                    ]
                )
            );
        }

        return <<<MUTATION
            mutation {
              updateCartItems(
                input: {
                  cart_id: "$maskedQuoteId"
                  cart_items: [
                    {
                      cart_item_id: $itemId
                      gift_wrapping_id: "{$giftData['wrapping']}"
                      customizable_options: $customizableOptions
                      quantity: 1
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
     * Update gift wrapping for cart items
     *
     * @param string $maskedQuoteId
     * @return void
     * @throws Exception
     */
    private function updateGiftWrappingForCartItems(string $maskedQuoteId): void
    {
        $product = $this->fixtures->get('product');
        $this->graphQlMutation(
            $this->updateGiftWrappingMutation(
                [
                    'wrapping' => $this->idEncoder->encode($this->fixtures->get('wrapping')->getId()),
                    'product_type' => $product->getTypeId()
                ],
                $maskedQuoteId,
                $this->getItemId(
                    (int)$this->fixtures->get('quote')->getId(),
                    (int)$product->getId()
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

    /**
     * Get encoded gift card attributes
     *
     * @return string[]
     */
    private function getUidMap(): array
    {
        return [
            'Custom Giftcard Amount' => 'Z2lmdGNhcmQvY3VzdG9tX2dpZnRjYXJkX2Ftb3VudA==',
            'Sender Name' => 'Z2lmdGNhcmQvZ2lmdGNhcmRfc2VuZGVyX25hbWU=',
            'Sender Email' => 'Z2lmdGNhcmQvZ2lmdGNhcmRfc2VuZGVyX2VtYWls',
            'Recipient Name' => 'Z2lmdGNhcmQvZ2lmdGNhcmRfcmVjaXBpZW50X25hbWU=',
            'Recipient Email' => 'Z2lmdGNhcmQvZ2lmdGNhcmRfcmVjaXBpZW50X2VtYWls',
            'Message' => 'Z2lmdGNhcmQvZ2lmdGNhcmRfbWVzc2FnZQ=='
        ];
    }

    /**
     * Update Cart Item with gift wrapping - for simple and physical gift card
     *
     * @return void
     * @throws NoSuchEntityException
     */
    public function updateCartItemWithGiftWrapping(): void
    {
        $maskedQuoteId = $this->quoteIdToMaskedQuoteId->execute((int)$this->fixtures->get('quote')->getId());
        $this->updateGiftWrappingForCartItems($maskedQuoteId);

        self::assertEquals(
            [
                'cart' => [
                    'itemsV2' => [
                        'items' => [
                            '0' => [
                                'gift_wrapping' => [
                                    'uid' => $this->idEncoder->encode($this->fixtures->get('wrapping')->getId()),
                                    'price' => [
                                        'value' => 5
                                    ],
                                    'design' => 'Test Wrapping Design'
                                ]
                            ]
                        ]
                    ]
                ]
            ],
            $this->graphQlQuery($this->getCartItemsGraphQlQuery($maskedQuoteId))
        );
    }
}
