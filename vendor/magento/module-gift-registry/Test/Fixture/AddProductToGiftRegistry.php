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

namespace Magento\GiftRegistry\Test\Fixture;

use Magento\Framework\DataObject;
use Magento\Framework\DataObjectFactory;
use Magento\GiftRegistry\Model\EntityFactory;
use Magento\TestFramework\Fixture\DataFixtureInterface;

/**
 * Fixture to add a product to a gift registry.
 *
 * Example 1: Add a product to a gift registry
 *
 *  ```php
 *     #[
 *         DataFixture(ProductFixture::class, as: 'p1'),
 *         DataFixture(CustomerFixture::class, as: 'c1'),
 *         DataFixture(GiftRegistryFixture::class,
 *             ['customer_id' => '$c1.id$', 'website_id' => '$c1.website_id$'],
 *             as: 'gr'
 *         ),
 *         DataFixture(AddProductToGiftRegistryFixture::class,
 *             ['gift_registry_id' => '$gr.id$', 'product_id' => '$p1.id$', 'qty' => 2],
 *             as: 'gri'
 *         ),
 *     ]
 *  ```
 */
class AddProductToGiftRegistry implements DataFixtureInterface
{
    private const DEFAULT_DATA = [
        'gift_registry_id' => null,
        'product_id' => null,
        'qty' => 1,
        'buy_request' => null,
    ];

    /**
     * @param EntityFactory $giftRegistryEntityFactory
     * @param DataObjectFactory $dataObjectFactory
     */
    public function __construct(
        private readonly EntityFactory $giftRegistryEntityFactory,
        private readonly DataObjectFactory $dataObjectFactory
    ) {
    }

    /**
     * {@inheritdoc}
     * @param array $data Parameters
     * <pre>
     *    $data = [
     *      'gift_registry_id'  => (int) Gift Registry ID. Required.
     *      'product_id'        => (int) Product ID. Required.
     *      'qty'               => (int) Quantity. Optional. Default: 1.
     *      'buy_request'       => (array|DataObject) advanced product configuration
     *    ]
     * </pre>
     */
    public function apply(array $data = []): ?DataObject
    {
        $data += self::DEFAULT_DATA;
        $giftRegistryEntity = $this->giftRegistryEntityFactory->create()->load($data['gift_registry_id']);
        $buyRequest = $data['buy_request'] instanceof DataObject
            ? $data['buy_request'] :
            $this->dataObjectFactory->create(['data' => $data['buy_request'] ?? ['qty' => $data['qty']]]);
        return $giftRegistryEntity->addItem($data['product_id'], $buyRequest);
    }
}
