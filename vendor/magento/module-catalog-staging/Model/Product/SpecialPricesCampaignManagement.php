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

namespace Magento\CatalogStaging\Model\Product;

use Magento\Staging\Api\Data\UpdateInterface;
use Magento\Staging\Api\Data\UpdateInterfaceFactory;
use Magento\Staging\Api\UpdateRepositoryInterface;
use Magento\Staging\Model\ResourceModel\Update;

class SpecialPricesCampaignManagement
{
    /**
     * @param Update $resourceModel
     * @param UpdateRepositoryInterface $repository
     * @param UpdateInterfaceFactory $factory
     */
    public function __construct(
        private readonly Update $resourceModel,
        private readonly UpdateRepositoryInterface $repository,
        private readonly UpdateInterfaceFactory $factory
    ) {
    }

    /**
     * Create campaign for special prices update.
     *
     * @param string $startTime
     * @param string|null $endTime
     * @return UpdateInterface|null
     */
    public function create(string $startTime, ?string $endTime): ?UpdateInterface
    {
        $update = $this->factory->create();
        $update->setName($this->resolveName($startTime, $endTime));
        $update->setStartTime($startTime);
        $update->setEndTime($endTime);
        $update->setIsCampaign(true);
        $this->repository->save($update);
        return $update;
    }

    /**
     * Retrieve campaign for special prices update.
     *
     * @param string $startTime
     * @param string|null $endTime
     * @return UpdateInterface|null
     * @throws \Magento\Framework\Exception\LocalizedException
     */
    public function get(string $startTime, ?string $endTime): ?UpdateInterface
    {
        $connection = $this->resourceModel->getConnection();
        $select = $connection->select()
            ->from(
                ['s' => $this->resourceModel->getMainTable()],
                ['id']
            )
            ->where('s.start_time = ?', $startTime)
            ->where('s.name = ?', $this->resolveName($startTime, $endTime))
            ->where('s.is_campaign = ?', 1)
            ->limit(1);
        if ($endTime) {
            $select->join(
                ['r' => $this->resourceModel->getMainTable()],
                'r.id = s.rollback_id',
                []
            );
            $select->where('r.start_time = ?', $endTime);
        } else {
            $select->where('s.rollback_id IS NULL');
        }
        $updateId = $connection->fetchOne($select);

        return $updateId ? $this->repository->get($updateId) : null;
    }

    /**
     * Resolve campaign name.
     *
     * @param string $startTime
     * @param string|null $endTime
     * @return string
     */
    private function resolveName(string $startTime, ?string $endTime): string
    {
        return (string) __('Special Price update from %1 to %2', $startTime, $endTime ?? '-');
    }
}
