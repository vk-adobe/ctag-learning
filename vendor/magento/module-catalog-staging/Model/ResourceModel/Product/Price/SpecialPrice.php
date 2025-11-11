<?php
/************************************************************************
 * Copyright 2017 Adobe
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
 ***********************************************************************/

namespace Magento\CatalogStaging\Model\ResourceModel\Product\Price;

use Magento\Catalog\Api\Data\SpecialPriceInterface;
use Magento\Catalog\Api\ProductAttributeRepositoryInterface;
use Magento\Catalog\Api\ProductRepositoryInterface;
use Magento\Catalog\Model\Product;
use Magento\Catalog\Model\Product\Price\Validation\Result as ValidationResult;
use Magento\Catalog\Model\ResourceModel\Attribute;
use Magento\CatalogStaging\Api\ProductStagingInterface;
use Magento\CatalogStaging\Model\Product\SpecialPricesCampaignManagement;
use Magento\CatalogStaging\Model\Product\UpdateScheduler;
use Magento\CatalogStaging\Model\ResourceModel\ProductUpdateRetriever;
use Magento\Framework\App\ObjectManager;
use Magento\Framework\EntityManager\MetadataPool;
use Magento\Framework\Exception\LocalizedException;
use Magento\Framework\Exception\NoSuchEntityException;
use Magento\Framework\Lock\LockManagerInterface;
use Magento\Staging\Api\Data\UpdateInterface;
use Magento\Staging\Api\Data\UpdateInterfaceFactory;
use Magento\Staging\Api\UpdateRepositoryInterface;
use Magento\Staging\Model\VersionManager;
use Magento\Store\Model\StoreManagerInterface;
use Psr\Log\LoggerInterface;

/**
 * Special price persistence.
 *
 * @SuppressWarnings(PHPMD.CouplingBetweenObjects)
 */
class SpecialPrice implements \Magento\Catalog\Api\SpecialPriceInterface
{
    private const CAMPAIGN_LOCK_PREFIX = 'special_prices_campaign_lock_';

    private const CAMPAIGN_LOCK_TIMEOUT = 60;

    /**
     * @var Attribute
     */
    private $attributeResource;

    /**
     * @var ValidationResult
     */
    private $validationResult;

    /**
     * @var ProductRepositoryInterface
     */
    private $productRepository;

    /**
     * @var ProductStagingInterface
     */
    private $productStaging;

    /**
     * @var UpdateInterfaceFactory
     */
    private $updateFactory;

    /**
     * @var UpdateRepositoryInterface
     */
    private $updateRepository;

    /**
     * @var VersionManager
     */
    private $versionManager;

    /**
     * @var ProductUpdateRetriever
     */
    private $productUpdateRetriever;

    /**
     * @var \Magento\Catalog\Model\ResourceModel\Eav\Attribute
     */
    private $specialPriceAttribute;

    /**
     * @var SpecialPricesCampaignManagement
     */
    private $specialPricesCampaignManagement;

    /**
     * @var LockManagerInterface
     */
    private $lockManager;

    /**
     * @var StoreManagerInterface
     */
    private $storeManager;

    /**
     * @var LoggerInterface
     */
    private $logger;

    /**
     * @var string
     */
    private $productLinkField;

    /**
     * @var int
     */
    private $itemsPerOperation = 500;

    /**
     * @param Attribute $attributeResource
     * @param ProductAttributeRepositoryInterface $attributeRepository
     * @param MetadataPool $metadataPool
     * @param ValidationResult $validationResult
     * @param UpdateScheduler $updateScheduler
     * @param ProductRepositoryInterface|null $productRepository
     * @param ProductStagingInterface|null $productStaging
     * @param UpdateInterfaceFactory|null $updateFactory
     * @param UpdateRepositoryInterface|null $updateRepository
     * @param VersionManager|null $versionManager
     * @param ProductUpdateRetriever|null $productUpdateRetriever
     * @param SpecialPricesCampaignManagement|null $specialPricesCampaignManagement
     * @param LockManagerInterface|null $lockManager
     * @param StoreManagerInterface|null $storeManager
     * @param LoggerInterface|null $logger
     * @throws NoSuchEntityException
     * @SuppressWarnings(PHPMD.UnusedFormalParameter)
     * @SuppressWarnings(PHPMD.ExcessiveParameterList)
     */
    public function __construct(
        Attribute $attributeResource,
        ProductAttributeRepositoryInterface $attributeRepository,
        MetadataPool $metadataPool,
        ValidationResult $validationResult,
        UpdateScheduler $updateScheduler,
        ?ProductRepositoryInterface $productRepository = null,
        ?ProductStagingInterface $productStaging = null,
        ?UpdateInterfaceFactory $updateFactory = null,
        ?UpdateRepositoryInterface $updateRepository = null,
        ?VersionManager $versionManager = null,
        ?ProductUpdateRetriever $productUpdateRetriever = null,
        ?SpecialPricesCampaignManagement $specialPricesCampaignManagement = null,
        ?LockManagerInterface $lockManager = null,
        ?StoreManagerInterface $storeManager = null,
        ?LoggerInterface $logger = null
    ) {
        $this->attributeResource = $attributeResource;
        $this->validationResult = $validationResult;

        $this->productRepository = $productRepository
            ?? ObjectManager::getInstance()->get(ProductRepositoryInterface::class);
        $this->productStaging = $productStaging
            ?? ObjectManager::getInstance()->get(ProductStagingInterface::class);
        $this->updateFactory = $updateFactory
            ?? ObjectManager::getInstance()->get(UpdateInterfaceFactory::class);
        $this->updateRepository = $updateRepository
            ?? ObjectManager::getInstance()->get(UpdateRepositoryInterface::class);
        $this->versionManager = $versionManager
            ?? ObjectManager::getInstance()->get(VersionManager::class);
        $this->productUpdateRetriever = $productUpdateRetriever
            ?? ObjectManager::getInstance()->get(ProductUpdateRetriever::class);
        $this->specialPricesCampaignManagement = $specialPricesCampaignManagement
            ?? ObjectManager::getInstance()->get(SpecialPricesCampaignManagement::class);
        $this->lockManager = $lockManager
            ?? ObjectManager::getInstance()->get(LockManagerInterface::class);
        $this->storeManager = $storeManager
            ?? ObjectManager::getInstance()->get(StoreManagerInterface::class);
        $this->logger = $logger
            ?? ObjectManager::getInstance()->get(LoggerInterface::class);

        $this->specialPriceAttribute = $attributeRepository->get('special_price');
        $this->productLinkField = $metadataPool->getMetadata(\Magento\Catalog\Api\Data\ProductInterface::class)
            ->getLinkField();
    }

    /**
     * @inheritdoc
     */
    public function get(array $skus)
    {
        $products = $this->getProductsWithDisabledPreview($skus);
        $populatedItems = $this->getSpecialPrices($products);

        return $populatedItems;
    }

    /**
     * @inheritdoc
     */
    public function update(array $prices)
    {
        foreach ($this->validationResult->getFailedRowIds() as $failedRowId) {
            unset($prices[$failedRowId]);
        }

        $skus = $this->retrievePricesSku($prices);
        $existingPrices = $this->get($skus);
        $prices = $this->formatPrices($prices, $existingPrices);
        $this->createProductUpdates(array_filter($prices, fn ($price) => !isset($price[$this->productLinkField])));
        $this->updateSpecialPrices(array_filter($prices, fn ($price) => isset($price[$this->productLinkField])));

        return true;
    }

    /**
     * Create new product updates.
     *
     * @param array $prices
     * @return void
     * @SuppressWarnings(PHPMD.CyclomaticComplexity)
     */
    private function createProductUpdates(array $prices): void
    {
        $connection = $this->attributeResource->getConnection();
        $campaigns = [];
        foreach ($prices as $key => $price) {
            if (!$price['price_from']) {
                $this->validationResult->addFailedItem(
                    $key,
                    __(
                        'Invalid attribute %fieldName = %fieldValue.',
                        ['fieldName' => '%fieldName', 'fieldValue' => '%fieldValue']
                    ),
                    ['fieldName' => 'Price From', 'fieldValue' => $price['price_from']]
                );
                continue;
            }
            $connection->beginTransaction();
            $lock = null;
            try {
                $period = strtotime($price['price_from'])
                    . '_'
                    . ($price['price_to'] ? strtotime($price['price_to']) : '');
                if (!isset($campaigns[$period])) {
                    if ($this->lockManager->lock(self::CAMPAIGN_LOCK_PREFIX . $period, self::CAMPAIGN_LOCK_TIMEOUT)) {
                        $lock = self::CAMPAIGN_LOCK_PREFIX . $period;
                        $campaigns[$period] = $this->specialPricesCampaignManagement->get(
                            $price['price_from'],
                            $price['price_to']
                        );
                        if ($campaigns[$period] === null) {
                            $campaigns[$period] = $this->specialPricesCampaignManagement->create(
                                $price['price_from'],
                                $price['price_to']
                            );
                        } else {
                            $this->lockManager->unlock(self::CAMPAIGN_LOCK_PREFIX . $period);
                            $lock = null;
                        }
                    } else {
                        throw new LocalizedException(
                            __('Something went wrong. Please try again.')
                        );
                    }
                }
                $product = $this->productRepository->get($price['sku'], true, $price['store_id']);
                $product->setSpecialPrice($price['price']);
                $this->createProductUpdate($campaigns[$period], $product);
                $connection->commit();
            } catch (\Exception $e) {
                $connection->rollBack();
                if (!$e instanceof LocalizedException || $e->getPrevious() instanceof \Zend_Db_Adapter_Exception) {
                    $this->logger->critical($e);
                }
                unset($price[$this->productLinkField]);
                $this->validationResult->addFailedItem(
                    $key,
                    $e->getMessage(),
                    $price
                );
            } finally {
                isset($lock) && $this->lockManager->unlock($lock);
            }
        }
    }

    /**
     * Save special prices.
     *
     * @param array $prices
     * @return void
     */
    private function updateSpecialPrices(array $prices): void
    {
        $connection = $this->attributeResource->getConnection();
        $connection->beginTransaction();
        try {
            $formattedPrices = array_map(
                fn (array $price) => [
                    'attribute_id' => $this->specialPriceAttribute->getAttributeId(),
                    'store_id' => $price['store_id'],
                    $this->productLinkField => $price[$this->productLinkField],
                    'value' => $price['price']
                ],
                $prices
            );
            foreach (array_chunk($formattedPrices, $this->itemsPerOperation) as $bunch) {
                $connection->insertOnDuplicate($this->specialPriceAttribute->getBackendTable(), $bunch, ['value']);
            }
            $connection->commit();
        } catch (\Exception $e) {
            $this->logger->critical($e);
            $connection->rollBack();
            foreach ($prices as $key => $price) {
                unset($price[$this->productLinkField]);
                $this->validationResult->addFailedItem(
                    $key,
                    __('Could not save Prices.'),
                    $price
                );
            }
        }
    }

    /**
     * Return format price objects into array and resolves product link IDs.
     *
     * @param array $prices
     * @param array $existingPrices
     * @return array
     * @throws \Zend_Db_Select_Exception
     */
    private function formatPrices(array $prices, array $existingPrices): array
    {
        $result = [];
        foreach ($prices as $price) {
            $item = [
                'price' => $price->getPrice(),
                'sku' => $price->getSku(),
                'store_id' => $price->getStoreId(),
                'price_from' => $price->getPriceFrom() ?: null,
                'price_to' => $price->getPriceTo() ?: null,
                $this->productLinkField => null,
            ];
            $existingPrice = $this->findEqualPrice($price, $existingPrices);
            if ($existingPrice) {
                $item[$this->productLinkField] = $existingPrice[$this->productLinkField];
            } else {
                $linkId = $this->productUpdateRetriever->retrieveLinkId(
                    $item['sku'],
                    $item['price_from'],
                    $item['price_to']
                );
                if ($linkId) {
                    $item[$this->productLinkField] = $linkId;
                }
            }
            $result[] = $item;
        }
        return $result;
    }

    /**
     * @inheritdoc
     */
    public function delete(array $prices)
    {
        $skus = $this->retrievePricesSku($prices);
        $products = $this->getProductsWithDisabledPreview($skus);
        $existingPrices = $this->getSpecialPrices($products);
        $idsToDelete = [];
        $storeProductIds = [];
        foreach ($prices as $key => $price) {
            if (!$price->getPriceFrom()) {
                $this->validationResult->addFailedItem(
                    $key,
                    __(
                        'Invalid attribute %fieldName = %fieldValue.',
                        ['fieldName' => '%fieldName', 'fieldValue' => '%fieldValue']
                    ),
                    ['fieldName' => 'Price From', 'fieldValue' => $price->getPriceFrom()]
                );
                continue;
            }

            $existingPrice = $this->findEqualPrice($price, $existingPrices);
            if ($existingPrice && $price->getPrice() == $existingPrice['value']) {
                $storeProductIds[$price->getStoreId()][] = $existingPrice[$this->productLinkField];
                $idsToDelete[] = $existingPrice[$this->productLinkField];
                continue;
            }

            $this->validationResult->addFailedItem(
                $key,
                __('The requested price is not found.'),
                [
                    'price' => $price->getPrice(),
                    'sku' => $price->getSku(),
                    'store_id' => $price->getStoreId(),
                    'price_from' => $price->getPriceFrom(),
                    'price_to' => $price->getPriceTo(),
                ]
            );
        }

        $connection = $this->attributeResource->getConnection();
        $connection->beginTransaction();
        try {
            foreach ($storeProductIds as $storeId => $ids) {
                foreach (array_chunk($ids, $this->itemsPerOperation) as $bunch) {
                    $connection->delete(
                        $this->specialPriceAttribute->getBackendTable(),
                        [
                            'attribute_id = ?' => $this->specialPriceAttribute->getAttributeId(),
                            $this->productLinkField . ' IN (?)' => $bunch,
                            'store_id = ?' => $storeId
                        ]
                    );
                }

            }

            $this->unscheduleProductsUpdate(array_filter($products, function (array $product) use ($idsToDelete) {
                return in_array($product[$this->productLinkField], $idsToDelete);
            }));
            $connection->commit();
        } catch (\Exception $e) {
            $connection->rollBack();
            throw new \Magento\Framework\Exception\CouldNotDeleteException(
                __('Could not delete Prices'),
                $e
            );
        }

        return true;
    }

    /**
     * Get link field.
     *
     * @return string
     */
    public function getEntityLinkField()
    {
        return $this->productLinkField;
    }

    /**
     * Get special prices data.
     *
     * @param array $products
     * @return array
     */
    private function getSpecialPrices(array $products): array
    {
        $products = array_column($products, null, $this->productLinkField);
        $select = $this->attributeResource->getConnection()
            ->select()
            ->from($this->specialPriceAttribute->getBackendTable())
            ->where($this->productLinkField . ' IN (?)', array_keys($products))
            ->where('attribute_id = ?', $this->specialPriceAttribute->getAttributeId());
        $items = $this->attributeResource->getConnection()->fetchAll($select);

        $populatedItems = [];
        foreach ($items as $item) {
            $entityLinkValue = $item[$this->productLinkField];
            $product = $products[$entityLinkValue];
            $populatedItems[] = [
                $this->productLinkField => (int) $entityLinkValue,
                'value' => (float) $item['value'],
                'store_id' => (int) $item['store_id'],
                'sku' => $product['sku'],
                'price_from' => date('Y-m-d H:i:s', $product['created_in']),
                'price_to' => date('Y-m-d H:i:s', $product['updated_in']),
            ];
        }

        return $populatedItems;
    }

    /**
     * Create new product update.
     *
     * @param UpdateInterface $update
     * @param Product $product
     * @return Product
     */
    private function createProductUpdate(UpdateInterface $update, Product $product): Product
    {
        $currentVersionId = $this->versionManager->getCurrentVersion()->getId();
        $currentStoreId = $this->storeManager->getStore()->getId();
        $this->versionManager->setCurrentVersionId($update->getId());
        $this->storeManager->setCurrentStore($product->getStoreId());
        try {
            $this->productStaging->schedule($product, $update->getId());
            return $product;
        } finally {
            $this->versionManager->setCurrentVersionId($currentVersionId);
            $this->storeManager->setCurrentStore($currentStoreId);
        }
    }

    /**
     * Unschedule scheduled products.
     *
     * @param array $products
     */
    private function unscheduleProductsUpdate(array $products): void
    {
        $currentVersionId = $this->versionManager->getCurrentVersion()->getId();
        foreach ($products as $productData) {
            $productVersion = $productData['created_in'];
            if ($productVersion <= $currentVersionId) {
                continue;
            }

            $this->versionManager->setCurrentVersionId($productVersion);
            /** @var \Magento\Catalog\Model\Product $product */
            $product = $this->productRepository->get($productData['sku'], false, null, true);
            //for ensure that correct product update will be unscheduled
            $product->setData($this->productLinkField, $productData[$this->productLinkField]);
            $this->productStaging->unschedule($product, $productVersion);
        }
        $this->versionManager->setCurrentVersionId($currentVersionId);
    }

    /**
     * Get products with disabled staging preview.
     *
     * @param string[] $skus
     * @return array
     */
    public function getProductsWithDisabledPreview(array $skus)
    {
        return $this->attributeResource->getConnection()->fetchAll(
            $this->attributeResource->getConnection()
                ->select()
                ->from(
                    $this->attributeResource->getTable('catalog_product_entity'),
                    [$this->productLinkField, 'sku', 'created_in', 'updated_in', 'entity_id']
                )
                ->where('sku IN (?)', $skus)
                ->where('created_in')
                ->setPart('disable_staging_preview', true)
        );
    }

    /**
     * Retrieve sku from prices.
     *
     * @param SpecialPriceInterface[] $prices
     * @return array
     */
    private function retrievePricesSku(array $prices): array
    {
        return array_unique(
            array_map(function (SpecialPriceInterface $price) {
                return $price->getSku();
            }, $prices)
        );
    }

    /**
     * Find equal price from list of existing prices.
     *
     * @param SpecialPriceInterface $price
     * @param array $existingPrices
     * @return array|null
     */
    private function findEqualPrice(SpecialPriceInterface $price, array $existingPrices): ?array
    {
        foreach ($existingPrices as $existingPrice) {
            if ($this->priceSelectionsAreEqual($price, $existingPrice)) {
                return $existingPrice;
            }
        }

        return null;
    }

    /**
     * Check that prices are equal.
     *
     * @param SpecialPriceInterface $price
     * @param array $existingPrice
     * @return bool
     */
    private function priceSelectionsAreEqual(SpecialPriceInterface $price, array $existingPrice): bool
    {
        $priceFrom = $price->getPriceFrom() ? strtotime($price->getPriceFrom()) : VersionManager::MIN_VERSION;
        $priceTo = $price->getPriceTo() ? strtotime($price->getPriceTo()) : VersionManager::MAX_VERSION;
        return $price->getSku() === $existingPrice['sku']
            && $price->getStoreId() == $existingPrice['store_id']
            && $priceFrom === strtotime($existingPrice['price_from'])
            && $priceTo === strtotime($existingPrice['price_to']);
    }
}
