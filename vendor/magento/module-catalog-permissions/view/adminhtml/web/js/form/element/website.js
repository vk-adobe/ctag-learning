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
define([
    'underscore',
    'uiRegistry',
    'Magento_Ui/js/form/element/select'
], function (_, uiRegistry, uiComponent) {
    'use strict';

    window.categoryPermissionsTabData = window.categoryPermissionsTabData || {};
    window.categoryPermissionsTabData.additionalData = window.categoryPermissionsTabData.additionalData || {};

    return uiComponent.extend({

        /**
         * @inheritdoc
         */
        initialize: function () {
            let allowedWebsiteIds = window.categoryPermissionsTabData.additionalData.limited_website_ids || [];

            this._super();

            if (allowedWebsiteIds.length < 1) {
                return this;
            }

            allowedWebsiteIds = allowedWebsiteIds.map(value => parseInt(value, 10));

            if (this.value() && allowedWebsiteIds.indexOf(parseInt(this.value(), 10)) === -1) {
                uiRegistry.async(this.parentName)(function (parentComponent) {
                    parentComponent.disabled(true);
                });
            } else {
                this.setOptions(
                    _.filter(
                        this.options(),
                        option => option.value === '' || allowedWebsiteIds.indexOf(parseInt(option.value, 10)) !== -1
                    )
                );
            }

            return this;
        }
    });
});
