define([
    'underscore',
    'Magento_VisualMerchandiser/js/grid/columns/onoff'
], function (_, Column) {
    'use strict';

    describe('Magento_VisualMerchandiser/js/grid/columns/onoff', function () {
        let column;

        beforeEach(function () {
            column = new Column();
            spyOn(column, 'getIds').and.returnValue([1, 2, 3, 4, 5]);
            column.selected = function () {
                return [];
            };
        });
        it('should assign allIds if it is undefined', function () {
            column.allIds = undefined;
            column.selectAll();
            expect(column.getIds).toHaveBeenCalled();
            expect(column.allIds).toEqual([1, 2, 3, 4, 5]);
        });
        it('should not reassign allIds if it is already set', function () {
            column.allIds = [6, 7, 8, 9];
            column.selectAll();
            expect(column.getIds).not.toHaveBeenCalled();
            expect(column.allIds).toEqual([6, 7, 8, 9]);
        });
    });
});
