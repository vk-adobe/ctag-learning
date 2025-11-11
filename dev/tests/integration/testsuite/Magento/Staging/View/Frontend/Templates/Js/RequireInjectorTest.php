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

namespace Magento\Staging\View\Frontend\Templates\Js;

use Magento\Framework\App\ObjectManager;
use Magento\Framework\View\Result\Page;
use Magento\Staging\Model\Update\VersionHistory;
use Magento\Staging\Model\VersionHistoryInterface;
use Magento\TestFramework\Helper\Bootstrap;
use Magento\Framework\View\Result\PageFactory;
use PHPUnit\Framework\TestCase;

class RequireInjectorTest extends TestCase
{
    /**
     * @var VersionHistoryInterface
     */
    private $versionHistory;

    /**
     * @var ObjectManager
     */
    private $objectManager;

    /**
     * @var Page
     */
    private $page;

    protected function setUp(): void
    {
        parent::setUp();

        $this->objectManager = Bootstrap::getObjectManager();
        $this->page = $this->objectManager->get(PageFactory::class)->create();
        $this->versionHistory = $this->objectManager->get(VersionHistory::class);
    }

    /**
     * Test case for InvalidCharacterInRequireInjector.Phtml
     *
     * @magentoAppArea frontend
     */
    public function testScriptTagDoesNotContainInvalidCharacter()
    {
        $this->preparePage();
        $this->versionHistory->setCurrentId(2);
        $block = $this->page->getLayout()->getBlock('top.search.staging');
        $this->assertNotFalse($block);
        $html = $block->toHtml();
        $this->assertStringNotContainsString(
            'require(["quickSearch"]>,',
            $html,
            'The script tag contains an invalid character ">"'
        );
    }

    /**
     * Prepare page before render.
     *
     * @return void
     */
    private function preparePage(): void
    {
        $this->page->addHandle([
            'default',
            'customer_account',
        ]);
        $this->page->getLayout()->generateXml();
    }
}
