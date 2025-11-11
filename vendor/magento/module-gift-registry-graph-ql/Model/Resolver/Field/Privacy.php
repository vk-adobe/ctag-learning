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

use Magento\Framework\Exception\LocalizedException;
use Magento\Framework\GraphQl\Config\Element\Field;
use Magento\Framework\GraphQl\Exception\GraphQlInputException;
use Magento\Framework\GraphQl\Query\EnumLookup;
use Magento\Framework\GraphQl\Query\ResolverInterface;
use Magento\Framework\GraphQl\Schema\Type\ResolveInfo;
use Magento\GiftRegistry\Model\Entity;
use Magento\GiftRegistryGraphQl\Mapper\GiftRegistryDataMapper;

/**
 * Resolves the gift registry privacy
 */
class Privacy implements ResolverInterface
{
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

        /** @var Entity $model */
        $model = $value['model'];

        if ($context->getUserId() === (int) $model->getCustomerId()) {
            $privacy = $this->enumLookup->getEnumValueFromField(
                GiftRegistryDataMapper::GIFT_REGISTRY_PRIVACY_SETTINGS_MAP,
                (string) $model->getData('is_public')
            );

            if (empty($privacy)) {
                throw new LocalizedException(__(
                    'The "%1" giftRegistry doesn\'t have the correct mapped "%2" value.',
                    [
                        $model->getData('label'),
                        'privacy_settings'
                    ]
                ));
            }
        } else {
            throw new LocalizedException(__('The "%1" field is only available for owners.', ['privacy_settings']));
        }

        return $privacy;
    }
}
