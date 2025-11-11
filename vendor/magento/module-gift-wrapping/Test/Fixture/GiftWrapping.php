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

namespace Magento\GiftWrapping\Test\Fixture;

use Exception;
use Magento\Framework\DataObject;
use Magento\Framework\Exception\LocalizedException;
use Magento\GiftWrapping\Model\WrappingFactory as GiftWrappingFactory;
use Magento\GiftWrapping\Model\ResourceModel\Wrapping as GiftWrappingResource;
use Magento\Store\Model\Store;
use Magento\TestFramework\Fixture\Api\DataMerger;
use Magento\TestFramework\Fixture\RevertibleDataFixtureInterface;

/**
 * Data fixture for creating a gift wrapping
 */
class GiftWrapping implements RevertibleDataFixtureInterface
{
    private const DEFAULT_DATA = [
        'design' => 'Test Wrapping Design',
        'status' => 1,
        'base_price' => 5.00,
        'image' => 'default_image.png',
        'store_id' => Store::DEFAULT_STORE_ID,
    ];

    /**
     * GiftWrapping constructor
     *
     * @param GiftWrappingFactory $giftWrappingFactory
     * @param GiftWrappingResource $giftWrappingResource
     * @param DataMerger $dataMerger
     */
    public function __construct(
        private readonly GiftWrappingFactory $giftWrappingFactory,
        private readonly GiftWrappingResource $giftWrappingResource,
        private readonly DataMerger $dataMerger
    ) {
    }

    /**
     * Apply the fixture
     *
     * @param array $data
     * @return DataObject|null
     * @throws LocalizedException
     */
    public function apply(array $data = []): ?DataObject
    {
        $giftWrapping = $this->giftWrappingFactory->create();
        $data = $this->dataMerger->merge(self::DEFAULT_DATA, $data);

        $giftWrapping->setDesign($data['design'])
            ->setStatus($data['status'])
            ->setBasePrice($data['base_price'])
            ->setImage($data['image'])
            ->setStoreId($data['store_id']);

        $this->giftWrappingResource->save($giftWrapping);

        return $giftWrapping;
    }

    /**
     * Revert the fixture
     *
     * @param DataObject $data
     * @throws Exception
     */
    public function revert(DataObject $data): void
    {
        $model = $this->giftWrappingFactory->create();
        $this->giftWrappingResource->load($model, $data->getId());
        if ($model->getId()) {
            $this->giftWrappingResource->delete($model);
        }
    }
}
