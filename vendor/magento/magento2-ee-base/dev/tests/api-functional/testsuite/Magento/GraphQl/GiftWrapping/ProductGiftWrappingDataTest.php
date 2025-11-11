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
use Magento\Catalog\Api\Data\ProductInterface;
use Magento\Catalog\Api\ProductRepositoryInterface;
use Magento\Catalog\Test\Fixture\Product as ProductFixture;
use Magento\Indexer\Test\Fixture\Indexer;
use Magento\TestFramework\Fixture\DataFixture;
use Magento\TestFramework\Fixture\DataFixtureStorage;
use Magento\TestFramework\Fixture\DataFixtureStorageManager;
use Magento\TestFramework\Helper\Bootstrap;
use Magento\TestFramework\TestCase\GraphQlAbstract;
use Magento\TestFramework\Fixture\Config;

class ProductGiftWrappingDataTest extends GraphQlAbstract
{
    /**
     * @var DataFixtureStorage
     */
    private $fixtures;

    /**
     * @var ProductRepositoryInterface
     */
    private $productRepository;

    /**
     * @inheritdoc
     */
    protected function setUp(): void
    {
        $this->fixtures = Bootstrap::getObjectManager()->get(DataFixtureStorageManager::class)->getStorage();
        $this->productRepository = Bootstrap::getObjectManager()->get(ProductRepositoryInterface::class);
    }

    /**
     * @throws Exception
     * @dataProvider giftWrappingDataProvider
     */
    #[
        DataFixture(ProductFixture::class, as: 'product'),
        DataFixture(Indexer::class, as: 'indexer'),
        Config('sales/gift_options/wrapping_allow_items', 1),
    ]
    public function testProductGiftWrappingData(int $isAvailable, float $price): void
    {
        /** @var ProductInterface $product */
        $product = $this->fixtures->get('product');
        $product->setData('gift_wrapping_available', $isAvailable);
        $product->setData('gift_wrapping_price', $price);

        $this->productRepository->save($product);

        self::assertEquals(
            [
                'products' => [
                    'items' => [
                        [
                            'sku' => $product->getSku(),
                            'gift_wrapping_available' => (bool)$isAvailable,
                            'gift_wrapping_price' => [
                                'value' => $price,
                                'currency' => 'USD'
                            ]
                        ]
                    ]
                ]
            ],
            $this->graphQlQuery($this->getQuery($product->getSku()))
        );
    }

    /**
     * Get giftWrapping Data provider
     *
     * @return array[]
     */
    public static function giftWrappingDataProvider(): array
    {
        return [
            [
                'is_available' => 1,
                'price' => 10
            ],
            [
                'is_available' => 0,
                'price' => 0
            ],
            [
                'is_available' => 2,
                'price' => 20
            ]
        ];
    }

    /**
     * Get products query with gift wrapping data
     *
     * @param string $sku
     * @return string
     */
    private function getQuery(string $sku): string
    {
        return <<<QUERY
            query Products {
                products(filter: { sku: { eq: "{$sku}" } }) {
                    items {
                        sku
                        gift_wrapping_available
                        gift_wrapping_price {
                            value
                            currency
                        }
                    }
                }
            }
        QUERY;
    }
}
