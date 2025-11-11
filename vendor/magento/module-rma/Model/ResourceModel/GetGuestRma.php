<?php
/**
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
 */
declare(strict_types=1);

namespace Magento\Rma\Model\ResourceModel;

use Magento\Framework\App\ResourceConnection;

class GetGuestRma
{
    private const RMA_TABLE_NAME = 'magento_rma';

    /**
     * GetGuestRma constructor
     *
     * @param ResourceConnection $resourceConnection
     */
    public function __construct(
        private readonly ResourceConnection $resourceConnection
    ) {
    }

    /**
     * Get guest RMA id by order id and confirmation key
     *
     * @param int $orderId
     * @param string $confirmationKey
     * @return string
     */
    public function execute(int $orderId, string $confirmationKey) :string
    {
        $connection = $this->resourceConnection->getConnection();
        return $connection->fetchOne(
            $connection->select()->from(
                $this->resourceConnection->getTableName(self::RMA_TABLE_NAME),
                ['entity_id']
            )->where(
                'order_id = ?',
                $orderId
            )->where(
                'confirmation_key = ?',
                $confirmationKey
            )
        ) ?: '';
    }
}
