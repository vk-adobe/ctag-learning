<?php
/************************************************************************
 *
 * ADOBE CONFIDENTIAL
 * ___________________
 *
 * Copyright 2024 year Adobe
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

namespace Magento\WebapiRestGws\Model;

class Collections extends \Magento\AdminGws\Model\Observer\AbstractObserver
{
    /**
     * Limit transaction entity collection by store scopes
     *
     * @param \Magento\Sales\Model\ResourceModel\Order\Payment\Transaction\Collection $collection
     * @return void
     */
    public function limitTransactionEntityCollection($collection)
    {
        $collection->addStoreFilter($this->_role->getStoreIds(), false);
    }

    /**
     * Add store_id field to filter
     *
     * @param \Magento\Eav\Model\Entity\Collection\AbstractCollection $collection
     * @return void
     * @since 100.1.0
     */
    public function addStoreFieldToFilter($collection)
    {
        $collection->addFieldToFilter('store_id', ['in' => $this->_role->getStoreIds()]);
    }
}
