/**
 * Copyright © Magento, Inc. All rights reserved.
 * See COPYING.txt for license details.
 */
define([
    'jquery',
    'underscore',
    'mage/utils/wrapper',
    'Magento_Checkout/js/checkout-data'
], function (
    $,
    _,
    wrapper,
    checkoutData
) {
    'use strict';

    return function (checkoutDataResolver) {
        function isGetShippingAddressDataEmpty() {
            return !checkoutData.getShippingAddressFromData() &&
                window.checkoutConfig.shippingAddressFromData;
        }

        function isGiftShippingAddressDataEmpty(giftRegistryShippingAddressData) {
            return !_.isEmpty(giftRegistryShippingAddressData) &&
                giftRegistryShippingAddressData.length !== 0;
        }

        checkoutDataResolver.resolveShippingAddress = wrapper.wrapSuper(
            checkoutDataResolver.resolveShippingAddress,
            function () {
                var giftRegistryShippingAddressData = $.extend(
                        true,
                        {},
                        window.checkoutConfig.giftRegistry.giftRegistryShippingAddress
                    ),
                    addressData = [];

                if (!window.checkoutConfig.giftRegistry.available
                    || !window.checkoutConfig.giftRegistry.id
                    || !window.checkoutConfig.giftRegistry.giftRegistryShippingAddress
                ) {
                    return this._super();
                }

                $.each(giftRegistryShippingAddressData, function (key, value) {
                    if (giftRegistryShippingAddressData.hasOwnProperty(key)
                        && !_.isEmpty(value)
                    ) {
                        if (key === 'street') {
                            addressData[key] = Object.assign(
                                {},
                                value.split('\n')
                            );
                        } else {
                            addressData[key] = value;
                        }
                    }
                });

                if (isGetShippingAddressDataEmpty() ||
                    isGiftShippingAddressDataEmpty(giftRegistryShippingAddressData)
                ) {
                    checkoutData.setShippingAddressFromData(addressData);
                }
                this._super();
            });

        return checkoutDataResolver;
    };
});
