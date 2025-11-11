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
 * is strictly forbidden unless prior written permission is obtained from
 * Adobe.
 */
declare(strict_types=1);

namespace Magento\RmaGraphQl\Model;

use Magento\Framework\App\ResourceConnection;
use Magento\Rma\Model\Item\Attribute\Source\Status;
use Magento\Rma\Model\Rma\Source\Status as RmaStatus;

class GetQtyReturnRequested
{
    private const  RMA_ITEM_TABLE_NAME = 'magento_rma_item_entity';
    private const  RMA_TABLE_NAME = 'magento_rma';

    /**
     * GetQtyReturnRequested Constructor
     *
     * @param ResourceConnection $resourceConnection
     */
    public function __construct(
        private readonly ResourceConnection $resourceConnection,
    ) {
    }

    /**
     * Get quantity return requested
     *
     * @param int $orderItemId
     * @return float
     */
    public function execute(int $orderItemId): float
    {
        $connection = $this->resourceConnection->getConnection();

        return (float) $connection->fetchOne(
            $connection->select()
                ->from(
                    ['rma_item' => $this->resourceConnection->getTableName(self::RMA_ITEM_TABLE_NAME)],
                    ['SUM(qty_requested)']
                )
                ->join(
                    ['rma' => $this->resourceConnection->getTableName(self::RMA_TABLE_NAME)],
                    'rma_item.rma_entity_id = rma.entity_id',
                    []
                )
                ->where('rma_item.order_item_id = ?', $orderItemId)
                ->where('rma_item.status != ?', Status::STATE_DENIED)
                ->where('rma.status != ?', RmaStatus::STATE_CLOSED)
        ) ?: 0.00;
    }
}
