<?php
/************************************************************************
 * Copyright 2015 Adobe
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
namespace Magento\AdvancedSalesRule\Model\Plugin;

use Magento\SalesRule\Model\Rule as SalesRule;
use Magento\Framework\Serialize\Serializer\Json;
use Magento\Framework\App\ObjectManager;

class Rule
{
    /**
     * @var \Magento\AdvancedSalesRule\Model\Indexer\SalesRule\Processor
     */
    protected $indexerProcessor;

    /**
     * @var Json
     */
    private $serializer;

    /**
     * @param \Magento\AdvancedSalesRule\Model\Indexer\SalesRule\Processor $indexerProcessor
     * @param Json $serializer Optional parameter for backward compatibility
     */
    public function __construct(
        \Magento\AdvancedSalesRule\Model\Indexer\SalesRule\Processor $indexerProcessor,
        ?Json $serializer = null
    ) {
        $this->indexerProcessor = $indexerProcessor;
        $this->serializer = $serializer ?: ObjectManager::getInstance()->get(Json::class);
    }

    /**
     * Around plugin needed for existing and new rules alike
     *
     * @param SalesRule $subject
     * @param \Closure $proceed
     * @return SalesRule
     */
    public function aroundSave(SalesRule $subject, \Closure $proceed)
    {
        if (!$this->isRuleConditionChanged($subject)) {
            return $proceed();
        }

        $result = $proceed();

        $this->indexerProcessor->reindexRow($subject->getId());

        return $result;
    }

    /**
     * Check if ruleCondition changed
     *
     * @param SalesRule $subject
     * @return bool
     */
    protected function isRuleConditionChanged(SalesRule $subject)
    {
        if ($subject->getData('skip_save_filter') == true) {
            return false;
        } elseif ($subject->isObjectNew() || $subject->getData('force_save_filter') == true) {
            return true;
        }
        $conditionsSerialized = $subject->getConditionsSerialized();
        if ($conditionsSerialized == null) {
            $conditionsSerialized = $this->serializer->serialize($subject->getConditions()->asArray());
        }
        $original = $subject->getOrigData('conditions_serialized');
        if ($conditionsSerialized != $original) {
            return true;
        }
        return false;
    }
}
