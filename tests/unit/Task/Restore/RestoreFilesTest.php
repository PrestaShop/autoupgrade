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

use PHPUnit\Framework\TestCase;
use PrestaShop\Module\AutoUpgrade\Log\Logger;
use PrestaShop\Module\AutoUpgrade\Parameters\FileStorage;
use PrestaShop\Module\AutoUpgrade\Progress\CompletionCalculator;
use PrestaShop\Module\AutoUpgrade\Services\LogsService;
use PrestaShop\Module\AutoUpgrade\State\RestoreState;
use PrestaShop\Module\AutoUpgrade\Task\ExitCode;
use PrestaShop\Module\AutoUpgrade\Task\Restore\RestoreFiles;
use PrestaShop\Module\AutoUpgrade\UpgradeContainer;
use PrestaShop\Module\AutoUpgrade\UpgradeTools\FilesystemAdapter;
use PrestaShop\Module\AutoUpgrade\UpgradeTools\Translator;
use PrestaShop\Module\AutoUpgrade\ZipAction;
use Symfony\Component\Filesystem\Exception\IOException;
use Symfony\Component\Filesystem\Filesystem;

class RestoreFilesTest extends TestCase
{
    public function testAFolderThatCannotBeRemovedDoesNotStopTheRestore()
    {
        if (PHP_VERSION_ID >= 80000) {
            $this->markTestSkipped('An issue with this version of PHPUnit and PHP 8+ prevents this test to run.');
        }

        $filesystemAdapter = $this->createMock(FilesystemAdapter::class);
        $filesystemAdapter->method('removeEmptiedDirectories')->willThrowException(new IOException('Permission denied'));
        $filesystemAdapter->method('listFilesToRemove')->willReturn([__FILE__]);
        $zipAction = $this->createMock(ZipAction::class);
        $zipAction->method('listContent')->willReturn(['index.php']);
        $zipAction->expects($this->once())->method('extract')->willReturn(true);
        $logger = $this->createMock(Logger::class);
        $logger->expects($this->once())->method('warning')->with('Permission denied');

        $translator = $this->createMock(Translator::class);
        $translator->method('trans')->willReturnArgument(0);

        $container = $this->createMock(UpgradeContainer::class);
        foreach ([
            'getProperty' => '/shop',
            'getLogger' => $logger,
            'getTranslator' => $translator,
            'getLogsService' => $this->createMock(LogsService::class),
            'getRestoreState' => $this->createMock(RestoreState::class),
            'getCompletionCalculator' => $this->createMock(CompletionCalculator::class),
            'getFileSystem' => $this->createMock(Filesystem::class),
            'getFilesystemAdapter' => $filesystemAdapter,
            'getFileStorage' => $this->createMock(FileStorage::class),
            'getZipAction' => $zipAction,
        ] as $method => $value) {
            $container->method($method)->willReturn($value);
        }

        $this->assertSame(ExitCode::SUCCESS, (new RestoreFiles($container))->run());
    }
}
