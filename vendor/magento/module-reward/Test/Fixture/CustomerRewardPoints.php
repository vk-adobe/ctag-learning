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

use Magento\Customer\Api\CustomerRepositoryInterface;
use Magento\Framework\DataObject;
use Magento\Framework\Exception\InvalidArgumentException;
use Magento\Framework\Exception\LocalizedException;
use Magento\Framework\Exception\NoSuchEntityException;
use Magento\Reward\Model\RewardFactory;
use Magento\Reward\Model\Reward;
use Magento\TestFramework\Fixture\Api\DataMerger;
use Magento\TestFramework\Fixture\DataFixtureInterface;
use Magento\Reward\Model\ResourceModel\Reward as RewardResource;

/**
 * Data fixture for adding reward points to customer
 */
class CustomerRewardPoints implements DataFixtureInterface
{
    private const DEFAULT_DATA = [
        'customer_id' => null,
        'points' => 1000,
    ];

    /**
     * CustomerRewardPoints Constructor
     *
     * @param CustomerRepositoryInterface $customerRepository
     * @param RewardFactory $rewardFactory
     * @param RewardResource $rewardResource
     * @param DataMerger $dataMerger
     */
    public function __construct(
        private readonly CustomerRepositoryInterface $customerRepository,
        private readonly RewardFactory $rewardFactory,
        private readonly RewardResource $rewardResource,
        private readonly DataMerger $dataMerger
    ) {
    }

    /**
     * Apply the changes for the fixture
     *
     * @param array $data
     * @return DataObject|null
     * @throws InvalidArgumentException
     * @throws LocalizedException
     * @throws NoSuchEntityException
     */
    public function apply(array $data = []): ?DataObject
    {
        $data = $this->dataMerger->merge(self::DEFAULT_DATA, $data);

        if (!isset($data['customer_id'])) {
            throw new InvalidArgumentException(__("'customer_id' is required."));
        }

        $customer = $this->customerRepository->getById($data['customer_id']);

        $reward = $this->rewardFactory->create();
        $reward->setCustomerId($customer->getId())
            ->setPointsDelta($data['points'])
            ->setAction(Reward::REWARD_ACTION_ADMIN)
            ->setWebsiteId($customer->getWebsiteId())
            ->setComment('Reward Points added to customer')
            ->setCustomerGroupId($customer->getGroupId());
        $this->rewardResource->save($reward);

        return $reward;
    }
}
