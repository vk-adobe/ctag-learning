<?php
/**
 * Copyright © Magento, Inc. All rights reserved.
 * See COPYING.txt for license details.
 */
declare(strict_types=1);

namespace Magento\CatalogStaging\Model\ResourceModel\Product\Price;

use Magento\Catalog\Api\Data\SpecialPriceInterfaceFactory;
use Magento\Catalog\Api\ProductRepositoryInterface;
use Magento\Catalog\Model\Product\Price\Validation\Result as ValidationResult;
use Magento\Catalog\Model\ResourceModel\Product;
use Magento\Catalog\Observer\SwitchPriceAttributeScopeOnConfigChange;
use Magento\Catalog\Test\Fixture\Product as ProductFixture;
use Magento\CatalogStaging\Model\ProductStaging;
use Magento\Staging\Api\UpdateRepositoryInterface;
use Magento\Staging\Model\UpdateRepositoryCache;
use Magento\Staging\Model\VersionManager;
use Magento\Staging\Test\Fixture\Update as UpdateFixture;
use Magento\Store\Api\StoreRepositoryInterface;
use Magento\TestFramework\Fixture\DataFixture;
use Magento\TestFramework\Fixture\DataFixtureStorageManager;
use Magento\TestFramework\Helper\Bootstrap;

/**
 * @magentoAppArea webapi_rest
 * @magentoAppIsolation enabled
 * @magentoDataFixture Magento/Catalog/_files/category_product.php
 * @magentoDataFixture Magento/Catalog/_files/product_special_price.php
 * @magentoDataFixture Magento/Store/_files/second_website_with_store_group_and_store.php
 * @SuppressWarnings(PHPMD.CouplingBetweenObjects)
 */
class SpecialPriceTest extends \PHPUnit\Framework\TestCase
{
    /**
     * @var \Magento\TestFramework\ObjectManager
     */
    private $objectManager;

    /**
     * @var SpecialPrice
     */
    private $specialPrice;

    /**
     * @var SpecialPriceInterfaceFactory
     */
    private $specialPriceFactory;

    /**
     * @var ProductRepositoryInterface
     */
    private $productRepository;

    /**
     * @var StoreRepositoryInterface
     */

    private $storeRepository;

    /**
     * @var ProductStaging
     */
    private $productStaging;

    /**
     * @var VersionManager
     */
    private $versionManager;

    /**
     * @var int
     */
    private $currentVersionId;

    /**
     * @inheritdoc
     */
    protected function setUp(): void
    {
        $this->objectManager = \Magento\TestFramework\Helper\Bootstrap::getObjectManager();
        $this->specialPrice = $this->objectManager->create(SpecialPrice::class);
        $this->specialPriceFactory = $this->objectManager->create(SpecialPriceInterfaceFactory::class);
        $this->productRepository = $this->objectManager->create(ProductRepositoryInterface::class);
        $this->storeRepository = $this->objectManager->get(StoreRepositoryInterface::class);
        $this->productStaging = Bootstrap::getObjectManager()->create(ProductStaging::class);
        $this->versionManager = Bootstrap::getObjectManager()->get(VersionManager::class);
        $this->currentVersionId = $this->versionManager->getCurrentVersion()->getId();
        static::setSpecialAttributeScopeToWebsite();
    }

    /**
     * @inheritdoc
     */
    protected function tearDown(): void
    {
        $this->objectManager->get(UpdateRepositoryCache::class)->_resetState();
        $this->versionManager->setCurrentVersionId($this->currentVersionId);
        static::setSpecialAttributeScopeToWebsiteRollback();
        parent::tearDown();
    }

    /**
     * @dataProvider getDataProvider
     * @param string[] $skus
     * @param int $count
     * @return void
     */
    public function testGet(array $skus, int $count)
    {
        $pricesData = $this->specialPrice->get($skus);
        $this->assertCount($count, $pricesData);
    }

    /**
     * @return array
     */
    public function testUpdate(): array
    {
        $skus = ['simple', 'simple333'];
        $updateDatetime = new \DateTime();
        $priceFrom = $updateDatetime->modify('+10 days')
            ->format('Y-m-d H:i:s');
        $priceTo = $updateDatetime->modify('+2 days')
            ->format('Y-m-d H:i:s');

        $prices = [];
        foreach ($skus as $sku) {
            $prices[] = $this->specialPriceFactory->create()
                ->setSku($sku)
                ->setStoreId(0)
                ->setPrice(8)
                ->setPriceFrom($priceFrom)
                ->setPriceTo($priceTo);
        }
        $result = $this->specialPrice->update($prices);
        $this->assertTrue($result);
        $pricesData = $this->specialPrice->get($skus);
        $this->assertCount(4, $pricesData);

        return $skus;
    }

    /**
     * Test case when another scheduled update already exist for the same time
     *
     * @magentoAdminConfigFixture catalog/price/scope 1
     * @magentoConfigFixture current_store catalog/price/scope 1
     */
    public function testUpdateOverlap()
    {
        $productSku1 = 'simple';
        $productSku2 = 'simple333';
        $storeId1 = $this->storeRepository->get('default')->getId();
        $storeId2 = $this->storeRepository->get('fixture_second_store')->getId();
        $updateDatetime = new \DateTime();
        $priceFrom = $updateDatetime->modify('+10 days')
            ->format('Y-m-d H:i:s');
        $priceTo = $updateDatetime->modify('+2 days')
            ->format('Y-m-d H:i:s');
        $prices[] = $this->specialPriceFactory->create()
            ->setSku($productSku1)
            ->setStoreId($storeId1)
            ->setPrice(8)
            ->setPriceFrom($priceFrom)
            ->setPriceTo($priceTo);
        $pricesOverlap[] = $this->specialPriceFactory->create()
            ->setSku($productSku2)
            ->setStoreId($storeId1)
            ->setPrice(9)
            ->setPriceFrom($priceTo);
        $pricesOverlap[] = $this->specialPriceFactory->create()
            ->setSku($productSku2)
            ->setStoreId($storeId2)
            ->setPrice(9)
            ->setPriceFrom($priceTo);
        $result = $this->specialPrice->update($prices);
        $this->assertTrue($result);
        $pricesData = $this->specialPrice->get([$productSku1]);
        $this->assertCount(4, $pricesData);
        $result = $this->specialPrice->update($pricesOverlap);
        $this->assertTrue($result);
        $pricesData = $this->specialPrice->get([$productSku2]);
        $this->assertCount(2, $pricesData);
    }

    public function testConsequentUpdate(): void
    {
        $sku = 'simple';
        $priceFrom = (new \DateTime())->modify('+3 days');
        $priceTo = (new \DateTime())->modify('+6 days');
        $storeIds = [
            $this->storeRepository->get('default')->getId(),
            $this->storeRepository->get('fixture_second_store')->getId(),
        ];
        $prices = [];
        foreach ($storeIds as $storeId) {
            $prices[] = $this->specialPriceFactory->create()
                ->setSku($sku)
                ->setStoreId($storeId)
                ->setPrice(3)
                ->setPriceFrom($priceFrom->format('Y-m-d H:i:s'))
                ->setPriceTo($priceTo->format('Y-m-d H:i:s'));
        }
        $result = $this->specialPrice->update($prices);
        self::assertTrue($result);

        $updateRepository = $this->objectManager->get(UpdateRepositoryInterface::class);
        $update = $updateRepository->get($priceFrom->getTimestamp());
        self::assertNotEmpty($update->getId());
        $newEndTime = (clone $priceTo)->modify('-2 days');
        $update->setEndTime($newEndTime->format('Y-m-d H:i:s'));
        $updateRepository->save($update);

        $prices = [];
        foreach ($storeIds as $storeId) {
            $prices[] = $this->specialPriceFactory->create()
                ->setSku($sku)
                ->setStoreId($storeId)
                ->setPrice(3)
                ->setPriceFrom($newEndTime->format('Y-m-d H:i:s'))
                ->setPriceTo($priceTo->format('Y-m-d H:i:s'));
        }
        $this->specialPrice->update($prices);
        $validationResult = $this->objectManager->get(ValidationResult::class);
        $this->assertEmpty($validationResult->getFailedItems());
    }

    /**
     * @depends testUpdate
     * @param array $skus
     * @return void
     */
    public function testDelete(array $skus)
    {
        $pricesData = $this->specialPrice->get($skus);

        $prices = [];
        foreach ($pricesData as $priceData) {
            $prices[] = $this->specialPriceFactory->create()
                ->setSku($priceData['sku'])
                ->setStoreId($priceData['store_id'])
                ->setPrice($priceData['value'])
                ->setPriceFrom($priceData['price_from'])
                ->setPriceTo($priceData['price_to']);
        }
        $result = $this->specialPrice->delete($prices);
        $this->assertTrue($result);
        $pricesData = $this->specialPrice->get($skus);
        $this->assertEmpty($pricesData);

        /** @var \Magento\Catalog\Model\Product $product */
        $product = $this->productRepository->get('simple');
        $this->assertEmpty($product->getSpecialPrice());
    }

    /**
     * @return array
     */
    public static function getDataProvider(): array
    {
        return [
            [
                ['simple'],
                1,
            ],
            [
                ['simple333'],
                0,
            ],
            [
                ['simple', 'simple333'],
                1,
            ],
        ];
    }

    /**
     * Test case when create price updates for products within same date range
     */
    #[
        DataFixture(ProductFixture::class, as: 'product', count: 3),
        DataFixture(UpdateFixture::class, ['start_time' => '+3 days', 'end_time' => '+6 days'], 'update1'),
    ]
    public function testShouldCreateACampaignForPriceUpdatesWithinSameDateRangeThatDoNotHaveExistingUpdates()
    {
        $validationResult = $this->objectManager->get(ValidationResult::class);
        $updateRepository = $this->objectManager->get(UpdateRepositoryInterface::class);
        $productResource = $this->objectManager->get(Product::class);
        $fixtures = DataFixtureStorageManager::getStorage();
        $storeId1 = $this->storeRepository->get('default')->getId();
        $this->assertEmpty($validationResult->getFailedItems());
        $product1 = $this->productRepository->get($fixtures->get('product1')->getSku(), false, $storeId1, true);
        $product2 = $fixtures->get('product2');
        $product3 = $fixtures->get('product3');
        $product1Update = $fixtures->get('update1');
        $this->versionManager->setCurrentVersionId($product1Update->getId());
        $this->productStaging->schedule($product1, $product1Update->getId());
        $this->versionManager->setCurrentVersionId($this->currentVersionId);
        $price1 = $this->specialPriceFactory->create()
            ->setSku($product1->getSku())
            ->setStoreId($storeId1)
            ->setPrice(7)
            ->setPriceFrom($product1Update->getStartTime())
            ->setPriceTo($product1Update->getEndTime());
        $price2 = $this->specialPriceFactory->create()
            ->setSku($product2->getSku())
            ->setStoreId($storeId1)
            ->setPrice(8)
            ->setPriceFrom($product1Update->getStartTime())
            ->setPriceTo($product1Update->getEndTime());
        $price3 = $this->specialPriceFactory->create()
            ->setSku($product3->getSku())
            ->setStoreId($storeId1)
            ->setPrice(9)
            ->setPriceFrom($product1Update->getStartTime())
            ->setPriceTo($product1Update->getEndTime());

        $result = $this->specialPrice->update([$price1, $price2]);
        $this->assertTrue($result);
        $this->assertEmpty($validationResult->getFailedItems());
        $sku1Prices = $this->specialPrice->get([$product1->getSku()]);
        $this->assertCount(1, $sku1Prices);
        $update = $updateRepository->get(strtotime($sku1Prices[0]['price_from']));
        $this->assertEquals($product1Update->getId(), $update->getId());
        $this->assertNotEquals(1, $update->getIsCampaign());
        $sku2Prices = $this->specialPrice->get([$product2->getSku()]);
        $this->assertCount(1, $sku2Prices);

        $result = $this->specialPrice->update([$price3]);
        $this->assertTrue($result);
        $this->assertEmpty($validationResult->getFailedItems());
        $sku3Prices = $this->specialPrice->get([$product3->getSku()]);
        $this->assertCount(1, $sku3Prices);
        $update = $updateRepository->get(strtotime($sku3Prices[0]['price_from']));
        $this->assertEquals(1, $update->getIsCampaign());
        $select = $productResource->getConnection()
            ->select()
            ->from(
                $productResource->getEntityTable(),
                [$productResource->getEntityIdField(), 'updated_in']
            )
            ->where('created_in = ?', $update->getId());
        $select->setPart('disable_staging_preview', true);
        $this->assertEquals(
            [
                $product2->getId() => $update->getRollbackId(),
                $product3->getId() => $update->getRollbackId(),
            ],
            array_column(
                $productResource->getConnection()->fetchAll($select),
                'updated_in',
                $productResource->getEntityIdField()
            )
        );
    }

    public static function setSpecialAttributeScopeToWebsite(): void
    {
        $objectManager = \Magento\TestFramework\Helper\Bootstrap::getObjectManager();
        $eventObserver = $objectManager->create(\Magento\Framework\Event\Observer::class);
        $observer = $objectManager->get(SwitchPriceAttributeScopeOnConfigChange::class);
        $observer->execute($eventObserver);
    }

    public static function setSpecialAttributeScopeToWebsiteRollback(): void
    {
        $objectManager = \Magento\TestFramework\Helper\Bootstrap::getObjectManager();
        $eventObserver = $objectManager->create(\Magento\Framework\Event\Observer::class);
        $observer = $objectManager->get(SwitchPriceAttributeScopeOnConfigChange::class);
        $observer->execute($eventObserver);
    }
}
