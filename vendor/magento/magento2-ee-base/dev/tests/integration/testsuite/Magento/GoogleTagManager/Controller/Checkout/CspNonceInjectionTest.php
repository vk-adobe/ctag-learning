<?php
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
declare(strict_types=1);

namespace Magento\GoogleTagManager\Controller\Checkout;

use Magento\Csp\Helper\CspNonceProvider;
use Magento\Framework\Escaper;
use Magento\TestFramework\TestCase\AbstractController;

/**
 * Test that the nonce global variable is injected into the page
 *
 * @magentoAppArea frontend
 */
class CspNonceInjectionTest extends AbstractController
{
    /**
     * @var Escaper
     */
    private $escaper;

    /**
     * @var CspNonceProvider
     */
    private $cspNonceProvider;

    protected function setUp(): void
    {
        parent::setUp();
        $this->escaper = $this->_objectManager->get(Escaper::class);
        $this->cspNonceProvider = $this->_objectManager->get(CspNonceProvider::class);
    }

    /**
     * Test that the correct nonce is injected into the page
     *
     * @magentoConfigFixture current_store google/analytics/active 1
     * @magentoConfigFixture current_store google/analytics/type tag_manager
     * @magentoConfigFixture current_store google/analytics/container_id container_id
     */
    public function testOverviewAction()
    {
        $cspNonce = $this->cspNonceProvider->generateNonce();
        $escapedCspNonce = $this->escaper->escapeJs($cspNonce);

        $this->dispatch('/');
        $html = $this->getResponse()->getBody();

        $ethalonScript = <<<HTML
<script type="text/x-magento-init">
    {
        "*": {
            "nonceInjector": {
                "nonce": "{$escapedCspNonce}"
        }
    }
}
</script>
HTML;
        $this->assertStringContainsString($ethalonScript, $html);
    }
}
