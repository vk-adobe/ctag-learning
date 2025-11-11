<?php
/************************************************************************
 *
 * ADOBE CONFIDENTIAL
 * ___________________
 *
 * Copyright 2024 Adobe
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

namespace Magento\BundleStaging\Plugin\Bundle\Model\ResourceModel;

use Magento\Bundle\Model\ResourceModel\Option;
use Magento\Framework\Model\AbstractModel;

/**
 * Plugin for Bundle product options
 */
class OptionPlugin
{
    /**
     * Delete Bundle Option sequence.
     *
     * @param Option $subject
     * @param \Closure $proceed
     * @param AbstractModel $option
     */
    public function aroundDelete(
        Option $subject,
        \Closure $proceed,
        AbstractModel $option
    ) {
        $optionId = $option->getId();
        $result = $proceed($option);
        if ($optionId) {
            try {
                $subject->getConnection()->delete(
                    $subject->getTable('sequence_product_bundle_option'),
                    [
                        'sequence_value = ?' => $optionId
                    ]
                );
                // phpcs:ignore Magento2.CodeAnalysis.EmptyBlock.DetectedCatch
            } catch (\Exception $e) {
                // nothing to delete
            }
        }

        return $result;
    }
}
