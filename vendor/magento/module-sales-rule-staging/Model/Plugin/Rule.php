<?php
/**
 * Copyright © Magento, Inc. All rights reserved.
 * See COPYING.txt for license details.
 */
namespace Magento\SalesRuleStaging\Model\Plugin;

use Magento\SalesRule\Model\Rule as SalesRule;

/**
 * Plugin to update date attributes with current campaign version
 * and update hint property for sales rule filter table
 */
class Rule
{
    /**
     * Adds a hint about whether to process this update for the sales rule filter table
     *
     * @param SalesRule $subject
     * @return void
     */
    public function beforeBeforeSave(SalesRule $subject)
    {
        // determine if this is an update for the current time
        $isCurrent = $this->isCurrentUpdate($subject);

        // set a hint about needing to save this update in the filter table:
        // skip the "save filter" if this update is not for the present time
        $subject->setData('skip_save_filter', !$isCurrent);
    }

    /**
     * Returns whether this version of the sales rule is for the present time
     *
     * @param SalesRule $salesRule
     * @return bool
     */
    protected function isCurrentUpdate(SalesRule $salesRule)
    {
        $presentTime = strtotime("now");
        $createdIn = $salesRule->getCreatedIn();
        $updatedIn = $salesRule->getUpdatedIn();

        if ($createdIn == null) {
            $createdIn = 0;
        }
        if ($updatedIn == null) {
            $updatedIn = PHP_INT_MAX;
        }

        return $createdIn <= $presentTime && $presentTime < $updatedIn;
    }
}
