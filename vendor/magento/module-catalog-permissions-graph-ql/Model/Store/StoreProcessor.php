<?php
/************************************************************************
 * Copyright 2020 Adobe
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

namespace Magento\CatalogPermissionsGraphQl\Model\Store;

use Magento\GraphQl\Model\Query\ContextInterface;

/**
 * Process context to extract store data
 */
class StoreProcessor
{
    /**
     * Get store id from context
     *
     * @param ContextInterface|null $context
     * @return int|null
     */
    public function getStoreId(?ContextInterface $context = null) : ?int
    {
        $storeId = null;
        if ($context) {
            $storeId = (int) $context->getExtensionAttributes()->getStore()->getId();
        }

        return $storeId;
    }
}
