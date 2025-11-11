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
    'Magento_Ui/js/form/element/checkbox-set'
], function (_, uiComponent) {
    'use strict';

    window.categoryPermissionsTabData = window.categoryPermissionsTabData || {};

    return uiComponent.extend({
        defaults: {
            grantCode: null,
            disableValue: '-2',
            parentPermissionLabel: '',
            parentPermissions: {},
            websiteId: null,
            customerGroupId: null,
            imports: {
                onWebsiteChanged: '${ $.parentName }.website_id:value',
                onCustomerGroupChanged: '${ $.parentName }.customer_group_id:value'
            },
            modules: {
                parentComponent: '${ $.parentName }'
            }
        },

        /**
         * @inheritdoc
         */
        initObservable: function () {
            this._super();
            this.observe(['parentPermissionLabel']);
            return this;
        },

        /**
         * Toggle disabled state
         *
         * @param {String} value
         */
        toggleDisabled: function (value) {
            if (value === this.disableValue || this.parentComponent() && this.parentComponent().disabled()) {
                this.disabled(true);
            } else {
                this.disabled(false);
            }
        },

        /**
         * Listens to website_id value change
         *
         * @param value
         */
        onWebsiteChanged: function (value) {
            this.websiteId = value;
            this.updatePermissions();
        },

        /**
         * Listens to customer_group_id value change
         *
         * @param value
         */
        onCustomerGroupChanged: function (value) {
            this.customerGroupId = value;
            this.updatePermissions();
        },

        /**
         * Update parent permissions label
         */
        updatePermissions: function () {
            let parentPermission,
                websiteId = this.websiteId,
                customerGroupId = this.customerGroupId,
                parentPermissions = window.categoryPermissionsTabData.parentPermissions || {};

            if (websiteId === '' || websiteId === null) {
                websiteId = -1;
            }

            if (customerGroupId === '' || customerGroupId === null) {
                customerGroupId = -1;
            }

            parentPermission = parentPermissions[websiteId + '_' + customerGroupId];

            if (parentPermission && this.grantCode && parentPermission.hasOwnProperty(this.grantCode)) {
                this.parentPermissionLabel(this.getOption(parentPermission[this.grantCode]).secondaryLabel);
            } else {
                this.parentPermissionLabel('');
            }
        }
    });
});
