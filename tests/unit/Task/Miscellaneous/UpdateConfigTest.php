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

namespace Task\Miscellaneous;

use Configuration;
use PHPUnit\Framework\TestCase;
use PrestaShop\Module\AutoUpgrade\Log\Logger;
use PrestaShop\Module\AutoUpgrade\Parameters\ConfigurationStorage;
use PrestaShop\Module\AutoUpgrade\Parameters\ConfigurationValidator;
use PrestaShop\Module\AutoUpgrade\Parameters\UpgradeConfiguration;
use PrestaShop\Module\AutoUpgrade\Task\ExitCode;
use PrestaShop\Module\AutoUpgrade\Task\Miscellaneous\UpdateConfig;
use PrestaShop\Module\AutoUpgrade\UpgradeContainer;
use PrestaShop\Module\AutoUpgrade\UpgradeTools\Translator;

class UpdateConfigTest extends TestCase
{
    /** @var UpdateConfig */
    private $updateConfig;

    protected function setUp()
    {
        parent::setUp();

        if (PHP_VERSION_ID >= 80000) {
            $this->markTestSkipped('An issue with this version of PHPUnit and PHP 8+ prevents this test to run.');
        }

        require_once __DIR__ . '/../../../fixtures/Configuration.php';
        require_once __DIR__ . '/../../../fixtures/Shop.php';

        Configuration::$savedValues = [];

        $translator = $this->createMock(Translator::class);
        $translator->method('trans')->willReturnArgument(0);

        $configurationStorage = $this->createMock(ConfigurationStorage::class);
        $configurationStorage->method('save')->willReturn(true);

        $container = $this->createMock(UpgradeContainer::class);
        $container->method('getLogger')->willReturn($this->createMock(Logger::class));
        $container->method('getTranslator')->willReturn($translator);
        $container->method('getConfigurationValidator')->willReturn(new ConfigurationValidator($translator));
        $container->method('getConfigurationStorage')->willReturn($configurationStorage);
        $container->method('getUpdateConfiguration')->willReturn(new UpgradeConfiguration());

        $this->updateConfig = new UpdateConfig($container);
    }

    /**
     * @dataProvider provideBooleanValues
     */
    public function testDisableOverridesIsSavedAsBoolean($value, bool $expected)
    {
        $this->assertSame(ExitCode::SUCCESS, $this->runWithDisableOverrides($value));
        $this->assertSame([1 => $expected, 2 => $expected, 'global' => $expected], Configuration::$savedValues);
    }

    public function provideBooleanValues(): array
    {
        return [
            [true, true],
            ['true', true],
            ['1', true],
            [1, true],
            ['on', true],
            [false, false],
            ['false', false],
            ['0', false],
            [0, false],
            ['off', false],
        ];
    }

    public function testDisableOverridesIsLeftUntouchedWhenValueIsNotBoolean()
    {
        $this->assertSame(ExitCode::SUCCESS, $this->runWithDisableOverrides('maybe'));
        $this->assertSame([], Configuration::$savedValues);
    }

    private function runWithDisableOverrides($value): int
    {
        $this->updateConfig->inputCliParameters([
            UpgradeConfiguration::CHANNEL => UpgradeConfiguration::CHANNEL_ONLINE,
            UpgradeConfiguration::PS_DISABLE_OVERRIDES => $value,
        ]);

        return $this->updateConfig->run();
    }
}
