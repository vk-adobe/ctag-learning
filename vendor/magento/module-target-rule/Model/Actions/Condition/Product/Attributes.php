<?php
/**
 * Copyright © Magento, Inc. All rights reserved.
 * See COPYING.txt for license details.
 */

namespace Magento\TargetRule\Model\Actions\Condition\Product;

use Magento\Backend\Helper\Data;
use Magento\Catalog\Api\ProductRepositoryInterface;
use Magento\Catalog\Model\Product\Type;
use Magento\Catalog\Model\ProductFactory;
use Magento\Catalog\Model\ResourceModel\Product;
use Magento\Eav\Model\Config;
use Magento\Eav\Model\ResourceModel\Entity\Attribute\Set\Collection;
use Magento\Framework\Locale\FormatInterface;
use Magento\Rule\Block\Editable;
use Magento\Rule\Model\Condition\Context;
use Magento\TargetRule\Model\Actions\Condition\Product\Attributes\SqlBuilder;

/**
 * TargetRule Action Product Attributes Condition Model
 *
 * @SuppressWarnings(PHPMD.CouplingBetweenObjects)
 */
class Attributes extends \Magento\TargetRule\Model\Rule\Condition\Product\Attributes
{
    /**
     * Value type values constants
     *
     */
    public const VALUE_TYPE_CONSTANT = 'constant';

    public const VALUE_TYPE_SAME_AS = 'same_as';

    public const VALUE_TYPE_CHILD_OF = 'child_of';

    /**
     * @var \Magento\Rule\Block\Editable
     */
    protected $_editable;
    /**
     * @var SqlBuilder
     */
    private $sqlBuilder;

    /**
     * @param Context $context
     * @param Data $backendData
     * @param Config $config
     * @param ProductFactory $productFactory
     * @param ProductRepositoryInterface $productRepository
     * @param Product $productResource
     * @param Collection $attrSetCollection
     * @param FormatInterface $localeFormat
     * @param Editable $editable
     * @param Type $type
     * @param array $data
     * @param SqlBuilder|null $sqlBuilder
     * @SuppressWarnings(PHPMD.ExcessiveParameterList)
     */
    public function __construct(
        \Magento\Rule\Model\Condition\Context $context,
        \Magento\Backend\Helper\Data $backendData,
        \Magento\Eav\Model\Config $config,
        \Magento\Catalog\Model\ProductFactory $productFactory,
        \Magento\Catalog\Api\ProductRepositoryInterface $productRepository,
        \Magento\Catalog\Model\ResourceModel\Product $productResource,
        \Magento\Eav\Model\ResourceModel\Entity\Attribute\Set\Collection $attrSetCollection,
        \Magento\Framework\Locale\FormatInterface $localeFormat,
        \Magento\Rule\Block\Editable $editable,
        \Magento\Catalog\Model\Product\Type $type,
        array $data = [],
        ?SqlBuilder $sqlBuilder = null
    ) {
        $this->_editable = $editable;
        parent::__construct(
            $context,
            $backendData,
            $config,
            $productFactory,
            $productRepository,
            $productResource,
            $attrSetCollection,
            $localeFormat,
            $type,
            $data
        );
        $this->setType(\Magento\TargetRule\Model\Actions\Condition\Product\Attributes::class);
        $this->setValue(null);
        $this->setValueType(self::VALUE_TYPE_SAME_AS);
        $this->sqlBuilder = $sqlBuilder ?: \Magento\Framework\App\ObjectManager::getInstance()->get(SqlBuilder::class);
    }

    /**
     * Retrieve model content as HTML
     *
     * Rewrite for add value type chooser
     *
     * @return \Magento\Framework\Phrase
     */
    public function asHtml()
    {
        return __(
            'Product %1%2%3%4%5%6%7',
            $this->getTypeElementHtml(),
            $this->getAttributeElementHtml(),
            $this->getOperatorElementHtml(),
            $this->getValueTypeElementHtml(),
            $this->getValueElementHtml(),
            $this->getRemoveLinkHtml(),
            $this->getChooserContainerHtml()
        );
    }

    /**
     * Returns options for value type select box
     *
     * @return array
     */
    public function getValueTypeOptions()
    {
        $options = [['value' => self::VALUE_TYPE_CONSTANT, 'label' => __('Constant Value')]];

        if ($this->getAttribute() == 'category_ids') {
            $options[] = [
                'value' => self::VALUE_TYPE_SAME_AS,
                'label' => __('the Same as Matched Product Categories'),
            ];
            $options[] = [
                'value' => self::VALUE_TYPE_CHILD_OF,
                'label' => __('the Child of the Matched Product Categories'),
            ];
        } else {
            $options[] = [
                'value' => self::VALUE_TYPE_SAME_AS,
                'label' => __('Matched Product %1', $this->getAttributeName()),
            ];
        }

        return $options;
    }

    /**
     * Retrieve Value Type display name
     *
     * @return string
     */
    public function getValueTypeName()
    {
        $options = $this->getValueTypeOptions();
        foreach ($options as $option) {
            if ($option['value'] == $this->getValueType()) {
                return $option['label'];
            }
        }
        return '...';
    }

    /**
     * Retrieve Value Type Select Element
     *
     * @return \Magento\Framework\Data\Form\Element\AbstractElement
     */
    public function getValueTypeElement()
    {
        $elementId = $this->getPrefix() . '__' . $this->getId() . '__value_type';
        $element = $this->getForm()->addField(
            $elementId,
            'select',
            [
                'name' => $this->elementName . '[' . $this->getPrefix() . '][' . $this->getId() . '][value_type]',
                'values' => $this->getValueTypeOptions(),
                'value' => $this->getValueType(),
                'value_name' => $this->getValueTypeName(),
                'class' => 'value-type-chooser'
            ]
        )->setRenderer(
            $this->_editable
        );
        return $element;
    }

    /**
     * Retrieve value type element HTML code
     *
     * @return string
     */
    public function getValueTypeElementHtml()
    {
        $element = $this->getValueTypeElement();
        return $element->getHtml();
    }

    /**
     * Load attribute property from array
     *
     * @param array $array
     * @return $this
     */
    public function loadArray($array)
    {
        parent::loadArray($array);

        if (isset($array['value_type'])) {
            $this->setValueType($array['value_type']);
        }
        return $this;
    }

    /**
     * Retrieve condition data as array
     *
     * @param array $arrAttributes
     * @return array
     */
    public function asArray(array $arrAttributes = [])
    {
        $array = parent::asArray($arrAttributes);
        $array['value_type'] = $this->getValueType();
        return $array;
    }

    /**
     * Retrieve condition data as string
     *
     * @param string $format
     * @return string
     */
    public function asString($format = '')
    {
        if (!$format) {
            $format = ' %s %s %s %s';
        }
        return sprintf(
            __('Target Product ')->render() . $format,
            $this->getAttributeName(),
            $this->getOperatorName(),
            $this->getValueTypeName(),
            $this->getValueName()
        );
    }
    /**
     * Retrieve SELECT WHERE condition for product collection
     *
     * @param \Magento\Catalog\Model\ResourceModel\Product\Collection $collection
     * @param \Magento\TargetRule\Model\Index $object
     * @param array $bind
     * @return \Zend_Db_Expr|false
     * @SuppressWarnings(PHPMD.UnusedFormalParameter)
     * @deprecated 101.0.0
     * @see \Magento\TargetRule\Model\Actions\Condition\Product\Attributes\SqlBuilder
     */
    public function getConditionForCollection($collection, $object, &$bind)
    {
        return $this->sqlBuilder->generateWhereClause($this, $bind, $object->getStoreId(), $object->select());
    }
}
