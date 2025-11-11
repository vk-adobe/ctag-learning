<?php
/************************************************************************
 *
 * ADOBE CONFIDENTIAL
 * ___________________
 *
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
 * ************************************************************************
 */
declare(strict_types=1);

namespace Magento\Staging\Plugin\Framework\DB\Adapter;

use Magento\Framework\DB\Adapter\AdapterInterface;
use Magento\Framework\DB\Select;
use Magento\Staging\Model\Select\Modifier;

class AdapterPlugin
{
    /**
     * @param Modifier $selectModifier
     */
    public function __construct(
        private readonly Modifier $selectModifier
    ) {
    }

    /**
     * Add staging conditions to the select
     *
     * @param AdapterInterface $subject
     * @param Select $select
     * @param string|array $table
     * @return array
     * @throws \Zend_Db_Select_Exception
     * @SuppressWarnings(PHPMD.UnusedFormalParameter)
     */
    public function beforeUpdateFromSelect(
        AdapterInterface $subject,
        Select $select,
        mixed $table,
    ): array {
        // clone the select to avoid modifying the original
        $select = $this->selectModifier->modify(clone $select);
        return [$select, $table];
    }
}
