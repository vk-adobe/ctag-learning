<?php
/**
 * Copyright 2024 Adobe
 * All rights reserved.
 * See COPYING.txt for license details.
 */
namespace Magento\AdvancedSalesRule\Model\ResourceModel\Rule\Condition;

use Magento\AdvancedRule\Model\Condition\Filter as FilterModel;
use Magento\Framework\Exception\LocalizedException;
use Magento\Framework\DB\Select;

class Filter extends \Magento\Rule\Model\ResourceModel\AbstractResource
{
    /**
     * Initialize main table and table id field
     *
     * @return void
     */
    protected function _construct()
    {
        $this->_init('magento_salesrule_filter', null);
    }

    /**
     * Return filter text generator.
     *
     * @return array
     * @throws LocalizedException
     */
    public function getFilterTextGenerators()
    {
        $connection = $this->getConnection();
        $select = $connection->select()->from(
            $this->getMainTable(),
            [
                FilterModel::KEY_FILTER_TEXT_GENERATOR_CLASS,
                FilterModel::KEY_FILTER_TEXT_GENERATOR_ARGUMENTS

            ]
        )->where(
            FilterModel::KEY_FILTER_TEXT_GENERATOR_CLASS . ' IS NOT NULL'
        )->group(
            [
                FilterModel::KEY_FILTER_TEXT_GENERATOR_CLASS,
                FilterModel::KEY_FILTER_TEXT_GENERATOR_ARGUMENTS
            ]
        );
        return $connection->fetchAll($select);
    }

    /**
     * Filter rules with given text.
     *
     * @param array $filterText
     * @return array
     */
    public function filterRules(array $filterText)
    {
        $connection = $this->getConnection();
        $results = $connection->fetchAssoc($this->getFilterRulesSelect($filterText));
        return array_keys($results);
    }

    /**
     * Returns a select for filter rules
     *
     * @param array $filterText
     * @return Select
     * @throws LocalizedException
     */
    private function getFilterRulesSelect(array $filterText): Select
    {
        $connection = $this->getConnection();
        $select = $connection->select()->from(
            $this->getMainTable(),
            ['rule_id']
        )->where(
            'is_coupon != 1',
        )->where(
            $connection->quoteInto(
                FilterModel::KEY_FILTER_TEXT . ' IN (?) ',
                $filterText
            )
        )->group(
            ['group_id', 'rule_id']
        )->having(
            'sum(weight) > 0.999'
        );
        return $select;
    }

    /**
     * Delete rule by id.
     *
     * @param int[] $ruleIdArray
     * @return bool
     */
    public function deleteRuleFilters($ruleIdArray = [])
    {
        if (is_array($ruleIdArray)) {
            $this->getConnection()->delete(
                $this->getMainTable(),
                empty($ruleIdArray) ? [] : ['rule_id IN (?)' => $ruleIdArray]
            );
            return true;
        }
        return false;
    }

    /**
     * Insert filter data.
     *
     * @param array $data
     * @return bool
     */
    public function insertFilters($data)
    {
        if (is_array($data)) {
            $this->getConnection()->insertMultiple($this->getMainTable(), $data);
            return true;
        }
        return false;
    }
}
