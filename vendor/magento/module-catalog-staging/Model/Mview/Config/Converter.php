<?php
/**************************************************************************
 *
 *  ADOBE CONFIDENTIAL
 *  ___________________
 *
 *  Copyright 2024 Adobe
 *  All Rights Reserved.
 *
 *  NOTICE: All information contained herein is, and remains
 *  the property of Adobe and its suppliers, if any. The intellectual
 *  and technical concepts contained herein are proprietary to Adobe
 *  and its suppliers and are protected by all applicable intellectual
 *  property laws, including trade secret and copyright laws.
 *  Dissemination of this information or reproduction of this material
 *  is strictly forbidden unless prior written permission is obtained
 *  from Adobe.
 *  ************************************************************************
 */
declare(strict_types=1);

namespace Magento\CatalogStaging\Model\Mview\Config;

use Magento\Framework\Mview\Config\Converter as MviewConverter;
use Magento\Framework\EntityManager\EntityMetadata;
use Magento\Framework\EntityManager\MetadataPool;
use Magento\Framework\Mview\View\SubscriptionInterface;
use Magento\Framework\Mview\View\AdditionalColumnsProcessor\DefaultProcessor;
use Magento\Framework\Mview\View\ChangelogBatchWalker;

class Converter extends MviewConverter
{
    /**
     * @var string[]
     */
    private $subscriptionModels = [];

    /**
     * @var EntityMetadata
     */
    private $entityMetadata;

    /**
     * @var string
     */
    private $defaultProcessor;

    /**
     * @var string
     */
    private $defaultIterator;

    /**
     * @param MetadataPool $metadataPool
     * @param array $subscriptionModels
     * @param string $defaultProcessor
     * @param string $defaultIterator
     */
    public function __construct(
        MetadataPool $metadataPool,
        $subscriptionModels = [],
        string $defaultProcessor = DefaultProcessor::class,
        string $defaultIterator = ChangelogBatchWalker::class
    ) {
        $this->entityMetadata = $metadataPool;
        $this->subscriptionModels = $subscriptionModels;
        $this->defaultProcessor = $defaultProcessor;
        $this->defaultIterator = $defaultIterator;
        parent::__construct($defaultProcessor, $defaultIterator);
    }

    /**
     * Convert child from dom to array
     *
     * @SuppressWarnings(PHPMD.CyclomaticComplexity)
     * @param \DOMNode $childNode
     * @param array $data
     * @return array
     */
    public function convertChild(\DOMNode $childNode, $data)
    {
        switch ($childNode->nodeName) {
            case 'subscriptions':
                /** @var $subscription \DOMNode */
                foreach ($childNode->childNodes as $subscription) {
                    if ($subscription->nodeType != XML_ELEMENT_NODE || $subscription->nodeName != 'table') {
                        continue;
                    }
                    $name = $this->getAttributeValue($subscription, 'name');
                    $configColumn = $this->getAttributeValue($subscription, 'entity_column');
                    $column = $configColumn;

                    if (array_key_exists($name, $this->subscriptionModels)) {
                        $subscriptionclass = $this->subscriptionModels[$name];
                        $metadeta = $this->entityMetadata->getMetadata($subscriptionclass);
                        $column = $metadeta->getLinkField();
                    }

                    if (empty($column)) {
                        throw new \InvalidArgumentException(
                            'Column ' . $column . ' does not exist in table ' . $name
                        );
                    }

                    $subscriptionModel = $this->getAttributeValue($subscription, 'subscription_model');

                    if (!empty($subscriptionModel)
                        && !in_array(
                            SubscriptionInterface::class,
                            class_implements(ltrim($subscriptionModel, '\\'))
                        )
                    ) {
                        throw new \InvalidArgumentException(
                            'Subscription model must implement ' . SubscriptionInterface::class
                        );
                    }
                    $data['subscriptions'][$name] = [
                        'name' => $name,
                        'column' => $column,
                        'subscription_model' => $subscriptionModel,
                        'additional_columns' => $this->getAdditionalColumns($subscription),
                        'processor' => $this->getAttributeValue($subscription, 'processor')
                            ?: $this->defaultProcessor
                    ];
                }
                break;
        }
        return $data;
    }

    /**
     * Retrieve additional columns of subscription table
     *
     * @param \DOMNode $subscription
     * @return array
     */
    private function getAdditionalColumns(\DOMNode $subscription): array
    {
        $additionalColumns = [];
        foreach ($subscription->childNodes as $childNode) {
            if ($childNode->nodeType != XML_ELEMENT_NODE || $childNode->nodeName != 'additionalColumns') {
                continue;
            }

            foreach ($childNode->childNodes as $columnNode) {
                if ($columnNode->nodeName !== 'column') {
                    continue;
                }

                $additionalColumns[$this->getAttributeValue($columnNode, 'name')] = [
                    'name' => $this->getAttributeValue($columnNode, 'name'),
                    'cl_name' => $this->getAttributeValue($columnNode, 'cl_name'),
                    'constant' => $this->getAttributeValue($columnNode, 'constant'),
                ];
            }
        }

        return $additionalColumns;
    }
}
