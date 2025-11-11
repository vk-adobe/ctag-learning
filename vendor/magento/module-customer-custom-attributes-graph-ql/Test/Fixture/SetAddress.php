<?php
/**
 * ADOBE CONFIDENTIAL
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
 */
declare(strict_types=1);

namespace Magento\CustomerCustomAttributesGraphQl\Test\Fixture;

use Magento\Framework\DataObject;
use Magento\Framework\Exception\InputException;
use Magento\Framework\Exception\NoSuchEntityException;
use Magento\Quote\Api\BillingAddressManagementInterface;
use Magento\Quote\Api\Data\AddressInterface;
use Magento\TestFramework\Fixture\DataFixtureInterface;

class SetAddress implements DataFixtureInterface
{
    /**
     * @param AddressInterface $address
     * @param BillingAddressManagementInterface $billingAddressManagement
     */
    public function __construct(
        private AddressInterface $address,
        private BillingAddressManagementInterface $billingAddressManagement,
    ) {
    }

    /**
     * {@inheritdoc}
     * @param array $data Parameters
     * <pre>
     *    $data = [
     *      'cart_id' => (int) Cart ID. Required.
     *      'custom_attribute' => (array)
     *    ]
     * </pre>
     * @throws NoSuchEntityException|InputException
     */
    public function apply(array $data = []): ?DataObject
    {
        $this->address
            ->setFirstname('Betsy')
            ->setLastname('Parker')
            ->setStreet(['1079 Rocky Road'])
            ->setCity('Philadelphia')
            ->setCountryId('US')
            ->setRegionId(51)
            ->setPostcode('19107')
            ->setTelephone('215-629-9720');

        if (isset($data['custom_attribute'])) {
            foreach ($data['custom_attribute'] as $attribute) {
                $attributeValue = $attribute['value'];
                $this->address->setCustomAttribute(
                    $attribute['attribute_code'],
                    (is_array($attributeValue)) ? implode(',', $attributeValue) : $attributeValue
                );
            }
        }
        $this->billingAddressManagement->assign($data['cart_id'], $this->address, $data['use_for_shipping']);
        return null;
    }
}
