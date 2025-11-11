<?php
/**
 * ADOBE CONFIDENTIAL
 *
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

namespace Magento\GraphQl\CustomerCustomAttributes;

use Magento\Catalog\Test\Fixture\Product as ProductFixture;
use Magento\CustomerCustomAttributesGraphQl\Test\Fixture\SetAddress as AddressFixture;
use Magento\Checkout\Test\Fixture\SetDeliveryMethod as SetDeliveryMethodFixture;
use Magento\Checkout\Test\Fixture\SetGuestEmail as SetGuestEmailFixture;
use Magento\Checkout\Test\Fixture\SetPaymentMethod as SetPaymentMethodFixture;
use Magento\Customer\Test\Fixture\CustomerAttribute;
use Magento\Customer\Api\AddressMetadataInterface;
use Magento\Eav\Model\Entity\Attribute\Source\Table;
use Magento\Eav\Test\Fixture\AttributeOption as AttributeOptionFixture;
use Magento\Framework\Exception\LocalizedException;
use Magento\Indexer\Test\Fixture\Indexer;
use Magento\Quote\Test\Fixture\AddProductToCart as AddProductToCartFixture;
use Magento\Quote\Test\Fixture\GuestCart;
use Magento\Quote\Test\Fixture\QuoteIdMask;
use Magento\TestFramework\Fixture\DataFixture;
use Magento\TestFramework\Fixture\DataFixtureStorageManager;
use Magento\TestFramework\TestCase\GraphQlAbstract;

/**
 * Test for guestOrderByToken query
 */
class GuestOrderByTokenWithCustomAddressAttributesTest extends GraphQlAbstract
{
    /**
     * Test for guestOrderByToken with custom_attributesV2
     *
     * @return void
     * @throws LocalizedException
     */
    #[
        DataFixture(ProductFixture::class, as: 'product'),
        DataFixture(
            CustomerAttribute::class,
            [
                'entity_type_id' => AddressMetadataInterface::ATTRIBUTE_SET_ID_ADDRESS,
                'attribute_set_id' => AddressMetadataInterface::ATTRIBUTE_SET_ID_ADDRESS,
                'attribute_code' => 'simple_attribute',
                'attribute_group_id' => 1,
                'frontend_label' => 'Simple attribute'
            ],
            'simple_custom_attribute',
        ),
        DataFixture(
            CustomerAttribute::class,
            [
                'entity_type_id' => AddressMetadataInterface::ATTRIBUTE_SET_ID_ADDRESS,
                'attribute_set_id' => AddressMetadataInterface::ATTRIBUTE_SET_ID_ADDRESS,
                'attribute_code' => 'singleselect_attribute',
                'attribute_group_id' => 1,
                'frontend_input' => 'select',
                'frontend_label' => 'Single select attribute',
                'backend_type' => 'int',
                'source_model' => Table::class
            ],
            'select_custom_attribute'
        ),
        DataFixture(
            AttributeOptionFixture::class,
            [
                'entity_type' => AddressMetadataInterface::ATTRIBUTE_SET_ID_ADDRESS,
                'attribute_code' => 'singleselect_attribute',
                'label' => 'office',
                'sort_order' => 10
            ],
            'select_custom_attribute_option_1'
        ),
        DataFixture(
            AttributeOptionFixture::class,
            [
                'entity_type' => AddressMetadataInterface::ATTRIBUTE_SET_ID_ADDRESS,
                'attribute_code' => 'singleselect_attribute',
                'label' => 'residence',
                'is_default' => true,
                'sort_order' => 20
            ],
            'select_custom_attribute_option_2'
        ),
        DataFixture(
            CustomerAttribute::class,
            [
                'entity_type_id' => AddressMetadataInterface::ATTRIBUTE_SET_ID_ADDRESS,
                'attribute_set_id' => AddressMetadataInterface::ATTRIBUTE_SET_ID_ADDRESS,
                'attribute_code' => 'multiselect_attribute',
                'attribute_group_id' => 1,
                'frontend_input' => 'multiselect',
                'frontend_label' => 'Multi select attribute',
                'source_model' => Table::class
            ],
            'multiselect_custom_attribute'
        ),
        DataFixture(
            AttributeOptionFixture::class,
            [
                'entity_type' => AddressMetadataInterface::ATTRIBUTE_SET_ID_ADDRESS,
                'attribute_code' => 'multiselect_attribute',
                'label' => 'morning',
                'sort_order' => 30
            ],
            'multiselect_custom_attribute_option_1'
        ),
        DataFixture(
            AttributeOptionFixture::class,
            [
                'entity_type' => AddressMetadataInterface::ATTRIBUTE_SET_ID_ADDRESS,
                'attribute_code' => 'multiselect_attribute',
                'label' => 'afternoon',
                'sort_order' => 40,
            ],
            'multiselect_custom_attribute_option_2'
        ),
        DataFixture(
            AttributeOptionFixture::class,
            [
                'entity_type' => AddressMetadataInterface::ATTRIBUTE_SET_ID_ADDRESS,
                'attribute_code' => 'multiselect_attribute',
                'label' => 'evening',
                'sort_order' => 50,
            ],
            'multiselect_custom_attribute_option_3'
        ),
        DataFixture(Indexer::class, as: 'indexer'),
        DataFixture(GuestCart::class, as: 'cart'),
        DataFixture(SetGuestEmailFixture::class, ['cart_id' => '$cart.id$'], 'email'),
        DataFixture(AddProductToCartFixture::class, ['cart_id' => '$cart.id$', 'product_id' => '$product.id$']),
        DataFixture(
            AddressFixture::class,
            [
                'cart_id' => '$cart.id$',
                'use_for_shipping' => true,
                'custom_attribute' => [
                    [
                        'attribute_code' => 'simple_attribute',
                        'value' => 'test value',
                    ],
                    [
                        'attribute_code' => 'singleselect_attribute',
                        'value' => '$select_custom_attribute_option_2.value$',
                    ],
                    [
                        'attribute_code' => 'multiselect_attribute',
                        'value' => [
                            '$multiselect_custom_attribute_option_1.value$',
                            '$multiselect_custom_attribute_option_3.value$'
                        ],
                    ],
                ],
            ]
        ),
        DataFixture(SetDeliveryMethodFixture::class, ['cart_id' => '$cart.id$']),
        DataFixture(SetPaymentMethodFixture::class, ['cart_id' => '$cart.id$']),
        DataFixture(QuoteIdMask::class, ['cart_id' => '$cart.id$'], 'quoteIdMask'),
    ]
    public function testGuestOrderWithCustomAddressAttributes(): void
    {
        $maskedQuoteId = DataFixtureStorageManager::getStorage()->get('quoteIdMask')->getMaskedId();
        $placeOrderResponse = $this->placeOrder($maskedQuoteId);

        $query = strtr(
            $this->getQuery(),
            [
                '%token' => $placeOrderResponse['placeOrder']['orderV2']['token'],
            ]
        );
        $response = $this->graphQlQuery($query);
        $this->assertEquals(
            [
                'guestOrderByToken' => [
                    'number' => $placeOrderResponse['placeOrder']['orderV2']['number'],
                    'email' => $placeOrderResponse['placeOrder']['orderV2']['email'],
                    'shipping_address' => [
                        'firstname' => 'Betsy',
                        'custom_attributesV2' => [
                            0 => [
                                'code' => 'multiselect_attribute',
                                'selected_options' => [
                                    0 => [
                                        'label' => 'morning',
                                    ],
                                    1 => [
                                        'label' => 'evening'
                                    ]
                                ]
                            ],
                            1 => [
                                'code' => 'simple_attribute',
                                'value' => 'test value',
                            ],
                            2 => [
                                'code' => 'singleselect_attribute',
                                'selected_options' => [
                                    0 => [
                                        'label' => 'residence',
                                    ]
                                ]
                            ],

                        ]
                    ],
                    'billing_address' => [
                        'firstname' => 'Betsy',
                        'custom_attributesV2' => [
                            0 => [
                                'code' => 'multiselect_attribute',
                                'selected_options' => [
                                    0 => [
                                        'label' => 'morning',
                                    ],
                                    1 => [
                                        'label' => 'evening'
                                    ]
                                ]
                            ],
                            1 => [
                                'code' => 'simple_attribute',
                                'value' => 'test value',
                            ],
                            2 => [
                                'code' => 'singleselect_attribute',
                                'selected_options' => [
                                    0 => [
                                        'label' => 'residence',
                                    ]
                                ]
                            ],
                        ]
                    ]
                ]
            ],
            $response
        );
    }

    /**
     * Test for guestOrderByToken with custom_attributes values not set
     *
     * @return void
     * @throws LocalizedException
     */
    #[
        DataFixture(ProductFixture::class, as: 'product'),
        DataFixture(
            CustomerAttribute::class,
            [
                'entity_type_id' => AddressMetadataInterface::ATTRIBUTE_SET_ID_ADDRESS,
                'attribute_set_id' => AddressMetadataInterface::ATTRIBUTE_SET_ID_ADDRESS,
                'attribute_code' => 'simple_attribute',
                'attribute_group_id' => 1,
                'frontend_label' => 'Simple attribute'
            ],
            'simple_custom_attribute',
        ),
        DataFixture(
            CustomerAttribute::class,
            [
                'entity_type_id' => AddressMetadataInterface::ATTRIBUTE_SET_ID_ADDRESS,
                'attribute_set_id' => AddressMetadataInterface::ATTRIBUTE_SET_ID_ADDRESS,
                'attribute_code' => 'singleselect_attribute',
                'attribute_group_id' => 1,
                'frontend_input' => 'select',
                'frontend_label' => 'Single select attribute',
                'backend_type' => 'int',
                'source_model' => Table::class
            ],
            'select_custom_attribute'
        ),
        DataFixture(
            AttributeOptionFixture::class,
            [
                'entity_type' => AddressMetadataInterface::ATTRIBUTE_SET_ID_ADDRESS,
                'attribute_code' => 'singleselect_attribute',
                'label' => 'office',
                'sort_order' => 10
            ],
            'select_custom_attribute_option_1'
        ),
        DataFixture(
            AttributeOptionFixture::class,
            [
                'entity_type' => AddressMetadataInterface::ATTRIBUTE_SET_ID_ADDRESS,
                'attribute_code' => 'singleselect_attribute',
                'label' => 'residence',
                'sort_order' => 20
            ],
            'select_custom_attribute_option_2'
        ),
        DataFixture(
            CustomerAttribute::class,
            [
                'entity_type_id' => AddressMetadataInterface::ATTRIBUTE_SET_ID_ADDRESS,
                'attribute_set_id' => AddressMetadataInterface::ATTRIBUTE_SET_ID_ADDRESS,
                'attribute_code' => 'multiselect_attribute',
                'attribute_group_id' => 1,
                'frontend_input' => 'multiselect',
                'frontend_label' => 'Multi select attribute',
                'source_model' => Table::class
            ],
            'multiselect_custom_attribute'
        ),
        DataFixture(
            AttributeOptionFixture::class,
            [
                'entity_type' => AddressMetadataInterface::ATTRIBUTE_SET_ID_ADDRESS,
                'attribute_code' => 'multiselect_attribute',
                'label' => 'morning',
                'sort_order' => 30
            ],
            'multiselect_custom_attribute_option_1'
        ),
        DataFixture(
            AttributeOptionFixture::class,
            [
                'entity_type' => AddressMetadataInterface::ATTRIBUTE_SET_ID_ADDRESS,
                'attribute_code' => 'multiselect_attribute',
                'label' => 'afternoon',
                'sort_order' => 40,
            ],
            'multiselect_custom_attribute_option_2'
        ),
        DataFixture(
            AttributeOptionFixture::class,
            [
                'entity_type' => AddressMetadataInterface::ATTRIBUTE_SET_ID_ADDRESS,
                'attribute_code' => 'multiselect_attribute',
                'label' => 'evening',
                'sort_order' => 50,
            ],
            'multiselect_custom_attribute_option_3'
        ),
        DataFixture(Indexer::class, as: 'indexer'),
        DataFixture(GuestCart::class, as: 'cart'),
        DataFixture(SetGuestEmailFixture::class, ['cart_id' => '$cart.id$'], 'email'),
        DataFixture(AddProductToCartFixture::class, ['cart_id' => '$cart.id$', 'product_id' => '$product.id$']),
        DataFixture(
            AddressFixture::class,
            [
                'cart_id' => '$cart.id$',
                'use_for_shipping' => true,
                'custom_attribute' => [
                    [
                        'attribute_code' => 'simple_attribute',
                        'value' => '',
                    ],
                    [
                        'attribute_code' => 'singleselect_attribute',
                        'value' => '',
                    ],
                    [
                        'attribute_code' => 'multiselect_attribute',
                        'value' => [''],
                    ],
                ],
            ]
        ),
        DataFixture(SetDeliveryMethodFixture::class, ['cart_id' => '$cart.id$']),
        DataFixture(SetPaymentMethodFixture::class, ['cart_id' => '$cart.id$']),
        DataFixture(QuoteIdMask::class, ['cart_id' => '$cart.id$'], 'quoteIdMask'),
    ]
    public function testGuestOrderWithEmptyCustomAddressAttributes(): void
    {
        $maskedQuoteId = DataFixtureStorageManager::getStorage()->get('quoteIdMask')->getMaskedId();
        $placeOrderResponse = $this->placeOrder($maskedQuoteId);

        $query = strtr(
            $this->getQuery(),
            [
                '%token' => $placeOrderResponse['placeOrder']['orderV2']['token'],
            ]
        );
        $response = $this->graphQlQuery($query);
        $this->assertEquals(
            [
                'guestOrderByToken' => [
                    'number' => $placeOrderResponse['placeOrder']['orderV2']['number'],
                    'email' => $placeOrderResponse['placeOrder']['orderV2']['email'],
                    'shipping_address' => [
                        'firstname' => 'Betsy',
                        'custom_attributesV2' => [
                            0 => [
                                'code' => 'multiselect_attribute',
                                'selected_options' => [
                                    0 => [
                                        'label' => '',
                                    ]
                                ]
                            ],
                            1 => [
                                'code' => 'simple_attribute',
                                'value' => '',
                            ],
                            2 => [
                                'code' => 'singleselect_attribute',
                                'selected_options' => [
                                    0 => [
                                        'label' => '',
                                    ]
                                ]
                            ],

                        ]
                    ],
                    'billing_address' => [
                        'firstname' => 'Betsy',
                        'custom_attributesV2' => [
                            0 => [
                                'code' => 'multiselect_attribute',
                                'selected_options' => [
                                    0 => [
                                        'label' => '',
                                    ]
                                ]
                            ],
                            1 => [
                                'code' => 'simple_attribute',
                                'value' => '',
                            ],
                            2 => [
                                'code' => 'singleselect_attribute',
                                'selected_options' => [
                                    0 => [
                                        'label' => '',
                                    ]
                                ]
                            ],
                        ]
                    ]
                ]
            ],
            $response
        );
    }

    /**
     * Place order - guest cart
     *
     * @param string $maskedQuoteId
     * @return array
     * @throws \Exception
     */
    private function placeOrder(string $maskedQuoteId): array
    {
        $placeOrderQuery = strtr(
            $this->getPlaceOrderMutation(),
            [
                '%cart_id' => $maskedQuoteId
            ]
        );
        $placeOrderResponse = $this->graphQlMutation($placeOrderQuery);

        $this->assertNotEmpty($placeOrderResponse['placeOrder']['orderV2']['number']);
        $this->assertNotEmpty($placeOrderResponse['placeOrder']['orderV2']['token']);
        $this->assertNotEmpty($placeOrderResponse['placeOrder']['orderV2']['email']);
        $this->assertNotEmpty($placeOrderResponse['placeOrder']['orderV2']['billing_address']['firstname']);
        $this->assertNotEmpty($placeOrderResponse['placeOrder']['orderV2']['billing_address']['lastname']);

        return $placeOrderResponse;
    }

    /**
     * Returns placeOrder mutation query
     *
     * @return string
     */
    private function getPlaceOrderMutation(): string
    {
        return <<<QUERY
mutation {
  placeOrder(input: {
      cart_id: "%cart_id"
  }) {
    orderV2 {
      number
      email
      billing_address {
        firstname
        lastname
      }
      token
    }
  }
}
QUERY;
    }

    /**
     * Returns guestOrderByToken query
     *
     * @return string
     */
    private function getQuery(): string
    {
        return <<<QUERY
{
  guestOrderByToken(input: {
    token: "%token"
  }) {
    number
    email
    shipping_address {
      firstname
      custom_attributesV2 {
        code
        ... on AttributeValue {
          value
        }
        ... on AttributeSelectedOptions {
          selected_options {
            label
          }
        }
      }
    }
    billing_address {
      firstname
      custom_attributesV2 {
        code
        ... on AttributeValue {
          value
        }
        ... on AttributeSelectedOptions {
          selected_options {
            label
          }
        }
      }
    }
  }
}
QUERY;
    }
}
