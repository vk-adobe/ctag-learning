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

namespace Magento\Reward\Test\Fixture;

use Exception;
use Magento\Framework\DataObject;
use Magento\Framework\Exception\AlreadyExistsException;
use Magento\TestFramework\Fixture\Api\DataMerger;
use Magento\Reward\Model\Reward\Rate;
use Magento\Reward\Model\Reward\RateFactory;
use Magento\Reward\Model\ResourceModel\Reward\Rate as RateResource;
use Magento\TestFramework\Fixture\RevertibleDataFixtureInterface;

/**
 * Data fixture for adding reward points to customer
 */
class RewardCurrency implements RevertibleDataFixtureInterface
{
    private const DEFAULT_DATA = [
        'value' => 1,
        'equal_value' => 1,
    ];

    /**
     * RewardCurrency Constructor
     *
     * @param RateFactory $rateFactory
     * @param RateResource $rateResource
     * @param DataMerger $dataMerger
     */
    public function __construct(
        private readonly RateFactory $rateFactory,
        private readonly RateResource $rateResource,
        private readonly DataMerger $dataMerger
    ) {
    }

    /**
     * Apply the changes for the fixture
     *
     * @param array $data
     * @return DataObject|null
     * @throws AlreadyExistsException
     */
    public function apply(array $data = []): ?DataObject
    {
        $data = $this->dataMerger->merge(self::DEFAULT_DATA, $data);

        $rateToCurrency = $this->rateFactory->create();
        $rateToCurrency->addData([
            'website_id' => '1',
            'customer_group_id' => '1',
            'direction' => Rate::RATE_EXCHANGE_DIRECTION_TO_CURRENCY,
            'value' => $data['value'],
            'equal_value' => $data['equal_value'],
        ]);
        $this->rateResource->save($rateToCurrency);

        return $rateToCurrency;
    }

    /**
     * Delete Rate created by fixture
     *
     * @param DataObject $data
     * @return void
     * @throws Exception
     */
    public function revert(DataObject $data): void
    {
        $rate = $this->rateFactory->create();
        $this->rateResource->load($rate, $data->getId(), 'rate_id');
        $this->rateResource->delete($rate);
    }
}
