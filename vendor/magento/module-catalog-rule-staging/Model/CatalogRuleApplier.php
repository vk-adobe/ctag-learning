<?php
/************************************************************************
 * Copyright 2016 Adobe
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
namespace Magento\CatalogRuleStaging\Model;

use Magento\CatalogRule\Model\Indexer\Rule\RuleProductProcessor;
use Magento\Staging\Model\StagingApplierInterface;
use Magento\Framework\App\ObjectManager;
use Magento\Framework\Indexer\IndexerRegistry;
use Magento\Catalog\Model\Indexer\Product\Price\Processor as PriceProcessor;

class CatalogRuleApplier implements StagingApplierInterface
{
    /**
     * @var RuleProductProcessor
     */
    private $ruleProductProcessor;

    /**
     * @var IndexerRegistry
     */
    private $indexerRegistry;

    /**
     * CatalogRuleApplier constructor.
     *
     * @param RuleProductProcessor $ruleProductProcessor
     * @param IndexerRegistry|null $indexerRegistry
     */
    public function __construct(
        RuleProductProcessor $ruleProductProcessor,
        ?IndexerRegistry $indexerRegistry = null
    ) {
        $this->ruleProductProcessor = $ruleProductProcessor;
        $this->indexerRegistry = $indexerRegistry ?: ObjectManager::getInstance()->get(IndexerRegistry::class);
    }

    /**
     * Invalidate related indexers
     *
     * @param array $entityIds
     * @return void
     */
    public function execute(array $entityIds)
    {
        if (!empty($entityIds)) {
            $this->ruleProductProcessor->markIndexerAsInvalid();
            $this->indexerRegistry->get(PriceProcessor::INDEXER_ID)->invalidate();
        }
    }
}
