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

namespace Magento\BundleStaging\Plugin\Bundle\Model\ResourceModel;

use Magento\Bundle\Model\ResourceModel\Bundle;
use Magento\Framework\App\ResourceConnection;
use Magento\Framework\App\RequestInterface;

/**
 * Plugin for Bundle product selections
 */
class BundlePlugin
{
    /**
     * @var ResourceConnection
     */
    private ResourceConnection $resourceConnection;

    /**
     * @var RequestInterface
     */
    private RequestInterface $request;

    /**
     * Constructor
     *
     * @param ResourceConnection $resourceConnection
     * @param RequestInterface $request
     */
    public function __construct(
        ResourceConnection $resourceConnection,
        RequestInterface $request
    ) {
        $this->resourceConnection = $resourceConnection;
        $this->request = $request;
    }

    /**
     * Removes Bundle product selections sequence.
     *
     * @param Bundle $subject
     * @param \Closure $proceed
     * @param int $productId
     * @param array $ids
     * @SuppressWarnings(PHPMD.UnusedFormalParameter)
     */
    public function aroundDropAllUnneededSelections(
        Bundle $subject,
        \Closure $proceed,
        $productId,
        $ids
    ) {
        $activeStagingUpdate = $this->isActiveStagingUpdate();
        $isSaveClicked = $this->isSaveButtonClicked();

        if ($activeStagingUpdate || $isSaveClicked) {
            return $proceed($productId, $ids);
        }

        $connection = $this->resourceConnection->getConnection();
        $where = [$connection->quoteInto('parent_product_id = ?', $productId)];
        if (!empty($ids)) {
            $where[] = $connection->quoteInto('selection_id NOT IN (?)', $ids);
        }
        $where = implode(' AND ', $where);

        $select = $connection->select()
            ->from($subject->getTable('catalog_product_bundle_selection'), ['selection_id'])
            ->where($where);

        $selection_id = $connection->fetchOne($select);

        $condition = ['sequence_value = ?' => $selection_id];
        try {
            $connection->delete($subject->getTable('sequence_product_bundle_selection'), $condition);
            // phpcs:ignore Magento2.CodeAnalysis.EmptyBlock.DetectedCatch
        } catch (\Exception $e) {
            // nothing to delete
        }
    }

    /**
     * Check if there is an active staging update.
     *
     * @return bool
     */
    private function isActiveStagingUpdate(): bool
    {
        $connection = $this->resourceConnection->getConnection();
        $stagingTable = $this->resourceConnection->getTableName('staging_update');

        $currentDate = (new \DateTime())->format('Y-m-d H:i:s');

        $select = $connection->select()
            ->from($stagingTable, ['id'])
            ->where('start_time <= ?', $currentDate)
            ->where('moved_to >= ?', $currentDate)
            ->where('is_rollback = ?', 0)
            ->limit(1);

        return (bool)$connection->fetchOne($select);
    }

    /**
     * Check for the save operation.
     *
     * @return bool
     */
    private function isSaveButtonClicked(): bool
    {
        return isset($this->request->getParam('staging')['mode'])
            && $this->request->getParam('staging')['mode'] == 'save';
    }
}
