<?php
/**
 * Copyright © Magento, Inc. All rights reserved.
 * See COPYING.txt for license details.
 */
namespace Magento\CatalogStaging\Controller\Adminhtml\Product;

use Magento\Catalog\Api\Data\ProductInterface;
use Magento\Catalog\Model\ProductRepository;
use Magento\Catalog\Model\ResourceModel\Product as ProductResourceModel;
use Magento\Catalog\Model\ResourceModel\Product\Collection as ProductCollection;
use Magento\Catalog\Test\Fixture\Product as ProductFixture;
use Magento\CatalogStaging\Test\Fixture\ProductUpdate as ProductUpdateFixture;
use Magento\Eav\Model\AttributeRepository;
use Magento\Framework\Exception\NoSuchEntityException;
use Magento\Framework\Serialize\Serializer\Json;
use Magento\Staging\Model\ResourceModel\Db\ReadEntityVersion;
use Magento\Staging\Test\Fixture\Update as UpdateFixture;
use Magento\TestFramework\Fixture\DataFixture;
use Magento\TestFramework\Fixture\DataFixtureStorageManager;

/**
 * @magentoAppArea adminhtml
 * @SuppressWarnings(PHPMD.NumberOfChildren)
 * @SuppressWarnings(PHPMD.CouplingBetweenObjects)
 */
class SaveTest extends \Magento\TestFramework\TestCase\AbstractController
{
    /**
     * @var \Magento\Backend\Model\Auth\Session
     */
    protected $session;

    /**
     * @var \Magento\Backend\Model\Auth
     */
    protected $auth;

    /**
     * The resource used to authorize action
     *
     * @var string
     */
    protected $resource = null;

    /**
     * The uri at which to access the controller
     *
     * @var string
     */
    protected $uri = null;

    /**
     * @var ProductRepository
     */
    protected $productRepository;

    /**
     * @var \Magento\Staging\Model\VersionManager
     */
    private $versionManager;

    /**
     * @var int
     */
    private $currentVersionId;

    /**
     * @var int
     */
    protected $updateVersion;

    /**
     * @var \Magento\Staging\Model\VersionHistoryInterface
     */
    private $versionHistory;

    /**
     * SetUp restoreFromDbDump
     *
     * @return void
     */
    public static function setUpBeforeClass(): void
    {
        parent::setUpBeforeClass();
        \Magento\TestFramework\Helper\Bootstrap::getInstance()->getBootstrap()
            ->getApplication()
            ->getDbInstance()
            ->restoreFromDbDump();
    }

    /**
     * SetUp
     *
     * @return void
     */
    protected function setUp(): void
    {
        parent::setUp();

        $this->_objectManager->get(\Magento\Backend\Model\UrlInterface::class)->turnOffSecretKey();

        $this->productRepository = $this->_objectManager->get(ProductRepository::class);
        $this->versionManager = $this->_objectManager->get(\Magento\Staging\Model\VersionManager::class);
        $this->currentVersionId = $this->versionManager->getCurrentVersion()->getId();
        $this->auth = $this->_objectManager->get(\Magento\Backend\Model\Auth::class);
        $this->session = $this->auth->getAuthStorage();
        $credentials = $this->getAdminCredentials();
        $this->auth->login($credentials['user'], $credentials['password']);
        $this->_objectManager->get(\Magento\Security\Model\Plugin\Auth::class)->afterLogin($this->auth);
        $this->versionHistory = $this->_objectManager->get(\Magento\Staging\Model\VersionHistoryInterface::class);
    }

    /**
     * Get credentials to login admin user
     *
     * @return array
     */
    protected function getAdminCredentials()
    {
        return [
            'user' => \Magento\TestFramework\Bootstrap::ADMIN_NAME,
            'password' => \Magento\TestFramework\Bootstrap::ADMIN_PASSWORD
        ];
    }

    public static function tearDownAfterClass(): void
    {
        $db = \Magento\TestFramework\Helper\Bootstrap::getInstance()->getBootstrap()
            ->getApplication()
            ->getDbInstance();
        if (!$db->isDbDumpExists()) {
            throw new \LogicException('DB dump does not exist.');
        }
        $db->restoreFromDbDump();
    }

    /**
     * TearDown
     *
     * @return void
     */
    protected function tearDown(): void
    {
        $this->versionHistory->setCurrentId(\Magento\Staging\Model\VersionManager::MIN_VERSION);
        $this->versionManager->setCurrentVersionId($this->currentVersionId);
        $this->auth->getAuthStorage()->destroy(['send_expire_cookie' => false]);
        $this->auth = null;
        $this->session = null;
        $this->_objectManager->get(\Magento\Backend\Model\UrlInterface::class)->turnOnSecretKey();
        parent::tearDown();
    }

    /**
     * @param array $inputData
     * @param string $dispatch
     *
     * @magentoDbIsolation disabled
     * @magentoDataFixture Magento/CatalogStaging/_files/bundle_product.php
     * @magentoConfigFixture current_store catalog/frontend/flat_catalog_product 1
     * @dataProvider getBundleData
     *
     * @return void
     * @throws NoSuchEntityException
     */
    public function testSaveActionWhenBundleChildHasInfiniteUpdate(array $inputData, string $dispatch): void
    {
        $product = $this->productRepository->get('simple');
        $productId = $product->getId();
        $this->getRequest()->setPostValue($this->getProductData());
        $store = 1;
        $this->dispatch(
            "backend/catalogstaging/product/save/id/{$productId}/type/simple/store/{$store}/set/4/?isAjax=true"
        );
        $product = $this->productRepository->get('simple', true, $store, true);
        $product->setSku('simple1');
        $product->save();

        $inputData['product']['current_store_id'] = $store;
        $this->getRequest()->setPostValue($inputData);
        $this->dispatch($dispatch . $store);

        $this->assertStringContainsString('You saved this product update.', $this->getResponse()->getBody());
    }

    /**
     * Covers MAGETWO-70922
     * @magentoDbIsolation disabled
     * @magentoDataFixture Magento/CatalogStaging/_files/simple_product.php
     */
    public function testExecute()
    {
        $product = $this->productRepository->get('simple');
        $productId = $product->getId();
        $this->getRequest()->setPostValue($this->getProductData());
        $store = 1;
        $this->dispatch(
            "backend/catalogstaging/product/save/id/{$productId}/type/simple/store/{$store}/set/4/?isAjax=true"
        );

        /** @var AttributeRepository $attributeRepository */
        $attributeRepository = $this->_objectManager->get(AttributeRepository::class);
        $priceAttribute = $attributeRepository->get(\Magento\Catalog\Model\Product::ENTITY, 'price');
        $priceAttributeId = $priceAttribute->getAttributeId();

        /** @var \Magento\Framework\EntityManager\MetadataPool $entityMetadataPool */
        $entityMetadataPool = $this->_objectManager->get(\Magento\Framework\EntityManager\MetadataPool::class);
        $productMetadata = $entityMetadataPool->getMetadata(\Magento\Catalog\Api\Data\ProductInterface::class);
        $linkField = $productMetadata->getLinkField();

        /** @var \Magento\Framework\App\ResourceConnection $resourceConnection */
        $resourceConnection = $this->_objectManager->get(\Magento\Framework\App\ResourceConnection::class);
        $connection = $resourceConnection->getConnection();
        $select = $connection->select()->from(
            [
                'cped' => $resourceConnection->getTableName('catalog_product_entity_decimal')
            ],
            [
                'store_id',
                'value'
            ]
        )->joinInner(
            [
                'cpe' => $resourceConnection->getTableName('catalog_product_entity')
            ],
            "cpe.{$linkField} = cped.{$linkField}",
            []
        )->where(
            'attribute_id = ?',
            $priceAttributeId
        )->where(
            'sku = ?',
            'simple'
        );
        $select->setPart('disable_staging_preview', true);
        $data = $connection->query($select)->fetchAll();

        $this->assertEquals(
            [
                0 => ['store_id' => 0, 'value' => 10],
                1 => ['store_id' => 0, 'value' => 7],
            ],
            $data
        );
    }

    /**
     * Get update version
     *
     * @return int
     */
    protected function getUpdateVersion()
    {
        if (!$this->updateVersion) {
            $this->updateVersion = time() + 86400;
        }
        return $this->updateVersion;
    }

    /**
     * Product version data provider
     * @SuppressWarnings(PHPMD.ExcessiveMethodLength)
     * @return array
     */
    protected function getProductData()
    {
        /** @var \Magento\Framework\Data\Form\FormKey $formKey */
        $formKey = $this->_objectManager->get(\Magento\Framework\Data\Form\FormKey::class);
        $startDate = date('c', $this->getUpdateVersion());
        return [
            'product' => [
                'status' => '1',
                'name' => 'ppp',
                'price' => '7',
                'tax_class_id' => '2',
                'quantity_and_stock_status' => [
                    'is_in_stock' => '0',
                    'qty' => '0',
                ],
                'visibility' => '4',
                'is_returnable' => '2',
                'url_key' => 'ppp',
                'meta_title' => 'ppp',
                'meta_keyword' => 'ppp',
                'meta_description' => 'ppp ',
                'msrp_display_actual_price_type' => '0',
                'options_container' => 'container2',
                'gift_message_available' => '0',
                'gift_wrapping_available' => '1',
                'use_config_gift_message_available' => '1',
                'stock_data' => [
                    'item_id' => '6160',
                    'product_id' => '6160',
                    'stock_id' => '1',
                    'qty' => '0',
                    'min_qty' => '0',
                    'use_config_min_qty' => '1',
                    'is_qty_decimal' => '0',
                    'backorders' => '0',
                    'use_config_backorders' => '1',
                    'min_sale_qty' => '1',
                    'use_config_min_sale_qty' => '1',
                    'max_sale_qty' => '10000',
                    'use_config_max_sale_qty' => '1',
                    'is_in_stock' => '0',
                    'low_stock_date' => '2017-07-27 14:40:19',
                    'notify_stock_qty' => '1',
                    'use_config_notify_stock_qty' => '1',
                    'manage_stock' => '1',
                    'use_config_manage_stock' => '1',
                    'stock_status_changed_auto' => '1',
                    'use_config_qty_increments' => '1',
                    'qty_increments' => '0',
                    'use_config_enable_qty_inc' => '1',
                    'enable_qty_increments' => '0',
                    'is_decimal_divided' => '0',
                    'website_id' => '0',
                    'deferred_stock_update' => '1',
                    'use_config_deferred_stock_update' => '1',
                    'type_id' => 'simple',
                    'min_qty_allowed_in_shopping_cart' => '1',
                ],
                'use_config_is_returnable' => '1',
                'current_product_id' => '6160',
                'links_title' => 'Links',
                'links_purchased_separately' => '0',
                'samples_title' => 'Samples',
                'use_config_gift_wrapping_available' => '1',
                'attribute_set_id' => '4',
                'affect_product_custom_options' => '1',
                'current_store_id' => '1',
                'is_new' => '0',
                'weight' => '',
                'product_has_weight' => '1',
                'country_of_manufacture' => '',
                'description' => '',
                'short_description' => '',
                'url_key_create_redirect' => 'ppp',
                'page_layout' => '',
                'custom_layout_update' => '',
                'custom_design' => '',
                'gift_wrapping_price' => '',
                'website_ids' => [
                    1 => '1',
                ],
                'special_price' => '',
                'cost' => '',
                'msrp' => '',
            ],
            'is_downloadable' => '0',
            'affect_configurable_product_attributes' => '1',
            'staging' => [
                    'mode' => 'save',
                    'update_id' => '',
                    'name' => 'dsfsdf',
                    'description' => '',
                    'start_time' => $startDate,
                    'end_time' => '',
                    'select_id' => '1501152300',
                ],
            'new-variations-attribute-set-id' => '4',
            'configurable-matrix-serialized' => '[]',
            'associated_product_ids_serialized' => '[]',
            'use_default' => [
                    'status' => '1',
                    'name' => '1',
                    'tax_class_id' => '1',
                    'visibility' => '1',
                    'country_of_manufacture' => '1',
                    'is_returnable' => '1',
                ],
            'form_key' => $formKey->getFormKey(),
        ];
    }

    /**
     * Generates updated schedule bundle data
     *
     * @SuppressWarnings(PHPMD.ExcessiveMethodLength)
     *
     * @return array
     */
    public static function getBundleData(): array
    {
        $updateDatetime = new \DateTime('tomorrow');
        $updateDatetime->modify('+10 day');
        $updateStartTime = $updateDatetime->format('m/d/Y') . ' 12:00 am';
        $updateDatetime->modify('+11 day');
        $updateEndTime = $updateDatetime->format('m/d/Y') . ' 12:00 am';
        $updateBundleProductName = 'Bundle Updated';
        $updateName = 'New update';
        $bundleOptionUpdatedName = 'Bundle Product Items - updated';

        return [
            'Update Save' => [
                [
                    'product' => [
                        'current_store_id' => 0,
                        'status' => '1',
                        'name' => $updateBundleProductName,
                        'sku' => 'bundle-product',
                        'tax_class_id' => '2',
                        'quantity_and_stock_status' => [
                            'is_in_stock' => '1',
                            'qty' => '0',
                        ],
                        'category_ids' => [
                            '2',
                        ],
                        'visibility' => '4',
                        'price_type' => '0',
                        'is_returnable' => '2',
                        'url_key' => 'bundle-product',
                        'meta_title' => 'Bundle Product',
                        'meta_keyword' => 'Bundle Product',
                        'meta_description' => 'Bundle Product',
                        'price_view' => '0',
                        'options_container' => 'container2',
                        'gift_wrapping_price' => '0.00',
                        'stock_data' => [
                            'item_id' => '3',
                            'product_id' => '3',
                            'stock_id' => '1',
                            'qty' => '0.0000',
                            'min_qty' => '0',
                            'use_config_min_qty' => '1',
                            'is_qty_decimal' => '0',
                            'backorders' => '0',
                            'use_config_backorders' => '1',
                            'min_sale_qty' => '1',
                            'use_config_min_sale_qty' => '1',
                            'max_sale_qty' => '10000',
                            'use_config_max_sale_qty' => '1',
                            'is_in_stock' => '1',
                            'notify_stock_qty' => '1',
                            'use_config_notify_stock_qty' => '1',
                            'manage_stock' => '1',
                            'use_config_manage_stock' => '1',
                            'stock_status_changed_auto' => '0',
                            'use_config_qty_increments' => '1',
                            'qty_increments' => '1',
                            'use_config_enable_qty_inc' => '0',
                            'enable_qty_increments' => '0',
                            'is_decimal_divided' => '0',
                            'deferred_stock_update' => '1',
                            'use_config_deferred_stock_update' => '1',
                            'type_id' => 'bundle',
                        ],
                        'attribute_set_id' => '4',
                        'use_config_is_returnable' => '1',
                        'gift_message_available' => '0',
                        'use_config_gift_message_available' => '1',
                        'current_product_id' => '3',
                        'gift_wrapping_available' => '1',
                        'use_config_gift_wrapping_available' => '1',
                        'affect_product_custom_options' => '1',
                        'is_new' => '0',
                        'price' => '',
                        'weight' => '',
                        'product_has_weight' => '1',
                        'sku_type' => '0',
                        'weight_type' => '0',
                        'description' => 'Description with <b> html tag </b>',
                        'short_description' => 'Bundle',
                        'url_key_create_redirect' => '',
                        'special_price' => '',
                        'shipment_type' => '0',
                    ],
                    'bundle_options' => [
                        'bundle_options' => [
                            [
                                'position' => '1',
                                'option_id' => '3',
                                'title' => $bundleOptionUpdatedName,
                                'type' => 'select',
                                'required' => '1',
                                'bundle_selections' => [
                                    [
                                        'selection_id' => '3',
                                        'option_id' => '3',
                                        'product_id' => '1',
                                        'name' => 'simple',
                                        'sku' => 'simple',
                                        'is_default' => '1',
                                        'selection_price_value' => '0.00',
                                        'selection_price_type' => '0',
                                        'selection_qty' => '1.0000',
                                        'selection_can_change_qty' => '1',
                                        'position' => '1',
                                        'record_id' => '0',
                                        'id' => '1',
                                        'delete' => '',
                                    ],
                                ],
                                'record_id' => '0',
                                'delete' => '',
                                'bundle_button_proxy' => [
                                    [
                                        'entity_id' => '1',
                                        'name' => 'simple',
                                        'sku' => 'simple',
                                    ],
                                ],
                            ],
                        ],
                    ],
                    'staging' => [
                        'mode' => 'save',
                        'update_id' => null,
                        'name' => $updateName,
                        'description' => 'Description',
                        'start_time' => $updateStartTime,
                        'end_time' => $updateEndTime,
                        'select_id' => null,
                    ],
                    'affect_bundle_product_selections' => '1'
                ],
                'backend/catalogstaging/product/save/id/3/type/bundle/store/'
            ],
        ];
    }

    /**
     * @magentoDataFixture Magento/CatalogStaging/_files/simple_product.php
     * @magentoDataFixture Magento/Catalog/_files/product_simple_add_video.php
     * @magentoDbIsolation disabled
     */
    public function testProductWithMediaGallery(): void
    {
        $store = 1;
        $originalProduct = $this->productRepository->get('simple');
        $productId = (int) $originalProduct->getId();
        $productFormData = $this->getProductData();
        $productFormData['product']['url_key'] =  uniqid('product_with_media_gallery_');
        $this->getRequest()->setPostValue($productFormData);
        $this->dispatch(
            "backend/catalogstaging/product/save/id/{$productId}/type/simple/store/{$store}/set/4/?isAjax=true"
        );
        $this->assertEquals(200, $this->getResponse()->getStatusCode());
        $jsonSerializer = $this->_objectManager->get(Json::class);
        $response = $jsonSerializer->unserialize($this->getResponse()->getBody());
        $this->assertFalse($response['error'], $response['messages'] ?? '');
        $resource = $this->_objectManager->get(ProductResourceModel::class);
        $rowId = $this->getProductLastVersionRowId($productId);
        $this->assertNotEquals($rowId, $originalProduct->getData($resource->getLinkField()));
        $collection = $this->_objectManager->create(ProductCollection::class);
        $collection->addIdFilter($productId);
        $product = $collection->getItemById($productId);
        $product->setData($resource->getLinkField(), $rowId);
        $product->setOrigData($resource->getLinkField(), $rowId);
        $collection->addMediaGalleryData();
        $mediaGalleryEntries = $product->getMediaGalleryEntries();
        $this->assertCount(1, $mediaGalleryEntries);
        $mediaGallery = $mediaGalleryEntries[0];
        $this->assertEquals('Video Label', $mediaGallery->getLabel());
        $this->assertNotEmpty($mediaGallery->getFile());
        $this->assertFalse((bool) $mediaGallery->isDisabled());
        $this->assertEquals(2, $mediaGallery->getPosition());
        $videoContent = $mediaGallery->getExtensionAttributes()->getVideoContent();
        $this->assertNotNull($videoContent);
        $this->assertEquals('external-video', $videoContent->getMediaType());
        $this->assertEquals('youtube', $videoContent->getVideoProvider());
        $this->assertEquals('http://www.youtube.com/v/tH_2PFNmWoga', $videoContent->getVideoUrl());
        $this->assertEquals('Video title', $videoContent->getVideoTitle());
        $this->assertEquals('Video description', $videoContent->getVideoDescription());
        $this->assertEquals('Video Metadata', $videoContent->getVideoMetadata());
    }

    #[
        DataFixture(ProductFixture::class, as: 'p1'),
        DataFixture(UpdateFixture::class, as: 's1'),
        DataFixture(
            ProductUpdateFixture::class,
            ['update_id' => '$s1.id$', 'data' => ['sku' => '$p1.sku$', 'special_price' => 9]],
            as: 'sp1'
        ),
    ]
    public function testCreateScheduleUpdateWhileAnotherScheduleUpdateIsRunning(): void
    {
        $store = 1;
        $product = DataFixtureStorageManager::getStorage()->get('p1');
        $update = DataFixtureStorageManager::getStorage()->get('s1');
        $productId = (int) $product->getId();
        // emulate that the update is running
        $this->versionHistory->setCurrentId($update->getId());
        $this->versionManager->setCurrentVersionId($update->getId());
        // Make sure the version manager is using the emulated version history
        // as the version manager is persistent whereas the version history is not, resulting in different instances.
        // @see etc/di/persistedInstances/ee.php
        $reflectionProperty = new \ReflectionProperty($this->versionManager, 'versionHistory');
        $reflectionProperty->setValue($this->versionManager, $this->versionHistory);
        // check that the scheduled update has special price
        $product = $this->productRepository->getById($productId, false, $store, true);
        $this->assertEquals(9, $product->getSpecialPrice());
        // create a new scheduled update and remove special price
        $productFormData = $this->getProductData();
        $productFormData['staging']['start_time'] = date('c', strtotime($update->getStartTime()) + 2 * 86400);
        $productFormData['staging']['end_time'] = date('c', strtotime($update->getStartTime()) + 3 * 86400 -1);
        $productFormData['product']['special_price'] = '';
        $this->getRequest()->setPostValue($productFormData);
        $this->dispatch(
            "backend/catalogstaging/product/save/id/{$productId}/type/simple/store/{$store}/set/4/?isAjax=true"
        );
        $this->assertEquals(200, $this->getResponse()->getStatusCode());
        $this->assertStringContainsString('You saved this product update.', $this->getResponse()->getBody());
        // check that the special price is removed in the new scheduled update
        $readEntityVersion = $this->_objectManager->get(ReadEntityVersion::class);
        $nextVersionId = $readEntityVersion->getNextVersionId(
            ProductInterface::class,
            $update->getRollbackId(),
            $productId
        );
        $this->versionManager->setCurrentVersionId($nextVersionId);
        $product = $this->productRepository->getById($productId, false, $store, true);
        $this->assertNull($product->getSpecialPrice());
    }

    /**
     * @param int $entityId
     * @return int
     */
    private function getProductLastVersionRowId(int $entityId): int
    {
        $resource = $this->_objectManager->get(ProductResourceModel::class);
        $connection = $resource->getConnection();
        $select = $connection->select();
        $select->from(['t' => $resource->getEntityTable()], [$resource->getLinkField()])
            ->where('t.' . $resource->getIdFieldName() . ' = ?', $entityId)
            ->order('t.created_in DESC')
            ->setPart('disable_staging_preview', true);
        return $connection->fetchOne($select);
    }
}
