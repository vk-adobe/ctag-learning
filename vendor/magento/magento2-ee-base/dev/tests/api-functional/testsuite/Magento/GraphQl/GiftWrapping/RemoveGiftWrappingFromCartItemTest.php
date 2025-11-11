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

namespace Magento\GraphQl\GiftWrapping;

use Exception;
use Magento\Catalog\Test\Fixture\Product as ProductFixture;
use Magento\Checkout\Test\Fixture\SetGuestEmail as SetGuestEmailFixture;
use Magento\Framework\App\ResourceConnection;
use Magento\Framework\GraphQl\Query\Uid;
use Magento\GiftWrapping\Test\Fixture\GiftWrapping;
use Magento\Indexer\Test\Fixture\Indexer;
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
 * Test for retrieving gift wrapping with the cart item query after the removal of gift wrapping
 */
#[
    Config('sales/gift_options/wrapping_allow_order', 1),
    Config('sales/gift_options/wrapping_allow_items', 1)
]
class RemoveGiftWrappingFromCartItemTest extends GraphQlAbstract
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

    /**
     * @throws Exception
     */
    #[
        DataFixture(
            ProductFixture::class,
            ['type_id' => 'simple', 'weight' => 10, 'gift_wrapping_available' => 1],
            as: 'product'
        ),
        DataFixture(Indexer::class, as: 'indexer'),
        DataFixture(GiftWrapping::class, as: 'wrapping'),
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
        $quote = $this->fixtures->get('quote');
        $product = $this->fixtures->get('product');
        $maskedQuoteId = $this->quoteIdToMaskedQuoteId->execute((int)$quote->getId());

        // add gift wrapping on cart item
        $this->graphQlMutation(
            $this->updateGiftWrappingMutation(
                $this->idEncoder->encode($this->fixtures->get('wrapping')->getId()),
                $maskedQuoteId,
                $this->getItemId((int)$quote->getId(), (int)$product->getId())
            )
        );

        // remove gift wrapping on cart item
        $this->graphQlMutation(
            $this->updateGiftWrappingMutation(
                null,
                $maskedQuoteId,
                $this->getItemId((int)$quote->getId(), (int)$product->getId())
            )
        );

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
     * @param string|null $giftWrapping
     * @param string $maskedQuoteId
     * @param int|null $itemId
     * @return string
     */
    private function updateGiftWrappingMutation(?string $giftWrapping, string $maskedQuoteId, ?int $itemId): string
    {
        return <<<MUTATION
            mutation {
              updateCartItems(
                input: {
                  cart_id: "$maskedQuoteId"
                  cart_items: [
                    {
                      cart_item_id: $itemId
                      gift_wrapping_id: "{$giftWrapping}"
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
     * Get item id from quote_id and product_id
     *
     * @param int $cartId
     * @param int $productId
     * @return int|null
     */
    private function getItemId(int $cartId, int $productId): ?int
    {
        $connection = $this->resourceConnection->getConnection();

        return (int)$connection->fetchOne(
            $connection->select()
                ->from($this->resourceConnection->getTableName('quote_item'))
                ->reset('columns')
                ->columns('item_id')
                ->where('quote_id = ?', $cartId)
                ->where('product_id = ?', $productId)
        ) ?: null;
    }
}
