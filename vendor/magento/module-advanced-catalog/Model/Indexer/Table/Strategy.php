<?php
/************************************************************************
 * Copyright 2015 Adobe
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
 ***********************************************************************/
namespace Magento\AdvancedCatalog\Model\Indexer\Table;

use Magento\Framework\App\ObjectManager;

class Strategy extends \Magento\Framework\Indexer\Table\Strategy
{
    public const TEMP_SUFFIX = '_temp';

    /**
     * @var \Magento\Catalog\Model\ResourceModel\Product\Indexer\TemporaryTableStrategy
     */
    private $tableStrategy;

    /**
     * Strategy constructor.
     * @param \Magento\Framework\App\ResourceConnection $resource
     * @param \Magento\Catalog\Model\ResourceModel\Product\Indexer\TemporaryTableStrategy|null $tableStrategy
     */
    public function __construct(
        \Magento\Framework\App\ResourceConnection $resource,
        ?\Magento\Catalog\Model\ResourceModel\Product\Indexer\TemporaryTableStrategy $tableStrategy = null
    ) {
        parent::__construct($resource);
        $this->tableStrategy = $tableStrategy ?: ObjectManager::getInstance()->get(
            \Magento\Catalog\Model\ResourceModel\Product\Indexer\TemporaryTableStrategy::class
        );
    }

    /**
     * Prepare index table name
     *
     * @param string $tablePrefix
     *
     * @return string
     */
    public function prepareTableName($tablePrefix)
    {
        return $this->tableStrategy->prepareTableName($tablePrefix);
    }
}
