<?php
/**
 * ADOBE CONFIDENTIAL
 *
 * Copyright 2025 Adobe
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
 */
declare(strict_types=1);

namespace Magento\GraphQl\CatalogPermissions;

use Magento\TestFramework\TestCase\GraphQlAbstract;

class GetRelatedProductsTestWithCatalogPermissions extends GraphQlAbstract
{
    /**
     * Check that disabled products are not listed with enabled catalog permissions
     *
     * @magentoApiDataFixture Magento/Catalog/_files/products_related_disabled.php
     * @magentoConfigFixture default_store cataloginventory/options/show_out_of_stock 1
     * @magentoConfigFixture default_store catalog/magento_catalogpermissions/enabled 1
     * @magentoConfigFixture default_store catalog/magento_catalogpermissions/grant_catalog_category_view 1
     * @magentoConfigFixture default_store catalog/magento_catalogpermissions/grant_catalog_product_price 1
     * @magentoConfigFixture default_store catalog/magento_catalogpermissions/grant_checkout_items 1
     */
    public function testQueryDisableRelatedProductWithShowOutOfStock()
    {
        $productSku = 'simple_with_cross';

        $query = <<<QUERY
{
    products(filter: {sku: {eq: "{$productSku}"}})
    {
        items {
            related_products
            {
                sku
                name
                url_key
            }
        }
    }
}
QUERY;
        $response = $this->graphQlQuery($query);

        self::assertArrayHasKey('products', $response);
        self::assertArrayHasKey('items', $response['products']);
        self::assertCount(1, $response['products']['items']);
        self::assertArrayHasKey(0, $response['products']['items']);
        self::assertArrayHasKey('related_products', $response['products']['items'][0]);
        $relatedProducts = $response['products']['items'][0]['related_products'];
        self::assertCount(0, $relatedProducts);
    }
}
