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

class Models extends \Magento\AdminGws\Model\Models
{

    /**
     * Sales item before save logic
     *
     * @param \Magento\Sales\Model\AbstractModel $model
     * @return void
     * @throws \Magento\Framework\Exception\NoSuchEntityException
     */
    public function salesItemSaveBefore($model)
    {
        $this->_salesEntitySaveBefore(
            $model->getStore()->getWebsiteId()
        );
    }

    /**
     * Sales item before delete logic
     *
     * @param \Magento\Sales\Model\AbstractModel $model
     * @return void
     * @throws \Magento\Framework\Exception\LocalizedException
     */
    public function salesItemDeleteBefore($model)
    {
        $websiteId =  $model->getStore()->getWebsiteId();
        if ($this->_role->getIsStoreLevel()) {
            $this->_throwSave();
        }

        if (!$this->_role->hasWebsiteAccess($websiteId, true)) {
            $this->_throwSave();
        }
    }
}
