<?php
/************************************************************************
 *
 * ADOBE CONFIDENTIAL
 * ___________________
 *
 * Copyright 2024 year Adobe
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

namespace Magento\WebapiRestGws\Model;

use Magento\Framework\ObjectManagerInterface;
use Magento\Framework\Webapi\Rest\Request as RestRequest;
use Magento\Sales\Model\Order;
use Magento\Sales\Model\Order\Item as OrderItem;
use Magento\AdminGws\Model\CallbackProcessorInterface;
use Magento\Sales\Model\Order\Creditmemo;

class ScopeValidator implements CallbackProcessorInterface
{

    /**
     * @var RestRequest
     */
    private $request;

    /**
     * @var ObjectManagerInterface
     */
    private $objectManager;

    /**
     * @var \Magento\AdminGws\Model\Role
     */
    private $role;

    /**
     * @param RestRequest $request
     * @param ObjectManagerInterface $objectManager
     * @param \Magento\AdminGws\Model\Role $role
     */
    public function __construct(
        RestRequest $request,
        ObjectManagerInterface $objectManager,
        \Magento\AdminGws\Model\Role $role
    ) {
        $this->request = $request;
        $this->objectManager = $objectManager;
        $this->role = $role;
    }

    /**
     * Validate Order view actions
     *
     * @return bool
     */
    public function validateSalesOrderViewAction()
    {
        $params = $this->request->getRequestData();
        $id = $params['id'] ?? $params['parent_id'] ?? $params['orderId'] ?? null;
        if (!$id) {
            return false;
        }
        $object = $this->objectManager->create(Order::class)->load($id);
        if ($object && $object->getId()) {
            $store = $object->getStoreId();
            if (!$this->role->hasStoreAccess($store)) {
                return false;
            }
        }
        return true;
    }

    /**
     * Validate Order Item view actions
     *
     * @return bool
     */
    public function validateSalesOrderItemViewAction()
    {
        $params = $this->request->getRequestData();
        $id = $params['id'];
        if (!$id) {
            return false;
        }
        $object = $this->objectManager->create(OrderItem::class)->load($id);
        if ($object && $object->getId()) {
            if (!$this->role->hasStoreAccess($object->getStoreId())) {
                return false;
            }
        }
        return true;
    }

    /**
     * Validate Invoice view actions
     *
     * @return bool
     */
    public function validateSalesInvoiceViewAction()
    {
        $params = $this->request->getRequestData();
        $id = $params['id'] ?? $params['invoiceId'] ?? null;
        if (!$id) {
            return false;
        }
        $object = $this->objectManager->create(\Magento\Sales\Model\Order\Invoice::class)->load($id);
        if ($object && $object->getId()) {
            if (!$this->role->hasStoreAccess($object->getStoreId())) {
                return false;
            }
        }
        return true;
    }

    /**
     * Validate Creditmemo view actions
     *
     * @return bool
     */
    public function validateSalesCreditmemoViewAction()
    {
        $params = $this->request->getRequestData();
        $id = $params['id'];
        if (!$id) {
            return false;
        }
        $object = $this->objectManager->create(Creditmemo::class)->load($id);
        if ($object && $object->getId()) {
            if (!$this->role->hasStoreAccess($object->getStoreId())) {
                return false;
            }
        }
        return true;
    }

    /**
     * Validate Shipment view actions
     *
     * @return bool
     */
    public function validateSalesShipmentViewAction()
    {
        $params = $this->request->getRequestData();
        $id = $params['id'];
        if (!$id) {
            return false;
        }
        $object = $this->objectManager->create(\Magento\Sales\Model\Order\Shipment::class)->load($id);
        if ($object && $object->getId()) {
            if (!$this->role->hasStoreAccess($object->getStoreId())) {
                return false;
            }
        }
        return true;
    }

    /**
     * Validate Transaction view actions
     *
     * @return bool
     */
    public function validateSalesTransactionViewAction()
    {
        $params = $this->request->getRequestData();
        $id = $params['id'];
        if (!$id) {
            return false;
        }
        $object = $this->objectManager->create(\Magento\Sales\Model\Order\Payment\Transaction::class)->load($id);
        if ($object && $object->getId()) {
            if (!$this->role->hasStoreAccess($object->getOrder()->getStoreId())) {
                return false;
            }
        }
        return true;
    }
}
