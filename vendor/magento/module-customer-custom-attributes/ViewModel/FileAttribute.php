<?php
/************************************************************************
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
 ***********************************************************************/

declare(strict_types=1);

namespace Magento\CustomerCustomAttributes\ViewModel;

use Magento\Customer\Model\FileProcessorFactory;
use Magento\Customer\Model\Metadata\Form\File as FileForm;
use Magento\Framework\App\Filesystem\DirectoryList;
use Magento\Framework\View\Element\Block\ArgumentInterface;
use Magento\Framework\Filesystem;
use Magento\Framework\Filesystem\Directory\WriteInterface;
use Magento\Store\Model\StoreManagerInterface;
use Magento\Framework\Url;
use Magento\Framework\File\Mime;
use Magento\Framework\Model\AbstractModel;
use Magento\Framework\Filesystem\Io\File;
use Magento\Framework\Url\EncoderInterface;
use Magento\Framework\UrlInterface;
use Magento\Framework\App\ObjectManager;

/**
 * View model for custom attributes form block
 *
 * @SuppressWarnings(PHPMD.CouplingBetweenObjects)
 */
class FileAttribute implements ArgumentInterface
{
    /**
     * @var Url
     */
    private $url;

    /**
     * Filesystem object.
     *
     * @var Filesystem
     */
    private $filesystem;

    /**
     * Media Directory object (writable).
     *
     * @var WriteInterface
     */
    private $mediaDirectory;

    /**
     * @var StoreManagerInterface
     */
    private $storeManager;

    /**
     * @var FileProcessorFactory
     */
    private $fileProcessorFactory;

    /**
     * @var Mime
     */
    private $mime;

    /**
     * @var string
     */
    private $uploadUrl;

    /**
     * @var string
     */
    private $entityType;

    /**
     * @var File
     */
    private $ioFile;

    /**
     * @var string
     */
    private $downloadUrl;

    /**
     * @var UrlInterface
     */
    private $urlBuilder;

    /**
     * @var EncoderInterface
     */
    private $urlEncoder;

    /**
     * @var string
     */
    private $fieldNameFormat;

    /**
     * @param Url $url
     * @param StoreManagerInterface $storeManager
     * @param Filesystem $filesystem
     * @param FileProcessorFactory $fileProcessorFactory
     * @param Mime $mime
     * @param string $uploadUrl
     * @param string $entityType
     * @param File $ioFile
     * @param string $downloadUrl
     * @param UrlInterface|null $urlBuilder
     * @param EncoderInterface|null $urlEncoder
     * @param string $fieldNameFormat
     * @SuppressWarnings(PHPMD.ExcessiveParameterList)
     */
    public function __construct(
        Url $url,
        StoreManagerInterface $storeManager,
        Filesystem $filesystem,
        FileProcessorFactory $fileProcessorFactory,
        Mime $mime,
        string $uploadUrl,
        string $entityType,
        File $ioFile,
        string $downloadUrl = '',
        ?UrlInterface $urlBuilder = null,
        ?EncoderInterface $urlEncoder = null,
        string $fieldNameFormat = '%1$s'
    ) {
        $this->url = $url;
        $this->storeManager = $storeManager;
        $this->filesystem = $filesystem;
        $this->mediaDirectory = $filesystem->getDirectoryWrite(DirectoryList::MEDIA);
        $this->fileProcessorFactory = $fileProcessorFactory;
        $this->mime = $mime;
        $this->uploadUrl = $uploadUrl;
        $this->entityType = $entityType;
        $this->ioFile = $ioFile;
        $this->downloadUrl = $downloadUrl;
        $this->urlBuilder = $urlBuilder ?? ObjectManager::getInstance()->get(UrlInterface::class);
        $this->urlEncoder = $urlEncoder ?? ObjectManager::getInstance()->get(EncoderInterface::class);
        $this->fieldNameFormat = $fieldNameFormat;
    }

    /**
     * Get json definition for js Ui component fields
     *
     * @param array $userAttributes
     * @param AbstractModel $entity
     * @return string
     */
    public function getJsComponentsDefinitions(
        array $userAttributes,
        AbstractModel $entity
    ): string {
        $result = [];
        foreach ($userAttributes as $attribute) {
            $config = [];
            $frontendInput = $attribute->getFrontendInput();

            if (in_array($frontendInput, ['file', 'image'])) {
                $config['component'] = 'Magento_CustomerCustomAttributes/js/component/file-uploader';
                $config['template'] = 'Magento_CustomerCustomAttributes/form/element/uploader/uploader';
                $config['label'] = $attribute->getDefaultFrontendLabel();
                $config['formElement'] = 'fileUploader';
                $config['componentType'] = 'fileUploader';
                $config['uploaderConfig'] = [
                    'url' => $this->url->getUrl(
                        $this->uploadUrl
                    )
                ];

                $config['uploadedInputName'] = sprintf(
                    $this->fieldNameFormat,
                    $attribute->getAttributeCode() . FileForm::UPLOADED_FILE_SUFFIX
                );
                $config['dataScope'] = $attribute->getAttributeCode();

                $filename = $entity->getData($attribute->getAttributeCode());

                if ($filename) {
                    $filePath = $this->entityType . $filename;
                    $fileInfo = $this->mediaDirectory->stat($filePath);

                    $fileAbsolutePath = $this->mediaDirectory->getAbsolutePath() . $filePath;
                    $config['value'] = [
                        [
                            'file' => $filename,
                            'name' => $this->ioFile->getPathInfo($filename)['basename'],
                            'size' => $fileInfo['size'],
                            'url' => $this->urlBuilder->getUrl(
                                $this->downloadUrl,
                                ['file' => $this->urlEncoder->encode(ltrim($filename, '/'))]
                            ),
                            'type' => $this->mime->getMimeType($fileAbsolutePath),
                        ]
                    ];
                }

                if ($attribute->getIsRequired()) {
                    $config['validation'] = [
                        'required' => true,
                    ];
                    $config['required'] = '1';
                }
            }

            $result[$attribute->getAttributeCode()] = $config;
        }

        return json_encode($result);
    }
}
