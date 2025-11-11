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
    'Magento_Ui/js/form/element/ui-select'
], function (_, Select) {
    'use strict';

    return Select.extend({
        defaults: {
            showPath: false
        },

        /**
         * @inheritdoc
         */
        initConfig: function (config) {
            let options = config.options;

            _.extend(config, {
                options: config.options.slice(0, config.pageLimit || this.constructor.defaults.pageLimit)
            });
            this._super();
            this.cacheOptions.plain = options;
            this.allOptions = options;

            return this;
        },

        /**
         * @inheritdoc
         */
        toggleOptionSelected: function (data) {
            this._super(
                _.extend(
                    {},
                    data,
                    {value: parseInt(data.value, 10) === data.value ? String(data.value) : data.value}
                )
            );

            return this;
        },

        /**
         * @inheritdoc
         */
        processRequest: function (searchKey, page) {
            let filteredArray,
                offset;

            if (this.searchUrl) {
                this._super();
            }

            this.loading(true);
            searchKey = searchKey.trim().toLowerCase();
            this.currentSearchKey = searchKey;
            filteredArray = searchKey.length ? this._getFilteredArray(this.allOptions, searchKey) : this.allOptions;
            offset = (~~page - 1) * this.pageLimit;
            this.success({
                options: filteredArray.slice(offset, offset + this.pageLimit),
                total: filteredArray.length
            });
            this.complete(searchKey, page);
        },

        /**
         * @inheritdoc
         */
        addLastElement: function () {
            if (this.searchOptions) {
                return false;
            }

            return this._super();
        },

        /**
         * @inheritdoc
         */
        onUpdate: function () {
            this._super();
            this.selectedOptions = null;
        },

        /**
         * @inheritdoc
         */
        setCachedSearchResults: function () {
            // there is no need for cache
        },

        /**
         * Get selected element labels
         *
         * @returns {Array} array labels
         */
        getSelected: function () {
            if (!this.selectedOptions) {
                this.selectedOptions = this._super();
            }

            return this.selectedOptions;
        }
    });
});
