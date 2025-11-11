/**
 * Copyright 2024 Adobe
 * All Rights Reserved.
 */

/* eslint-disable max-nested-callbacks */
define([
    'squire'
], function (Squire) {
    'use strict';

    describe('Magento_AdvancedCheckout/addbysku', function () {
        let model,
            productConfigureOriginal,
            injector = new Squire(),
            mocks = {
                'Magento_Catalog/catalog/product/composite/configure': jasmine.createSpy()
            };

        beforeEach(function (done) {
            injector.mock(mocks);
            injector.require(['Magento_AdvancedCheckout/addbysku'], function () {
                productConfigureOriginal = window.productConfigure;
                window.productConfigure = {};
                done();
            });
        });
        afterEach(function () {
            model = null;
            window.productConfigure = productConfigureOriginal;
            try {
                injector.clean();
                injector.remove();
            } catch (e) {
            }
        });

        describe('formKeyPress', function () {
            let initializeOriginal;

            beforeEach(function () {
                initializeOriginal = window.AddBySku.prototype.initialize;
                // Mock the initialize method to avoid calling the actual method
                window.AddBySku.prototype.initialize = jasmine.createSpy('AddBySku.initialize');
                model = new window.AddBySku();
            });
            afterEach(function () {
                window.AddBySku.prototype.initialize = initializeOriginal;
                initializeOriginal = null;
            });
            it('should submit the form on enter key press and stop immediate propagation', function () {
                const event = new KeyboardEvent('keypress', {
                        key: 'Enter',
                        code: 'Enter',
                        keyCode: 13,
                        which: 13,
                        bubbles: true,
                        cancelable: true
                    }),
                    inputElement = document.createElement('input');

                inputElement.dispatchEvent(event);

                model.submitSkuForm = jasmine.createSpy('AddBySku.submitSkuForm');
                // register multiple event listeners
                inputElement.addEventListener('keypress', model.formKeyPress.bind(model));
                inputElement.addEventListener('keypress', model.formKeyPress.bind(model));
                inputElement.dispatchEvent(event);
                expect(model.submitSkuForm).toHaveBeenCalledTimes(1);
                expect(event.defaultPrevented).toBeTrue();
            });
            it('should not submit the form on key press different from enter', function () {
                const event = new KeyboardEvent('keypress', {
                        key: '1',
                        code: 'Digit1',
                        keyCode: 49,
                        which: 49,
                        bubbles: true,
                        cancelable: true
                    }),
                    inputElement = document.createElement('input');

                inputElement.dispatchEvent(event);

                model.submitSkuForm = jasmine.createSpy('AddBySku.submitSkuForm');
                // register multiple event listeners
                inputElement.addEventListener('keypress', model.formKeyPress.bind(model));
                inputElement.addEventListener('keypress', model.formKeyPress.bind(model));
                inputElement.dispatchEvent(event);
                expect(model.submitSkuForm).not.toHaveBeenCalled();
                expect(event.defaultPrevented).toBeFalse();
            });
        });
    });
});
