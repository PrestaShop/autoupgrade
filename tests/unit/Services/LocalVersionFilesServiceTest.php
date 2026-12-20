<?php
/**
 * Copyright since 2007 PrestaShop SA and Contributors
 * PrestaShop is an International Registered Trademark & Property of PrestaShop SA
 *
 * NOTICE OF LICENSE
 *
 * This source file is subject to the Academic Free License version 3.0
 * that is bundled with this package in the file LICENSE.md.
 * It is also available through the world-wide-web at this URL:
 * https://opensource.org/licenses/AFL-3.0
 * If you did not receive a copy of the license and are unable to
 * obtain it through the world-wide-web, please send an email
 * to license@prestashop.com so we can send you a copy immediately.
 *
 * @author    PrestaShop SA and Contributors <contact@prestashop.com>
 * @copyright Since 2007 PrestaShop SA and Contributors
 * @license   https://opensource.org/licenses/AFL-3.0 Academic Free License version 3.0
 */

namespace Services;

use PHPUnit\Framework\TestCase;
use PrestaShop\Module\AutoUpgrade\Exceptions\ZipActionException;
use PrestaShop\Module\AutoUpgrade\Log\Logger;
use PrestaShop\Module\AutoUpgrade\Services\LocalVersionFilesService;
use PrestaShop\Module\AutoUpgrade\Services\PrestashopVersionService;
use PrestaShop\Module\AutoUpgrade\UpgradeTools\Translator;
use RuntimeException;

class LocalVersionFilesServiceTest extends TestCase
{
    /** @var PrestashopVersionService */
    private $prestashopVersionService;

    /** @var Translator */
    private $translator;

    /** @var Logger */
    private $logger;

    public function setUp()
    {
        if (PHP_VERSION_ID >= 80000) {
            $this->markTestSkipped('An issue with this version of PHPUnit and PHP 8+ prevents this test to run.');
        }

        $this->prestashopVersionService = $this->getMockBuilder(PrestashopVersionService::class)
            ->disableOriginalConstructor()
            ->setMethods(['extractPrestashopVersionFromZip', 'extractPrestashopVersionFromXml'])
            ->getMock();

        $this->translator = $this->createMock(Translator::class);
        $this->translator->method('trans')->willReturnArgument(0);

        $this->logger = $this->createMock(Logger::class);
    }

    /**
     * @throws ZipActionException
     */
    public function testGetLocalVersionsFiles()
    {
        $this->prestashopVersionService->method('extractPrestashopVersionFromZip')
            ->withConsecutive(
                ['8.1.7.zip'],
                ['1.7.8.10.zip']
            )
            ->willReturnOnConsecutiveCalls(
                '8.1.7',
                '1.7.8.10'
            );
        $this->prestashopVersionService->method('extractPrestashopVersionFromXml')
            ->withConsecutive(
                ['8.1.7.xml'],
                ['1.7.8.10.xml']
            )
            ->willReturnOnConsecutiveCalls(
                '8.1.7',
                '1.7.8.10'
            );

        $localVersionFilesService = $this->getMockBuilder(LocalVersionFilesService::class)
            ->setConstructorArgs([$this->prestashopVersionService, 'fakeDownloadPath', '1.7.8.11', $this->translator, $this->logger])
            ->setMethods(['getAllFilesFromFolder'])
            ->getMock();

        $localVersionFilesService->method('getAllFilesFromFolder')
            ->withConsecutive(
                ['fakeDownloadPath', LocalVersionFilesService::TYPE_ZIP],
                ['fakeDownloadPath', LocalVersionFilesService::TYPE_XML]
            )
            ->willReturnOnConsecutiveCalls(
                ['8.1.7.zip', '1.7.8.10.zip'],
                ['8.1.7.xml', '1.7.8.10.xml']
            );

        $expected = [
            '8.1.7' => [
                'xml' => ['8.1.7.xml'],
                'zip' => ['8.1.7.zip'],
            ],
        ];

        $this->assertEquals($expected, $localVersionFilesService->getLocalVersionsFiles());
    }

    /**
     * @throws ZipActionException
     */
    public function testGetLocalVersionsFilesWithMissingFile()
    {
        $this->prestashopVersionService->method('extractPrestashopVersionFromZip')
            ->withConsecutive(
                ['8.1.7.zip'],
                ['9.0.0.zip']
            )
            ->willReturnOnConsecutiveCalls(
                '8.1.7',
                '9.0.0'
            );
        $this->prestashopVersionService->method('extractPrestashopVersionFromXml')
            ->withConsecutive(
                ['8.1.7.xml']
            )
            ->willReturnOnConsecutiveCalls(
                '8.1.7'
            );

        $localVersionFilesService = $this->getMockBuilder(LocalVersionFilesService::class)
            ->setConstructorArgs([$this->prestashopVersionService, 'fakeDownloadPath', '1.7.8.11', $this->translator, $this->logger])
            ->setMethods(['getAllFilesFromFolder'])
            ->getMock();

        $localVersionFilesService->method('getAllFilesFromFolder')
            ->withConsecutive(
                ['fakeDownloadPath', LocalVersionFilesService::TYPE_ZIP],
                ['fakeDownloadPath', LocalVersionFilesService::TYPE_XML]
            )
            ->willReturnOnConsecutiveCalls(
                ['8.1.7.zip', '9.0.0.zip'],
                ['8.1.7.xml']
            );

        $expected = [
            '8.1.7' => [
                'xml' => ['8.1.7.xml'],
                'zip' => ['8.1.7.zip'],
            ],
        ];

        $this->assertEquals($expected, $localVersionFilesService->getLocalVersionsFiles());
    }

    /**
     * A file in the download folder that is not a PrestaShop release (no inner prestashop.zip, version
     * that cannot be read...) must be ignored instead of preventing the other archives from being listed.
     *
     * @throws ZipActionException
     */
    public function testGetLocalVersionsFilesIgnoresFilesWithUnreadableVersion()
    {
        $this->prestashopVersionService->method('extractPrestashopVersionFromZip')
            ->willReturnCallback(function (string $zip) {
                if ($zip === '8.1.7.zip') {
                    return '8.1.7';
                }
                if ($zip === 'not-a-release.zip') {
                    throw new ZipActionException('Unable to find prestashop.zip file');
                }
                throw new RuntimeException('Unable to extract version from content');
            });
        $this->prestashopVersionService->method('extractPrestashopVersionFromXml')
            ->willReturnCallback(function (string $xml) {
                if ($xml === '8.1.7.xml') {
                    return '8.1.7';
                }
                throw new RuntimeException('Prestashop version not found in file ' . $xml);
            });

        $this->logger->expects($this->exactly(3))->method('warning');

        $localVersionFilesService = $this->getMockBuilder(LocalVersionFilesService::class)
            ->setConstructorArgs([$this->prestashopVersionService, 'fakeDownloadPath', '1.7.8.11', $this->translator, $this->logger])
            ->setMethods(['getAllFilesFromFolder'])
            ->getMock();

        $localVersionFilesService->method('getAllFilesFromFolder')
            ->withConsecutive(
                ['fakeDownloadPath', LocalVersionFilesService::TYPE_ZIP],
                ['fakeDownloadPath', LocalVersionFilesService::TYPE_XML]
            )
            ->willReturnOnConsecutiveCalls(
                ['not-a-release.zip', '8.1.7.zip', '9.3.0-beta.1.zip'],
                ['8.1.7.xml', 'not-a-release.xml']
            );

        $expected = [
            '8.1.7' => [
                'xml' => ['8.1.7.xml'],
                'zip' => ['8.1.7.zip'],
            ],
        ];

        $this->assertEquals($expected, $localVersionFilesService->getLocalVersionsFiles());
    }

    /**
     * @throws ZipActionException
     */
    public function testGetFlatZipAndXmlLists()
    {
        $this->prestashopVersionService->method('extractPrestashopVersionFromZip')
            ->withConsecutive(
                ['1.7.7.7.zip'],
                ['8.1.7.zip'],
                ['8.2.0.zip'],
                ['9.0.0.zip']
            )
            ->willReturnOnConsecutiveCalls(
                '1.7.7.7',
                '8.1.7',
                '8.2.0',
                '9.0.0'
            );
        $this->prestashopVersionService->method('extractPrestashopVersionFromXml')
            ->withConsecutive(
                ['1.7.7.7.xml'],
                ['8.1.7.xml'],
                ['8.2.0.xml']
            )
            ->willReturnOnConsecutiveCalls(
                '1.7.7.7',
                '8.1.7',
                '8.2.0'
            );

        $localVersionFilesService = $this->getMockBuilder(LocalVersionFilesService::class)
            ->setConstructorArgs([$this->prestashopVersionService, 'fakeDownloadPath', '1.7.8.11', $this->translator, $this->logger])
            ->setMethods(['getAllFilesFromFolder'])
            ->getMock();

        $localVersionFilesService->method('getAllFilesFromFolder')
            ->withConsecutive(
                ['fakeDownloadPath', LocalVersionFilesService::TYPE_ZIP],
                ['fakeDownloadPath', LocalVersionFilesService::TYPE_XML]
            )
            ->willReturnOnConsecutiveCalls(
                ['1.7.7.7.zip', '8.1.7.zip', '8.2.0.zip', '9.0.0.zip'],
                ['1.7.7.7.xml', '8.1.7.xml', '8.2.0.xml']
            );

        $expected = [
            'xml' => ['8.1.7.xml', '8.2.0.xml'],
            'zip' => ['8.1.7.zip', '8.2.0.zip'],
        ];

        $this->assertEquals($expected, $localVersionFilesService->getFlatZipAndXmlLists());
    }
}
