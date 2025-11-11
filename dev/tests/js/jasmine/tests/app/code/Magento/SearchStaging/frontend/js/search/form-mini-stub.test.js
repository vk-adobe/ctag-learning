/************************************************************************
 *
 * Copyright 2024 Adobe
 * All Rights Reserved.
 *
 * ************************************************************************
 */
define([
    'jquery',
    'Magento_SearchStaging/js/search/form-mini-stub'
], function ($, quickSearch) {
    'use strict';

    var options = {
            minSearchLength: 3,
            destinationSelector: '#autocomplete',
            formSelector: '#search-form',
            submitBtn: 'button[type="submit"]',
            url: 'http://example.com/search'
        },
        formHtml = '<form id="search-form">' +
            '<input type="text" id="search-input" />' +
            '<button type="submit">Search</button>' +
            '</form>' +
            '<div id="autocomplete"></div>' +
            '<label id="search-label"></label>';

    describe('Magento_SearchStaging/js/search/form-mini-stub', function () {
        var searchInput, formElement, quickSearchObj;

        beforeEach(function () {
            $(formHtml).appendTo('body');
            searchInput = $('#search-input');
            formElement = $('#search-form');

            quickSearchObj = new quickSearch();
            quickSearchObj.options = options;
            quickSearchObj.element = searchInput;
            quickSearchObj.submitBtn = formElement.find('button[type="submit"]')[0];
        });

        afterEach(function () {
            searchInput.remove();
            formElement.remove();
        });

        it('should enable the submit button when the input value is equal to minSearchLength', function () {
            quickSearchObj.element.val('abd'); // Length is 3, equal to minSearchLength (3)
            quickSearchObj._create();
            quickSearchObj._onPropertyChange();
            expect(quickSearchObj.submitBtn.disabled).toBe(false);
        });

        it('should disable the submit button when the input value is less than minSearchLength', function () {
            quickSearchObj.element.val('ab'); // Length is 2, less than minSearchLength (3)
            quickSearchObj._create();
            quickSearchObj._onPropertyChange();
            expect(quickSearchObj.submitBtn.disabled).toBe(true);
        });
    });
});
