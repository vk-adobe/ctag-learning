<?php
/**
 * Copyright © Magento, Inc. All rights reserved.
 * See COPYING.txt for license details.
 */
declare(strict_types=1);

namespace Magento\AdminGws\Plugin\VisualMerchandiser\ViewModel;

use Magento\Catalog\Model\CategoryRepository;
use Magento\Framework\App\RequestInterface;
use Magento\Framework\Exception\NoSuchEntityException;
use Magento\VisualMerchandiser\ViewModel\MerchandiserViewModel as ViewModel;
use Magento\AdminGws\Model\Role as AdminRole;

class MerchandiserViewModel
{
    /**
     * @var AdminRole $adminRole
     */
    private $adminRole;

    /**
     * @var RequestInterface
     */
    private $request;

    /**
     * @var CategoryRepository
     */
    private $categoryRepository;

    /**
     * @param AdminRole $adminRole
     * @param RequestInterface $request
     * @param CategoryRepository $categoryRepository
     */
    public function __construct(
        AdminRole $adminRole,
        RequestInterface $request,
        CategoryRepository $categoryRepository
    ) {
        $this->adminRole = $adminRole;
        $this->request = $request;
        $this->categoryRepository = $categoryRepository;
    }

    /**
     * Apply GWS rule merchandiser sortable property
     *
     * @param ViewModel $subject
     * @param string $result
     * @return string|void
     *
     * @SuppressWarnings(PHPMD.UnusedFormalParameter)
     * @throws NoSuchEntityException
     */
    public function afterGetSortable(ViewModel $subject, string $result)
    {
        $categoryId = (int)$this->request->getParam('id');
        if ($categoryId) {
            $category = $this->categoryRepository->get($categoryId);
            if (!$this->adminRole->hasExclusiveCategoryAccess($category->getPath())) {
                $result = ViewModel::SORTABLE_DISABLED;
            }
        }
        return $result;
    }
}
