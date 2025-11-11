<?php
/************************************************************************
 *
 * ADOBE CONFIDENTIAL
 * ___________________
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
 * ************************************************************************
 */
declare(strict_types=1);

namespace Magento\CatalogStaging\Test\Fixture;

/**
 * Data fixture for product update
 *
 * Example 1: Create a scheduled update for a product
 *
 * ```php
 *    #[
 *        DataFixture(ProductFixture::class, as: 'p1'),
 *        DataFixture(UpdateFixture::class, ['start_time' => '+1 day', 'end_time' => '+2 day'], as: 's1'),
 *        DataFixture(
 *            ProductUpdateFixture::class,
 *            ['update_id' => '$s1.id$', 'data' => ['sku' => '$p1.sku$', 'special_price' => 9]],
 *            as: 'sp1'
 *        ),
 *    ]
 * ```
 */
class ProductUpdate implements \Magento\TestFramework\Fixture\DataFixtureInterface
{
    public function __construct(
        private readonly \Magento\CatalogStaging\Api\ProductStagingInterface $productStaging,
        private readonly \Magento\Staging\Model\VersionManager $versionManager,
        private readonly \Magento\Catalog\Api\ProductRepositoryInterface $productRepository
    ) {
    }

    /**
     * {@inheritdoc}
     * @param array $data Parameters
     * <pre>
     *    $data = [
     *      'update_id' => (int) ID. Optional.
     *      'data'      => (array) Product data. Required. Format: \Magento\Catalog\Test\Fixture\Product::DEFAULT_DATA
     *    ]
     * </pre>
     * @see \Magento\Catalog\Test\Fixture\Product::DEFAULT_DATA
     */
    public function apply(array $data = []): ?\Magento\Framework\DataObject
    {
        $currentVersionId = $this->versionManager->getCurrentVersion()->getId();
        $product = isset($data['data']['id'])
            ? $this->productRepository->getById($data['data']['id'], forceReload: true)
            : $this->productRepository->get($data['data']['sku'], forceReload: true);
        $this->versionManager->setCurrentVersionId($data['update_id']);
        try {
            $product->addData($data['data']);
            $this->productStaging->schedule($product, $data['update_id']);
            return $this->productRepository->get($product->getSku(), forceReload: true);
        } finally {
            $this->versionManager->setCurrentVersionId($currentVersionId);
        }
    }
}
