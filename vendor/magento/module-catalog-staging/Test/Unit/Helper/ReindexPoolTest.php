<?php
/************************************************************************
 *
 * ADOBE CONFIDENTIAL
 * ___________________
 *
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
 * ************************************************************************
 */
declare(strict_types=1);

namespace Magento\CatalogStaging\Test\Unit\Helper;

use Magento\CatalogStaging\Helper\ReindexPool;
use Magento\Framework\Indexer\AbstractProcessor;
use PHPUnit\Framework\MockObject\MockObject;
use PHPUnit\Framework\TestCase;

class ReindexPoolTest extends TestCase
{
    /**
     * @var AbstractProcessor|MockObject
     */
    private $processor1Mock;

    /**
     * @var AbstractProcessor|MockObject
     */
    private $processor2Mock;

    /**
     * @var ReindexPool
     */
    private $reindexPool;

    /**
     * @inheritdoc
     */
    protected function setUp(): void
    {
        $this->processor1Mock = $this->createMock(AbstractProcessor::class);
        $this->processor2Mock = $this->createMock(AbstractProcessor::class);
        $processors = [
            $this->processor1Mock,
            $this->processor2Mock,
        ];
        $this->reindexPool = new ReindexPool($processors);
    }

    /**
     * Tests that reindexList was executed
     */
    public function testReindexList()
    {
        $ids = [1];

        $this->processor1Mock->expects($this->once())
            ->method('reindexList')
            ->with($ids, true);
        $this->processor2Mock->expects($this->once())
            ->method('reindexList')
            ->with($ids, true);

        $this->reindexPool->reindexList($ids);
    }
}
