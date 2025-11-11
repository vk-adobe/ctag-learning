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

namespace Magento\GraphQl\GiftWrapping\Cart\Item;

use Magento\Catalog\Test\Fixture\Product as ProductFixture;
use Magento\Customer\Test\Fixture\Customer as CustomerFixture;
use Magento\Framework\Api\SearchCriteriaBuilder;
use Magento\Framework\Exception\AuthenticationException;
use Magento\Framework\Exception\NoSuchEntityException;
use Magento\Framework\GraphQl\Query\Uid;
use Magento\GiftWrapping\Api\Data\WrappingInterface;
use Magento\GiftWrapping\Api\WrappingRepositoryInterface;
use Magento\GiftWrapping\Test\Fixture\GiftWrapping;
use Magento\Integration\Api\CustomerTokenServiceInterface;
use Magento\Quote\Test\Fixture\AddProductToCart as AddProductToCartFixture;
use Magento\Quote\Test\Fixture\CustomerCart as CustomerCartFixture;
use Magento\Quote\Test\Fixture\QuoteIdMask as QuoteMaskFixture;
use Magento\Store\Model\Store;
use Magento\Store\Model\StoreManagerInterface;
use Magento\TestFramework\Fixture\Config;
use Magento\TestFramework\Fixture\DataFixture;
use Magento\TestFramework\Fixture\DataFixtureStorage;
use Magento\TestFramework\Fixture\DataFixtureStorageManager;
use Magento\TestFramework\Helper\Bootstrap;
use Magento\TestFramework\TestCase\GraphQlAbstract;

#[
    Config('sales/gift_options/wrapping_allow_order', 1),
    Config('sales/gift_options/wrapping_allow_items', 1),
    Config('sales/gift_options/allow_order', 1),
    Config('sales/gift_options/allow_items', 1),
    Config('sales/gift_options/allow_gift_receipt', 1),
    Config('sales/gift_options/printed_card_price', 10)
]
class AvailableGiftWrappingTest extends GraphQlAbstract
{
    private const ENABLE_STATUS = 1;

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
     * @var StoreManagerInterface
     */
    private $storeManager;

    /**
     * @var WrappingRepositoryInterface
     */
    private $wrappingRepository;

    /**
     * @var SearchCriteriaBuilder
     */
    private $criteriaBuilder;

    protected function setUp(): void
    {
        $this->fixtures = Bootstrap::getObjectManager()->get(DataFixtureStorageManager::class)->getStorage();
        $this->idEncoder = Bootstrap::getObjectManager()->get(Uid::class);
        $this->customerTokenService = Bootstrap::getObjectManager()->get(CustomerTokenServiceInterface::class);
        $this->storeManager = Bootstrap::getObjectManager()->get(StoreManagerInterface::class);
        $this->wrappingRepository = Bootstrap::getObjectManager()->get(WrappingRepositoryInterface::class);
        $this->criteriaBuilder = Bootstrap::getObjectManager()->get(SearchCriteriaBuilder::class);
    }

    #[
        DataFixture(CustomerFixture::class, as: 'customer'),
        DataFixture(CustomerCartFixture::class, ['customer_id' => '$customer.id$'], as: 'cart'),
        DataFixture(ProductFixture::class, ['gift_wrapping_available' => 1], as: 'product'),
        DataFixture(
            AddProductToCartFixture::class,
            ['cart_id' => '$cart.id$', 'product_id' => '$product.id$']
        ),
        DataFixture(QuoteMaskFixture::class, ['cart_id' => '$cart.id$'], 'quoteIdMask'),
        DataFixture(GiftWrapping::class, as: 'wrapping'),
        DataFixture(GiftWrapping::class, as: 'wrapping2'),
        DataFixture(GiftWrapping::class, as: 'wrapping3'),
        Config('sales/gift_options/wrapping_allow_items', 0)
    ]
    public function testAvailableGiftWrappingsForCartItem(): void
    {
        $this->assertEquals(
            $this->getExpectedResponse(),
            $this->graphQlQuery(
                $this->getCartQuery($this->fixtures->get('quoteIdMask')->getMaskedId()),
                [],
                '',
                $this->getCustomerAuthHeaders($this->fixtures->get('customer')->getEmail())
            )
        );
    }

    #[
        DataFixture(CustomerFixture::class, as: 'customer'),
        DataFixture(CustomerCartFixture::class, ['customer_id' => '$customer.id$'], as: 'cart'),
        DataFixture(ProductFixture::class, ['gift_wrapping_available' => 2], as: 'product'),
        DataFixture(
            AddProductToCartFixture::class,
            ['cart_id' => '$cart.id$', 'product_id' => '$product.id$']
        ),
        DataFixture(QuoteMaskFixture::class, ['cart_id' => '$cart.id$'], 'quoteIdMask'),
        DataFixture(GiftWrapping::class, as: 'wrapping'),
        DataFixture(GiftWrapping::class, as: 'wrapping2'),
        DataFixture(GiftWrapping::class, as: 'wrapping3'),
        Config('sales/gift_options/wrapping_allow_items', 0)
    ]
    public function testAvailableGiftWrappingsForCartItemWhenConfigDisabled(): void
    {
        $this->assertEquals(
            [
                'cart' => [
                    'itemsV2' => [
                        'items' => [
                            0 => [
                                'available_gift_wrapping' => []
                            ]
                        ]
                    ]
                ]
            ],
            $this->graphQlQuery(
                $this->getCartQuery($this->fixtures->get('quoteIdMask')->getMaskedId()),
                [],
                '',
                $this->getCustomerAuthHeaders($this->fixtures->get('customer')->getEmail())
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
        $wrappingData = [];
        $store = $this->storeManager->getStore();
        $wrappingItems = $this->wrappingRepository->getList(
            $this->criteriaBuilder
                ->addFilter(WrappingInterface::STATUS, self::ENABLE_STATUS)
                ->addFilter(Store::STORE_ID, $store->getStoreId())
                ->addFilter(WrappingInterface::WEBSITE_IDS, [$store->getWebsiteId()], 'in')
                ->create()
        )->getItems();

        foreach ($wrappingItems as $item) {
            $wrappingData[] = [
                'uid' => $item->getWrappingId() ?
                    $this->idEncoder->encode((string) $item->getWrappingId()) :
                    '',
                'price' => [
                    'value' => $item->getBasePrice() ?? ''
                ],
                'design' => $item->getDesign() ?? ''
            ];
        }

        return [
            'cart' => [
                'itemsV2' => [
                    'items' => [
                        0 => [
                            'available_gift_wrapping' => $wrappingData
                        ]
                    ]
                ]
            ]
        ];
    }

    /**
     * Get cart query with for items.available_gift_wrapping
     *
     * @param string $cartId
     * @return string
     */
    private function getCartQuery(string $cartId): string
    {
        return <<<QUERY
            query Cart {
                cart(cart_id: "{$cartId}") {
                    itemsV2 {
                        items {
                            ... on SimpleCartItem {
                                available_gift_wrapping {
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
     * Return customer auth headers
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
