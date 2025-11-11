<?php
/************************************************************************
 *
 * ADOBE CONFIDENTIAL
 * ___________________
 *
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
 * ************************************************************************
 */
namespace Magento\CatalogStaging\Helper;

use Magento\Framework\Indexer\AbstractProcessor;

class ReindexPool
{
    /**
     * @var AbstractProcessor[]
     */
    protected $reindexPool;

    /**
     * @param AbstractProcessor[] $reindexPool
     */
    public function __construct(array $reindexPool = [])
    {
        $this->reindexPool = (fn (AbstractProcessor ...$processors) => $processors)(...$reindexPool);
    }

    /**
     * Run List reindex entities
     *
     * @param int[] $ids
     * @return void
     */
    public function reindexList($ids)
    {
        foreach ($this->reindexPool as $indexer) {
            $indexer->reindexList($ids, true);
        }
    }
}
