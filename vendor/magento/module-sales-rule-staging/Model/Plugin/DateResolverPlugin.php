<?php
/**
 * Copyright © Magento, Inc. All rights reserved.
 * See COPYING.txt for license details.
 */
namespace Magento\SalesRuleStaging\Model\Plugin;

use Magento\SalesRule\Model\Rule as SalesRule;
use Magento\Staging\Api\UpdateRepositoryInterface;
use Magento\Staging\Model\VersionManager;

/**
 * Provides date update for basic SalesRule fields `from_date` and `to_date`.
 */
class DateResolverPlugin
{
    /**
     * @var string
     */
    private static string $startDateAttribute = 'from_date';

    /**
     * @var string
     */
    private static string $endDataAttribute = 'to_date';

    /**
     * @var UpdateRepositoryInterface
     */
    protected UpdateRepositoryInterface $updateRepository;

    /**
     * @param UpdateRepositoryInterface $updateRepository
     */
    public function __construct(
        UpdateRepositoryInterface $updateRepository
    ) {
        $this->updateRepository = $updateRepository;
    }

    /**
     * Provide update start date to the rule model.
     *
     * @param SalesRule $subject
     * @return void
     * @throws \Exception
     */
    public function beforeGetFromDate(SalesRule $subject)
    {
        $resolvedTime = new \DateTime($subject->getData('staging/start_time') ?? 'now');
        if ($resolvedTime != $subject->getData(self::$startDateAttribute)) {
            $subject->setData(self::$startDateAttribute, $resolvedTime->format('Y-m-d'));
        }
    }

    /**
     * Provide update end date to the rule model.
     *
     * @param SalesRule $subject
     * @return void
     * @throws \Exception
     */
    public function beforeGetToDate(SalesRule $subject)
    {
        $resolvedTime = $subject->getData('staging/end_time');
        $toDate = $subject->getData(self::$endDataAttribute);
        $maxDate = date('Y-m-d', VersionManager::MAX_VERSION);

        if (!empty($resolvedTime)) {
            $resolvedTime = new \DateTime($resolvedTime);
        }

        if ($toDate instanceof \DateTime) {
            $subject->setData(self::$endDataAttribute, $toDate->format('Y-m-d'));
        }

        if (!empty($resolvedTime) && $resolvedTime->format('Y-m-d') != $toDate) {
            $subject->setData(self::$endDataAttribute, $resolvedTime->format('Y-m-d'));
        }

        if (!empty($resolvedTime) && $resolvedTime->format('Y-m-d') > $maxDate) {
            $subject->setData(self::$endDataAttribute, $maxDate);
        }
    }
}
