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

namespace Magento\CustomerBalance\Test\Fixture;

use Magento\Customer\Api\CustomerRepositoryInterface;
use Magento\CustomerBalance\Model\BalanceFactory;
use Magento\CustomerBalance\Model\ResourceModel\Balance as BalanceResource;
use Magento\Framework\DataObject;
use Magento\Framework\Exception\InvalidArgumentException;
use Magento\Framework\Exception\LocalizedException;
use Magento\Framework\Exception\NoSuchEntityException;
use Magento\TestFramework\Fixture\Api\DataMerger;
use Magento\TestFramework\Fixture\DataFixtureInterface;

/**
 * Data fixture for adding store credits to customer
 */
class CustomerStoreCredit implements DataFixtureInterface
{
    private const DEFAULT_DATA = [
        'customer_id' => null,
        'amount' => 1000,
    ];

    /**
     * CustomerStoreCredit Constructor
     *
     * @param CustomerRepositoryInterface $customerRepository
     * @param BalanceFactory $balanceFactory
     * @param BalanceResource $balanceResource
     * @param DataMerger $dataMerger
     */
    public function __construct(
        private readonly CustomerRepositoryInterface $customerRepository,
        private readonly BalanceFactory $balanceFactory,
        private readonly BalanceResource $balanceResource,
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

        $balance = $this->balanceFactory->create();
        $balance->setCustomerId($customer->getId())
            ->setAmountDelta($data['amount'])
            ->setWebsiteId($customer->getWebsiteId())
            ->setComment('Store Credit added to customer');
        $this->balanceResource->save($balance);

        return $balance;
    }
}
