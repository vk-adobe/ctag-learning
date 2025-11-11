<?php
/************************************************************************
 *
 *  ADOBE CONFIDENTIAL
 *  ___________________
 *
 *  Copyright 2024 Adobe
 *  All Rights Reserved.
 *
 *  NOTICE: All information contained herein is, and remains
 *  the property of Adobe and its suppliers, if any. The intellectual
 *  and technical concepts contained herein are proprietary to Adobe
 *  and its suppliers and are protected by all applicable intellectual
 *  property laws, including trade secret and copyright laws.
 *  Dissemination of this information or reproduction of this material
 *  is strictly forbidden unless prior written permission is obtained
 *  from Adobe.
 *  ************************************************************************
 */
declare(strict_types=1);

namespace Magento\CmsStaging\Plugin;

use Magento\Cms\Model\Block;

/**
 * Prevents the resolver cache from getting invalidated when creating/editing/moving/deleting a staging update
 * so that resolver cache is invalidated only when the staging update applies to the entity(Block)
 */
class CmsStagingIdentitiesBlockPlugin
{
    /**
     * @param \Magento\Framework\App\RequestInterface $request
     */
    public function __construct(
        private readonly \Magento\Framework\App\RequestInterface $request
    ) {
    }

    /**
     * Prevent the resolver cache invalidation when cms block is staged
     *
     * @param Block $subject
     * @param array $result
     * @return array
     */
    public function afterGetIdentities(Block $subject, array $result) : array
    {
        $postData =  $this->request->getPostValue();

        if (isset($postData['staging'])) {
            $result = [];
        }

        return $result;
    }
}
