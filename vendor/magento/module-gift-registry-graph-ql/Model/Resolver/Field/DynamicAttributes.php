<?php
/************************************************************************
 *
 * ADOBE CONFIDENTIAL
 * ___________________
 *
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
 * ************************************************************************
 */
declare(strict_types=1);

namespace Magento\GiftRegistryGraphQl\Model\Resolver\Field;

use Magento\Framework\Exception\RuntimeException;
use Magento\Framework\GraphQl\Config\Element\Field;
use Magento\Framework\GraphQl\Exception\GraphQlInputException;
use Magento\Framework\GraphQl\Query\EnumLookup;
use Magento\Framework\GraphQl\Query\ResolverInterface;
use Magento\Framework\GraphQl\Schema\Type\ResolveInfo;

/**
 * Resolves the gift registry dynamic attributes
 */
class DynamicAttributes implements ResolverInterface
{
    /**
     * Dynamic Attributes Group
     */
    public const DYNAMIC_ATTRIBUTE_GROUP = 'GiftRegistryDynamicAttributeGroup';

    /**
     * @var EnumLookup
     */
    private $enumLookup;

    /**
     * @param EnumLookup $enumLookup
     */
    public function __construct(EnumLookup $enumLookup)
    {
        $this->enumLookup = $enumLookup;
    }

    /**
     * @inheritdoc
     */
    public function resolve(
        Field $field,
        $context,
        ResolveInfo $info,
        ?array $value = null,
        ?array $args = null
    ) {
        if (!isset($value['model'])) {
            throw new GraphQlInputException(__('"%1" value should be specified', ['model']));
        }

        $model = $value['model'];
        $attributes = [];

        foreach ($model->getRegistryAttributes() as $code => $metaAttribute) {
            if ($value = $model->getFieldValue($code)) {
                $attributes[] = [
                    'code' => $code,
                    'label' => $metaAttribute['label'],
                    'value' => $value,
                    'group' => $this->getGroupName($metaAttribute['group']),
                ];
            }
        }

        return $attributes;
    }

    /**
     * Get attribute group name
     *
     * @param string $group
     *
     * @return string
     *
     * @throws RuntimeException
     */
    private function getGroupName(string $group): string
    {
        return $this->enumLookup->getEnumValueFromField(
            self::DYNAMIC_ATTRIBUTE_GROUP,
            $group
        );
    }
}
