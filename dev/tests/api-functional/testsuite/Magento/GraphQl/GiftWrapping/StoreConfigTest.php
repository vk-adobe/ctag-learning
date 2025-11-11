<?php
/**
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

namespace Magento\GraphQl\GiftWrapping;

use Exception;
use Magento\TestFramework\Fixture\Config;
use Magento\TestFramework\TestCase\GraphQlAbstract;

class StoreConfigTest extends GraphQlAbstract
{
    /**
     * @throws Exception
     */
    #[
        Config('sales/gift_options/printed_card_price', 5),
    ]
    public function testStoreConfig()
    {
        $this->assertEquals(
            [
                'storeConfig' => [
                    'printed_card_priceV2' => [
                        'value' => 5,
                        'currency' => 'USD',
                    ],
                ],
            ],
            $this->graphQlQuery($this->getStoreConfigQuery())
        );
    }

    /**
     * Generates storeConfig query requesting the configuration value for printed_card_priceV2
     *
     * @return string
     */
    private function getStoreConfigQuery(): string
    {
        return <<<QUERY
        {
            storeConfig {
                printed_card_priceV2 {
                    value
                    currency
                }
          }
        }
        QUERY;
    }
}
