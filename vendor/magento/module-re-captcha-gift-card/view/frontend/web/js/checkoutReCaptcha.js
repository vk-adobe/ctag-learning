/************************************************************************
 *
 * ADOBE CONFIDENTIAL
 * ___________________
 *
 * Copyright 2023 Adobe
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

define(
    [
        'Magento_ReCaptchaFrontendUi/js/reCaptcha'
    ],
    function (Component) {
        'use strict';

        return Component.extend({
            /**
             * Auto-trigger validation so that ReCaptcha is ready for Quick Checkout
             *
             * @param {Object} parentForm
             * @param {String} widgetId
             */
            initParentForm: function (parentForm, widgetId) {
                window.grecaptcha.execute(widgetId);
                parentForm.find('.action.check').click(function (event) {
                    if (this.getIsInvisibleRecaptcha()) {
                        window.grecaptcha.execute(widgetId);
                        event.preventDefault(event);
                        event.stopImmediatePropagation();
                    }
                }.bind(this));
            },

            /**
             * Recording the token
             *
             * @param {String} token
             */
            reCaptchaCallback: function (token) {
                if (this.getIsInvisibleRecaptcha() && this.tokenField) {
                    this.tokenField.value = token;
                }
            }
        });
    }
);
