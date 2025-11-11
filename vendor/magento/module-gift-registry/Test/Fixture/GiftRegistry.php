<?php
/************************************************************************
 *
 * ADOBE CONFIDENTIAL
 * ___________________
 *
 * Copyright 2023 Adobe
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
use Magento\GiftRegistry\Model\EntityFactory;
use Magento\GiftRegistry\Model\ResourceModel\Entity as ResourceModel;
use Magento\TestFramework\Fixture\Api\DataMerger;
use Magento\TestFramework\Fixture\Api\ServiceFactory;
use Magento\TestFramework\Fixture\Data\ProcessorInterface;
use Magento\TestFramework\Fixture\RevertibleDataFixtureInterface;

/**
 * Fixture to create a gift registry.
 *
 * Example 1: Create a gift registry
 *
 *  ```php
 *     #[
 *         DataFixture(CustomerFixture::class, as: 'c1'),
 *         DataFixture(GiftRegistryFixture::class,
 *             ['customer_id' => '$c1.id$', 'website_id' => '$c1.website_id$'],
 *             as: 'gr'
 *         )
 *     ]
 *  ```
 */
class GiftRegistry implements RevertibleDataFixtureInterface
{
    private const DEFAULT_DATA = [
        'entity_id' => null,
        'type_id' => 1,
        'customer_id' => null,
        'website_id' => null,
        'is_public' => 0,
        'url_key' => 'url%uniqid%key',
        'title' => 'GiftRegistry%uniqid%',
        'message' => 'message',
        'shipping_address' => [
            'street' => 'some street'
        ],
        'custom_values' => null,
        'is_active' => true,
        'created_at' => null
    ];

    /**
     * @var ServiceFactory
     */
    private ServiceFactory $serviceFactory;

    /**
     * @var ProcessorInterface
     */
    private ProcessorInterface $dataProcessor;

    /**
     * @var DataMerger
     */
    private DataMerger $dataMerger;

    /**
     * @var ResourceModel
     */
    private ResourceModel $registryResource;

    public function __construct(
        ServiceFactory     $serviceFactory,
        ProcessorInterface $dataProcessor,
        DataMerger         $dataMerger,
        ResourceModel      $registryResource
    ) {
        $this->serviceFactory = $serviceFactory;
        $this->dataProcessor = $dataProcessor;
        $this->dataMerger = $dataMerger;
        $this->registryResource = $registryResource;
    }

    public function apply(array $data = []): ?DataObject
    {
        $giftRegistryService = $this->serviceFactory->create(EntityFactory::class, 'create');

        /** @var \Magento\GiftRegistry\Model\Entity $entity */
        $entity = $giftRegistryService->execute([]);
        $data = $this->prepareData($data);
        $entity->addData(array_merge(['is_add_action' => true], $data));
        $entity->save();

        return $entity;
    }

    /**
     * @inheritdoc
     */
    public function revert(DataObject $data): void
    {
        $service = $this->serviceFactory->create(EntityFactory::class, 'create');
        /** @var \Magento\GiftRegistry\Model\Entity $entity */
        $entity = $service->execute([]);
        $this->registryResource->load($entity, $data->getId());

        if ($data->getId()) {
            $this->registryResource->delete($entity);
        }
    }

    /**
     * Prepare gift registry data
     *
     * @param array $data
     * @return array
     */
    private function prepareData(array $data): array
    {
        $data = $this->dataMerger->merge(self::DEFAULT_DATA, $data);
        $data = $this->dataProcessor->process($this, $data);
        $data['shipping_address'] =
            json_encode($data['shipping_address']);
        return $data;
    }
}
