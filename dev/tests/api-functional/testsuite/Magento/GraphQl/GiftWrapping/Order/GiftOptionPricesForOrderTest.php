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

namespace Magento\GraphQl\GiftWrapping\Order;

use Magento\Catalog\Test\Fixture\Product as ProductFixture;
use Magento\Customer\Test\Fixture\Customer as CustomerFixture;
use Magento\Framework\App\ResourceConnection;
use Magento\Framework\Exception\AuthenticationException;
use Magento\Framework\GraphQl\Exception\GraphQlInputException;
use Magento\Framework\GraphQl\Query\Uid;
use Magento\Integration\Api\CustomerTokenServiceInterface;
use Magento\Quote\Model\Quote;
use Magento\Quote\Test\Fixture\AddProductToCart as AddProductToCartFixture;
use Magento\Quote\Test\Fixture\CustomerCart as CustomerCartFixture;
use Magento\Quote\Test\Fixture\QuoteIdMask as QuoteMaskFixture;
use Magento\Sales\Api\OrderRepositoryInterface;
use Magento\TestFramework\Fixture\Config;
use Magento\TestFramework\Fixture\DataFixture;
use Magento\TestFramework\Fixture\DataFixtureStorage;
use Magento\TestFramework\Fixture\DataFixtureStorageManager;
use Magento\TestFramework\Helper\Bootstrap;
use Magento\TestFramework\TestCase\GraphQlAbstract;
use Magento\GiftWrapping\Test\Fixture\GiftWrapping;

/**
 * Test coverage for orders.items.total.gift_options
 */
#[
    Config('sales/gift_options/wrapping_allow_order', 1),
    Config('sales/gift_options/wrapping_allow_items', 1),
    Config('sales/gift_options/allow_order', 1),
    Config('sales/gift_options/allow_items', 1),
    Config('sales/gift_options/allow_gift_receipt', 1),
    Config('sales/gift_options/printed_card_price', 10)
]
class GiftOptionPricesForOrderTest extends GraphQlAbstract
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
     * @var ResourceConnection
     */
    private $resourceConnection;

    /**
     * @var OrderRepositoryInterface
     */
    private $orderRepository;

    protected function setUp(): void
    {
        $this->fixtures = Bootstrap::getObjectManager()->get(DataFixtureStorageManager::class)->getStorage();
        $this->idEncoder = Bootstrap::getObjectManager()->get(Uid::class);
        $this->customerTokenService = Bootstrap::getObjectManager()->get(CustomerTokenServiceInterface::class);
        $this->resourceConnection = Bootstrap::getObjectManager()->get(ResourceConnection::class);
        $this->orderRepository = Bootstrap::getObjectManager()->get(OrderRepositoryInterface::class);
    }

    #[
        DataFixture(CustomerFixture::class, as: 'customer'),
        DataFixture(CustomerCartFixture::class, ['customer_id' => '$customer.id$'], as: 'cart'),
        DataFixture(ProductFixture::class, ['price' => 500], as: 'product'),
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

        // set shipping method on cart
        $this->graphQlMutation($this->getShippingMethodMutation($maskedQuoteId), [], '', $customerAuthHeaders);

        //set payment method on cart
        $this->graphQlMutation($this->getPaymentMethodMutation($maskedQuoteId), [], '', $customerAuthHeaders);

        //place order
        $orderResponse = $this->graphQlMutation(
            $this->getPlaceOrderMutation($maskedQuoteId),
            [],
            '',
            $customerAuthHeaders
        );

        $this->assertEquals(
            $this->getExpectedResponse($orderResponse['placeOrder']['orderV2']['id']),
            $this->graphQlQuery($this->getOrderQueryWithPrices(), [], '', $customerAuthHeaders)
        );

        //Revert order as it is created through mutations and not fixtures
        $this->revertOrder($orderResponse['placeOrder']['orderV2']['number']);
    }

    /**
     * Delete Orders from sales_order and sales_order_grid table
     *
     * @param string $orderNumber
     * @return void
     */
    private function revertOrder(string $orderNumber): void
    {
        $connection = $this->resourceConnection->getConnection();
        $connection->delete(
            $this->resourceConnection->getTableName('sales_order'),
            ['increment_id = ?' => $orderNumber]
        );
        $connection->delete(
            $this->resourceConnection->getTableName('sales_order_grid'),
            ['increment_id = ?' => $orderNumber]
        );
    }

    /**
     * Get set shipping method on cart mutation
     *
     * @param string $maskedQuoteId
     * @return string
     */
    private function getShippingMethodMutation(string $maskedQuoteId): string
    {
        return <<<MUTATION
            mutation {
              setShippingMethodsOnCart(
                input: {
                  cart_id: "{$maskedQuoteId}",
                  shipping_methods: [
                    {
                      carrier_code: "flatrate"
                      method_code: "flatrate"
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
     * Get set payment method on cart mutation
     *
     * @param string $maskedQuoteId
     * @return string
     */
    private function getPaymentMethodMutation(string $maskedQuoteId): string
    {
        return <<<MUTATION
            mutation {
              setPaymentMethodOnCart(input: {
                  cart_id: "{$maskedQuoteId}"
                  payment_method: {
                      code: "checkmo"
                  }
              }) {
                cart {
                  selected_payment_method {
                    code
                    title
                  }
                }
              }
            }
        MUTATION;
    }

    /**
     * Get place order mutation with orderV2 data
     *
     * @param string $maskedQuoteId
     * @return string
     */
    private function getPlaceOrderMutation(string $maskedQuoteId): string
    {
        return <<<MUTATION
            mutation {
              placeOrder(input: {cart_id: "{$maskedQuoteId}"}) {
                orderV2 {
                    id
                    number
                }
              }
            }
        MUTATION;
    }

    /**
     * Get expected response for cart query
     *
     * @param string $orderId
     * @return array[]
     * @throws GraphQlInputException
     */
    private function getExpectedResponse(string $orderId): array
    {
        $order = $this->orderRepository->get($this->idEncoder->decode($orderId));

        return [
            'customer' => [
                'orders' => [
                    'items' => [
                        [
                            'total' => [
                                'gift_options' => [
                                    'gift_wrapping_for_items' => [
                                        'currency' => 'USD',
                                        'value' => $order->getGwItemsPrice()
                                    ],
                                    'gift_wrapping_for_items_incl_tax' => [
                                        'currency' => 'USD',
                                        'value' => $order->getGwItemsPriceInclTax()
                                    ],
                                    'gift_wrapping_for_order' => [
                                        'currency' => 'USD',
                                        'value' => $order->getGwPrice()
                                    ],
                                    'gift_wrapping_for_order_incl_tax' => [
                                        'currency' => 'USD',
                                        'value' => $order->getGwPriceInclTax()
                                    ],
                                    'printed_card' => [
                                        'currency' => 'USD',
                                        'value' => $order->getGwCardPrice()
                                    ],
                                    'printed_card_incl_tax' => [
                                        'currency' => 'USD',
                                        'value' => $order->getGwCardPriceInclTax()
                                    ]
                                ]
                            ]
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
     * Get order query with orders.items.total.gift_options
     *
     * @return string
     */
    private function getOrderQueryWithPrices(): string
    {
        return <<<QUERY
            query {
              customer {
                orders {
                  items {
                    total {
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
    private function fetchSetShippingAddressOnCartMutation(string $maskedQuoteId): string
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
