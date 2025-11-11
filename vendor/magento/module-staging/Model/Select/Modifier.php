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

namespace Magento\Staging\Model\Select;

use Magento\Framework\DB\Select;
use Magento\Staging\Model\StagingList;
use Magento\Staging\Model\VersionManager as VersionManager;
use Zend_Db_Select_Exception;

class Modifier
{
    /**
     * @var string[]
     */
    private array $stagedTables;

    /**
     * @param StagingList $stagingList
     * @param VersionManager $versionManager
     */
    public function __construct(
        StagingList $stagingList,
        private readonly VersionManager $versionManager
    ) {
        $this->stagedTables = array_flip($stagingList->getEntitiesTables());
    }

    /**
     * Add staging conditions to the select
     *
     * Similar to the original method in \Magento\Staging\Model\Select\FromRenderer,
     * this method modifies the select object to add staging conditions
     *
     * @param Select $select
     * @return Select
     * @throws Zend_Db_Select_Exception
     * @see FromRenderer
     */
    public function modify(Select $select): Select
    {
        if ($select->getPart('disable_staging_preview')) {
            return $select;
        }

        $from = $select->getPart(Select::FROM);
        foreach ($from as $correlationName => &$data) {
            if (is_string($data['tableName']) && isset($this->stagedTables[$data['tableName']])) {
                $alias = $correlationName ?: $data['tableName'];
                $versionId = $this->versionManager->getVersion()->getId();

                $createdIn = $select->getAdapter()->quoteInto($alias . '.created_in <= ?', $versionId);
                $updatedIn = $select->getAdapter()->quoteInto($alias . '.updated_in > ?', $versionId);
                if (!empty($data['joinCondition'])) {
                    $data['joinCondition'] .= ' ' . Select::SQL_AND .
                        ' (' . $createdIn . ' ' . Select::SQL_AND . ' ' . $updatedIn . ')';
                } elseif (!in_array(Select::SQL_AND . ' (' . $updatedIn . ')', $select->getPart(Select::WHERE))) {
                    // In case it uses OR, we must reset and add back with parenthesis.
                    // so instead of: WHERE foo = 1 OR bar = 2 AND created_in <= ? AND updated_in > ?
                    // It should be: WHERE (foo = 1 OR bar = 2) AND created_in <= ? AND updated_in > ?
                    $select = $this->encloseWhereClauseInParentheses($select);
                    $select->where($alias . '.created_in <= ?', $versionId);
                    $select->where($alias . '.updated_in > ?', $versionId);
                }
            }
        }
        $select->setPart(Select::FROM, $from);
        return $select;
    }

    /**
     * Encloses existing WHERE clause in parentheses
     *
     * @param Select $select
     * @return Select
     * @throws Zend_Db_Select_Exception
     */
    private function encloseWhereClauseInParentheses(Select $select): Select
    {
        $wherePart = $select->getPart(Select::WHERE);

        if (!empty($wherePart)) {
            $select->reset(Select::WHERE);
            $select->where(
                implode(' ', $wherePart),
                null,
                Select::TYPE_CONDITION
            );
        }
        return $select;
    }
}
