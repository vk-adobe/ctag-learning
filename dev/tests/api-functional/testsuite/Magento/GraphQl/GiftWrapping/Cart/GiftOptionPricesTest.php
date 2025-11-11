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

namespace Magento\GraphQl\GiftWrapping\Cart;

use Magento\Catalog\Test\Fixture\Product as ProductFixture;
use Magento\Customer\Test\Fixture\Customer as CustomerFixture;
use Magento\Framework\Exception\AuthenticationException;
use Magento\Framework\Exception\NoSuchEntityException;
use Magento\Framework\GraphQl\Query\Uid;
use Magento\Integration\Api\CustomerTokenServiceInterface;
use Magento\Quote\Api\CartRepositoryInterface;
use Magento\Quote\Model\Quote;
use Magento\Quote\Test\Fixture\AddProductToCart as AddProductToCartFixture;
use Magento\Quote\Test\Fixture\CustomerCart as CustomerCartFixture;
use Magento\Quote\Test\Fixture\QuoteIdMask as QuoteMaskFixture;
use Magento\TestFramework\Fixture\Config;
use Magento\TestFramework\Fixture\DataFixture;
use Magento\TestFramework\Fixture\DataFixtureStorage;
use Magento\TestFramework\Fixture\DataFixtureStorageManager;
use Magento\TestFramework\Helper\Bootstrap;
use Magento\TestFramework\TestCase\GraphQlAbstract;
use Magento\GiftWrapping\Test\Fixture\GiftWrapping;

/**
 * Test coverage for cart.prices.gift_options
 */
#[
    Config('sales/gift_options/wrapping_allow_order', 1),
    Config('sales/gift_options/wrapping_allow_items', 1),
    Config('sales/gift_options/allow_order', 1),
    Config('sales/gift_options/allow_items', 1),
    Config('sales/gift_options/allow_gift_receipt', 1),
    Config('sales/gift_options/printed_card_price', 10)
]
class GiftOptionPricesTest extends GraphQlAbstract
{
    /**
     * @var DataFixtureStorage
     */
    private $fixtures;

    /**
     * @var Uid
     */
    private $idEncoder;

    /**
     * @var CustomerTokenServiceInterface
     */
    private $customerTokenService;

    /**
     * @var CartRepositoryInterface
     */
    private $cartRepository;

    protected function setUp(): void
    {
        $this->fixtures = Bootstrap::getObjectManager()->get(DataFixtureStorageManager::class)->getStorage();
        $this->idEncoder = Bootstrap::getObjectManager()->get(Uid::class);
        $this->customerTokenService = Bootstrap::getObjectManager()->get(CustomerTokenServiceInterface::class);
        $this->cartRepository = Bootstrap::getObjectManager()->get(CartRepositoryInterface::class);
    }

    #[
        DataFixture(CustomerFixture::class, as: 'customer'),
        DataFixture(CustomerCartFixture::class, ['customer_id' => '$customer.id$'], as: 'cart'),
        DataFixture(ProductFixture::class, ['price' => 500, 'gift_wrapping_available' => 1], as: 'product'),
        DataFixture(
            AddProductToCartFixture::class,
            ['cart_id' => '$cart.id$', 'product_id' => '$product.id$']
        ),
        DataFixture(QuoteMaskFixture::class, ['cart_id' => '$cart.id$'], 'quoteIdMask'),
        DataFixture(GiftWrapping::class, as: 'wrapping'),
        Config('tax/classes/wrapping_tax_class', 2)
    ]
    public function testGiftOptionPricesIncludingTax(): void
    {
        $maskedQuoteId = $this->fixtures->get('quoteIdMask')->getMaskedId();
        $giftWrappingId = $this->idEncoder->encode($this->fixtures->get('wrapping')->getId());
        $customerAuthHeaders = $this->getCustomerAuthHeaders($this->fixtures->get('customer')->getEmail());

        // Update Gift options to cart items
        $this->graphQlMutation(
            $this->getUpdateCartItemsMutation(
                $maskedQuoteId,
                $giftWrappingId,
                $this->getCartItemId($this->fixtures->get('cart'))
            ),
            [],
            '',
            $customerAuthHeaders
        );

        // Update gift options to cart
        $this->graphQlMutation(
            $this->fetchSetGiftOptionsMutation($maskedQuoteId, $giftWrappingId),
            [],
            '',
            $customerAuthHeaders
        );

        //set shipping address to cart (save_in_address_book => true)
        $this->graphQlMutation(
            $this->fetchSetShippingAddressOnCartMutation($maskedQuoteId),
            [],
            '',
            $customerAuthHeaders
        );

        //set billing address to cart same as shipping
        $this->graphQlMutation(
            $this->getBillingAddressMutationSameAsShipping($maskedQuoteId),
            [],
            '',
            $customerAuthHeaders
        );

        // Cart query to check for Gift option prices
        $this->assertEquals(
            $this->getExpectedResponse(),
            $this->graphQlQuery(
                $this->getCartQueryWithPrices($maskedQuoteId),
                [],
                '',
                $customerAuthHeaders
            )
        );
    }

    /**
     * Get expected response for cart query
     *
     * @return array[]
     * @throws NoSuchEntityException
     */
    private function getExpectedResponse(): array
    {
        /** @var Quote $quote */
        $quote = $this->cartRepository->get($this->fixtures->get('cart')->getId());
        $shippingAddress = $quote->getShippingAddress();

        return [
            'cart' => [
                'prices' => [
                    'gift_options' => [
                        'gift_wrapping_for_items' => [
                            'currency' => 'USD',
                            'value' => $shippingAddress->getGwItemsPrice()
                        ],
                        'gift_wrapping_for_items_incl_tax' => [
                            'currency' => 'USD',
                            'value' => $shippingAddress->getGwItemsPriceInclTax()
                        ],
                        'gift_wrapping_for_order' => [
                            'currency' => 'USD',
                            'value' => $shippingAddress->getGwPrice()
                        ],
                        'gift_wrapping_for_order_incl_tax' => [
                            'currency' => 'USD',
                            'value' => $shippingAddress->getGwPriceInclTax()
                        ],
                        'printed_card' => [
                            'currency' => 'USD',
                            'value' => $shippingAddress->getGwCardPrice()
                        ],
                        'printed_card_incl_tax' => [
                            'currency' => 'USD',
                            'value' => $shippingAddress->getGwCardPriceInclTax()
                        ]
                    ]
                ]
            ]
        ];
    }

    /**
     * Get cart item ID
     *
     * @param Quote $quote
     * @return string
     */
    private function getCartItemId(Quote $quote): string
    {
        return ($item = current($quote->getAllVisibleItems())) ? $this->idEncoder->encode($item->getId()) : '';
    }

    /**
     * Get SetGiftOptionsOnCart mutation
     *
     * @param string $cartId
     * @param string $giftWrappingId
     * @return string
     */
    private function fetchSetGiftOptionsMutation(string $cartId, string $giftWrappingId): string
    {
        return <<<MUTATION
            mutation SetGiftOptionsOnCart {
                setGiftOptionsOnCart(
                    input: {
                        cart_id: "{$cartId}"
                        gift_message: { from: "Sender", message: "Test-Message", to: "Receiver" }
                        gift_receipt_included: true
                        gift_wrapping_id: "{$giftWrappingId}"
                        printed_card_included: true
                    }
                ) {
                    cart {
                        id
                    }
                }
            }
        MUTATION;
    }

    /**
     * Get UpdateCartItems mutation to set the gift options for cart item
     *
     * @param string $cartId
     * @param string $giftWrappingId
     * @param string $cartItemId
     * @return string
     */
    private function getUpdateCartItemsMutation(string $cartId, string $giftWrappingId, string $cartItemId): string
    {
        return <<<MUTATION
            mutation UpdateCartItems {
                updateCartItems(
                    input: {
                        cart_id: "{$cartId}"
                        cart_items: {
                            cart_item_uid: "{$cartItemId}"
                            gift_message: { from: "Sender", message: "Test-Message", to: "Receiver" }
                            gift_wrapping_id: "{$giftWrappingId}"
                            quantity: 1
                        }
                    }
                ) {
                    cart {
                        id
                    }
                }
            }
        MUTATION;
    }

    /**
     * Get cart query with prices.gift_options
     *
     * @param string $cartId
     * @return string
     */
    private function getCartQueryWithPrices(string $cartId): string
    {
        return <<<QUERY
            query Cart {
                cart(cart_id: "{$cartId}") {
                    prices {
                        gift_options {
                            gift_wrapping_for_items {
                                currency
                                value
                            }
                            gift_wrapping_for_items_incl_tax {
                                currency
                                value
                            }
                            gift_wrapping_for_order {
                                currency
                                value
                            }
                            gift_wrapping_for_order_incl_tax {
                                currency
                                value
                            }
                            printed_card {
                                currency
                                value
                            }
                            printed_card_incl_tax {
                                currency
                                value
                            }
                        }
                    }
                }
            }
        QUERY;
    }

    /**
     * Get Set shipping address on cart
     *
     * @param string $maskedQuoteId
     * @return string
     */
    private function fetchSetShippingAddressOnCartMutation(string $maskedQuoteId)
    {
        return <<<MUTATION
            mutation {
              setShippingAddressesOnCart(
                input: {
                  cart_id: "{$maskedQuoteId}"
                  shipping_addresses: [
                    {
                      address: {
                        firstname: "John"
                        lastname: "Doe"
                        company: "test"
                        street: ["test", "test"]
                        city: "New York"
                        region: "NY"
                        postcode: "10001"
                        country_code: "US"
                        telephone: "9999999999"
                        save_in_address_book: false
                      },
                    }
                  ]
                }
              ) {
                cart {
                  id
                }
              }
            }
        MUTATION;
    }

    /**
     * Returns GraphQl mutation for (setBillingAddressOnCart) with same_as_shipping: true
     *
     * @param string $maskedQuoteId
     * @return string
     */
    private function getBillingAddressMutationSameAsShipping(string $maskedQuoteId): string
    {
        return <<<MUTATION
            mutation {
              setBillingAddressOnCart(
                input: {
                  cart_id: "{$maskedQuoteId}",
                  billing_address: {
                    same_as_shipping: true
                  }
                }
              ) {
                cart {
                  id
                }
              }
            }
        MUTATION;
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
