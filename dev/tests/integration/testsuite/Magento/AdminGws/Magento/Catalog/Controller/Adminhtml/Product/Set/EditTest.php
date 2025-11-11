<?php
/************************************************************************
 *
 * ADOBE CONFIDENTIAL
 * ___________________
 *
 * Copyright 2020 Adobe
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

namespace Magento\AdminGws\Magento\Catalog\Controller\Adminhtml\Product\Set;

use Magento\Catalog\Controller\Adminhtml\Product\Set;
use Magento\Catalog\Model\Product;
use Magento\TestFramework\TestCase\AbstractBackendController;

/**
 * @magentoAppArea adminhtml
 * @magentoDataFixture Magento/AdminGws/_files/role_websites_login.php
 */
class EditTest extends AbstractBackendController
{
    /**
     * @var string
     */
    protected $resource = Set::ADMIN_RESOURCE;

    /**
     * @var string
     */
    protected $uri = 'backend/catalog/product_set/edit';

    /**
     * @inheritDoc
     */
    protected function setUp(): void
    {
        parent::setUp();
        $this->uri .= '/id/' . $this->_objectManager->create(Product::class)->getDefaultAttributeSetid();
    }

    /**
     * @inheritDoc
     */
    protected function _getAdminCredentials()
    {
        return [
            'user' => 'admingws_user',
            'password' => 'admingws_password1'
        ];
    }

    /**
     * Test that restricted admin user cannot modify attribute set
     */
    public function testEditButtonsShouldBeAbsent()
    {
        $this->dispatch($this->uri);
        $this->assertEquals(200, $this->getResponse()->getHttpResponseCode());
        $this->assertStringNotContainsString('>Save</', $this->getResponse()->getBody());
        $this->assertStringNotContainsString('Reset', $this->getResponse()->getBody());
        $this->assertStringNotContainsString('Add New', $this->getResponse()->getBody());
        $this->assertStringNotContainsString('Delete Selected Group', $this->getResponse()->getBody());
    }
}
