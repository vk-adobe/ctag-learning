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
    'mageUtils',
    'rjsResolver',
    'mage/translate',
    'mage/utils/wrapper',
    'uiRegistry',
    'uiLayout',
    'Magento_Ui/js/dynamic-rows/dynamic-rows',
    'Magento_Ui/js/lib/validation/validator'
], function (_, utils, resolver, $t, wrapper, uiRegistry, layout, uiComponent, uiValidator) {
    'use strict';

    window.categoryPermissionsTabData = window.categoryPermissionsTabData || {};

    return uiComponent.extend({
        defaults: {
            duplicateValidationMessage: $t('You already have a permission with this scope.'),
            identificationProperty: 'id',
            disabled: !!window.categoryPermissionsTabData.isReadOnly,
            _uniqueIndexCache: {},
            uniqueFields: [],
            changedProperty: '_changed',
            sortedRecordData: [],
            sizesConfig: {
                component: 'Magento_Ui/js/grid/paging/sizes',
                name: '${ $.name }_sizes',
                options: {
                    '20': {
                        value: 20,
                        label: 20
                    },
                    '30': {
                        value: 30,
                        label: 30
                    },
                    '50': {
                        value: 50,
                        label: 50
                    },
                    '100': {
                        value: 100,
                        label: 100
                    },
                    '200': {
                        value: 200,
                        label: 200
                    }
                },
                storageConfig: {
                    provider: '${ $.storageConfig.provider }',
                    namespace: '${ $.storageConfig.namespace }'
                },
                enabled: false
            },
            links: {
                options: '${ $.sizesConfig.name }:options',
                pageSize: '${ $.sizesConfig.name }:value'
            },
            listens: {
                'pageSize': 'onPageSizeChange'
            },
            modules: {
                sizes: '${ $.sizesConfig.name }'
            }
        },

        /**
         * @inheritdoc
         */
        initialize: function () {
            let self = this;

            this._super()
                .initSizes();

            uiValidator.addRule(
                'validate-unique-category-permission',
                function (value, params, data) {
                    return !data || data.isUnique !== false;
                },
                this.duplicateValidationMessage
            );

            uiRegistry.async(this.provider)(function (provider) {
                provider.client.save = wrapper.wrapSuper(provider.client.save, function () {
                    let args = self.beforeSaveHandler.apply(self, arguments);

                    if (args !== false) {
                        this._super.apply(this, args);
                    }
                });
            });

            return this;
        },

        /**
         * Initializes sizes component.
         *
         * @returns {Object} Chainable.
         */
        initSizes: function () {
            if (this.sizesConfig.enabled) {
                layout([this.sizesConfig]);
            }

            return this;
        },

        /**
         * @inheritdoc
         */
        initObservable: function () {
            this._super()
                .track([
                    'pageSize'
                ]);

            return this;
        },

        /**
         * @inheritdoc
         */
        initChildren: function () {
            this.showSpinner(true);
            this.getChildItems(this.sortedRecordData).forEach(function (entry) {
                this.addChild(entry[0], entry[1]);
            }, this);
            this._refreshUniqueIndexCache();
            return this;
        },

        /**
         * @inheritdoc
         */
        createHeaderTemplate: function (prop) {
            const data = this._super();

            data.visible(data.visible() && prop.formElement !== 'hidden');
            return data;
        },

        /**
         * @inheritdoc
         */
        initElement: function (elem) {
            this._super();
            elem.disabled(elem.disabled() || this.disabled());

            return this;
        },

        /**
         * @inheritdoc
         */
        deleteHandler: function (index, id) {
            this.processingDeleteRecord(index, id);
        },

        /**
         * @inheritdoc
         */
        setClasses: function (data) {
            this._super(data);
            return _.extend({}, data.additionalClasses, {
                _disabled: false
            });
        },

        /**
         * @inheritdoc
         */
        reinitRecordData: function () {
            // Override parent method to prevent it from removing records marked as deleted from recordData
        },

        /**
         * @inheritdoc
         */
        processingAddChild: function (ctx, index, prop) {
            let template = {},
                child;

            this.bubble('addChild', false);

            // if the current page is not the first one, switch to the first page before adding a new record
            if (~~this.currentPage() !== 1) {
                this.currentPage(1);
            }

            this.showSpinner(true);

            index = index || _.isNumber(index) ? index : this.recordData().length;
            prop = prop || _.isNumber(prop) ? prop : index;

            _.extend(template, this.templates.record, {
                recordId: prop,
                sortOrder: 0
            });

            child = utils.template(template, {
                collection: this,
                index: index
            });

            layout([child]);

            return this;
        },

        /**
         * @inheritdoc
         */
        checkSpinner: function (elems) {
            // Stop showing spinner if there are more records than the page size
            // which is due to the new records added to the page
            if (elems && elems.length > this.pageSize) {
                this.showSpinner(false);
            } else {
                this._super();
            }
        },

        /**
         * @inheritdoc
         */
        parsePagesData: function (data) {
            let reorderedData = [];

            this.sortedRecordData = [];

            // sort records data in descendant order to show last records first
            // and remove deleted records
            for (let i = data.length; i >= 0; i--) {
                if (data[i] && data[i][this.deleteProperty] !== this.deleteValue) {
                    this.sortedRecordData.push([data[i], i]);
                    reorderedData.push(data[i]);
                }
            }

            this._super(reorderedData);
        },

        /**
         * @inheritdoc
         */
        setInitialProperty: function () {
            // Unnecessary and affects performance
            return this;
        },

        /**
         * Handler for update event
         *
         * @param {Boolean} state
         * @param {Object|undefined} elem
         */
        onChildrenUpdate: function (state, elem) {
            let recordsData;

            if (elem) {
                recordsData = this.recordData();
                recordsData[elem.index][this.changedProperty] = this.getChangedElems(elem.elems()).length > 0;
                this.recordData(recordsData);
            }
            return this;
        },

        /**
         * @inheritdoc
         */
        setDefaultState: function () {
            // Unnecessary and affects performance
            return this;
        },

        /**
         * @inheritdoc
         */
        checkDefaultState: function () {
            // Unnecessary and affects performance
            return this;
        },

        /**
         * Handles changes of the page size.
         */
        onPageSizeChange: function () {
            resolver(function () {
                if (this.elems().length) {
                    this.reload();
                }
            }, this);
        },

        /**
         * Preprocess permission data before save.
         *
         * Returns modifier arguments for provider.client.save method or false if the data should not be saved.
         *
         * @returns {Boolean|Array}
         */
        beforeSaveHandler: function () {
            let self = this,
                args = Array.prototype.slice.call(arguments),
                data = args[0],
                dataShallowCopy;

            if (self.source.get(self.dataScope) === data
                && data.hasOwnProperty(self.index)
                && _.isArray(data[self.index])
            ) {
                // Create a shallow copy of the data to avoid modifying the original data
                dataShallowCopy = _.extend({}, data);
                // Remove unchanged records from the data
                dataShallowCopy[self.index] = _.filter(
                    dataShallowCopy[self.index],
                    record => record && (
                        !record[self.identificationProperty] // is a new record
                        || record[self.identificationProperty] // is an existing record and ...
                        && (
                            record[self.changedProperty] === true // is a changed record
                            || record[self.deleteProperty] === self.deleteValue // is a deleted record
                        )
                    )
                );
                args[0] = dataShallowCopy;
            }
            return args;
        },

        /**
         * Loads permissions data into the grid when category permissions section is expanded.
         */
        loadPermissions: function () {
            const initialRecordData = window.categoryPermissionsTabData.permissions;

            if (_.isArray(initialRecordData) && initialRecordData.length > 0) {
                this.recordData(initialRecordData);
                this.reload();
            }
        },

        /**
         * Refreshes unique index cache.
         *
         * @private
         */
        _refreshUniqueIndexCache: function () {
            let self = this,
                ignoreIndexes = self.getChildItems(this.sortedRecordData).map(entry => entry[1]);

            self.uniqueIndexCache = {};

            this.recordData.each(function (data, index) {
                let uniqueKeyArr = [],
                    uniqueKeyStr;

                if (data[self.deleteProperty] === self.deleteValue || ignoreIndexes.indexOf(index) !== -1) {
                    // ignore deleted records and records on the current page
                    return;
                }

                self.uniqueFields.forEach(function (fieldName) {
                    if (data[fieldName] !== '' && data[fieldName] !== undefined) {
                        uniqueKeyArr.push(data[fieldName]);
                    }
                });

                if (self.uniqueFields.length === uniqueKeyArr.length) {
                    uniqueKeyStr = uniqueKeyArr.join('_');
                    if (!self.uniqueIndexCache[uniqueKeyStr]) {
                        self.uniqueIndexCache[uniqueKeyStr] = 1;
                    } else {
                        self.uniqueIndexCache[uniqueKeyStr]++;
                    }
                }
            });
        },

        /**
         * Validates unique fields.
         *
         * @param {Object} changedElem
         */
        validateUnique: function (changedElem) {
            let self = this,
                duplicates = {};

            if (!self.uniqueFields.includes(changedElem.index)) {
                return;
            }

            this.elems.each(function (record) {
                let uniqueKeyArr = [],
                    uniqueKeyStr,
                    elems;

                elems = self.uniqueFields.map((child) => uiRegistry.get(record.name + '.' + child));

                elems.forEach(function (childElem) {
                    if (childElem && childElem.value() !== '') {
                        uniqueKeyArr.push(childElem.value());
                    }
                });

                if (self.uniqueFields.length === uniqueKeyArr.length) {
                    uniqueKeyStr = uniqueKeyArr.join('_');
                    duplicates[uniqueKeyStr] = duplicates[uniqueKeyStr] || [];
                    duplicates[uniqueKeyStr] = duplicates[uniqueKeyStr].concat([elems]);
                }
            });

            _.each(duplicates, function (duplicate, key) {
                let isUnique = true;

                if (duplicate.length > 1 || self.uniqueIndexCache[key]) {
                    isUnique = false;
                }
                duplicate.forEach(function (elems) {
                    let changed = elems.indexOf(changedElem) !== -1;

                    elems.forEach(function (elem) {
                        if (elem.validationParams && elem.validationParams.isUnique === false || elem === changedElem) {
                            elem.validationParams = elem.validationParams || {};
                            // show the unique validation message only for the changed element
                            _.extend(
                                elem.validationParams,
                                {isUnique: elem !== changedElem && changed ? true : isUnique}
                            );
                            elem.validate();
                        }
                    });
                });
            });
        }
    });
});
