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
declare(strict_types=1);

namespace Magento\CmsStaging\Model;

use Magento\Cms\Model\Block;
use Magento\Cms\Model\Page;
use Magento\Cms\Model\ResourceModel\Page\Query\PageIdsList;
use Magento\Framework\App\ObjectManager;
use Magento\Framework\Indexer\CacheContext;
use Magento\Staging\Model\StagingApplierInterface;

/**
 * Staging applier for cms blocks
 */
class BlockApplier implements StagingApplierInterface
{
    /**
     * @var CacheContext
     */
    private $cacheContext;

    /**
     * @var PageIdsList
     */
    private $pageIdsList;

    /**
     * @param CacheContext $cacheContext
     * @param PageIdsList|null $pageIdsList
     */
    public function __construct(
        CacheContext $cacheContext,
        ?PageIdsList $pageIdsList = null
    ) {
        $this->cacheContext = $cacheContext;
        $this->pageIdsList = $pageIdsList ?? ObjectManager::getInstance()->get(PageIdsList::class);
    }

    /**
     * @inheritdoc
     */
    public function execute(array $entityIds)
    {
        if (!empty($entityIds)) {
            $this->cacheContext->registerEntities(Block::CACHE_TAG, $entityIds);
            $entityIds = $this->pageIdsList->execute($entityIds);
            $this->cacheContext->registerEntities(Page::CACHE_TAG, $entityIds);
        }
    }
}
