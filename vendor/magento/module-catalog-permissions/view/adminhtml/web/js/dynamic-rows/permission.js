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
    'uiRegistry',
    'Magento_Ui/js/dynamic-rows/record'
], function (uiRegistry, uiComponent) {
    'use strict';

    return uiComponent.extend({
        defaults: {
            disabled: false,
            listens: {
                disabled: 'setDisabled'
            }
        },

        /**
         * @inheritdoc
         */
        initElement: function (elem) {
            let self = this;

            this._super();
            elem.disabled(elem.disabled() || this.disabled());
            uiRegistry.async(this.parentName)(function (parentComponent) {
                elem.on('update', function (state) {
                    parentComponent.onChildrenUpdate(state, self);
                    parentComponent.validateUnique(elem);
                });
            });

            return this;
        }
    });
});
