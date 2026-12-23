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

namespace unit\UpgradeTools\CoreUpgrader;

use InvalidArgumentException;
use PHPUnit\Framework\TestCase;
use PrestaShop\Module\AutoUpgrade\Log\Logger;
use PrestaShop\Module\AutoUpgrade\UpgradeContainer;
use PrestaShop\Module\AutoUpgrade\UpgradeTools\CoreUpgrader\CoreUpgrader17;
use PrestaShop\Module\AutoUpgrade\UpgradeTools\Translator;
use ReflectionClass;
use ReflectionException;
use ReflectionMethod;

class CoreUpgraderTest extends TestCase
{
    /**
     * @var CoreUpgrader17
     */
    private $coreUpgrader;

    protected function setUp()
    {
        $this->coreUpgrader = $this->getMockBuilder(CoreUpgrader17::class)
            ->disableOriginalConstructor()
            ->getMock();
    }

    /**
     * @throws ReflectionException
     */
    protected static function getMethod($name): ReflectionMethod
    {
        $class = new ReflectionClass(CoreUpgrader17::class);
        $method = $class->getMethod($name);
        $method->setAccessible(true);

        return $method;
    }

    /**
     * @throws ReflectionException
     */
    public function testExtractPhpStringFromQueryWithoutParameter()
    {
        $method = self::getMethod('extractPhpStringFromQuery');
        $sql = '/* PHP:add_supplier_manufacturer_routes(); */;';
        $methodExtracted = $method->invokeArgs($this->coreUpgrader, [$sql]);

        $this->assertSame('add_supplier_manufacturer_routes();', $methodExtracted);
    }

    /**
     * @throws ReflectionException
     */
    public function testExtractPhpStringFromQueryWithParameter()
    {
        $method = self::getMethod('extractPhpStringFromQuery');
        $sql = '/* PHP:add_supplier_manufacturer_routes(1); */;';
        $methodExtracted = $method->invokeArgs($this->coreUpgrader, [$sql]);

        $this->assertSame('add_supplier_manufacturer_routes(1);', $methodExtracted);

        $sql = "/* PHP:add_supplier_manufacturer_routes('trotrolo'); */;";
        $methodExtracted = $method->invokeArgs($this->coreUpgrader, [$sql]);

        $this->assertSame("add_supplier_manufacturer_routes('trotrolo');", $methodExtracted);

        $sql = '/* PHP:add_supplier_manufacturer_routes("trotr\'olo\'"); */;';
        $methodExtracted = $method->invokeArgs($this->coreUpgrader, [$sql]);

        $this->assertSame('add_supplier_manufacturer_routes("trotr\'olo\'");', $methodExtracted);
    }

    /**
     * @throws ReflectionException
     */
    public function testExtractParametersAsString()
    {
        $method = self::getMethod('extractParametersAsString');
        $phpString = "bestMethodName('trololo');";
        $stringExtracted = $method->invokeArgs($this->coreUpgrader, [$phpString]);

        $this->assertSame("('trololo')", $stringExtracted);
    }

    /**
     * @throws ReflectionException
     */
    public function testExtractParametersFromPhpString()
    {
        $method = self::getMethod('extractParametersFromString');
        $phpString = "('jack')";
        $parametersExtracted = $method->invokeArgs($this->coreUpgrader, [$phpString]);

        $this->assertSame(['jack'], $parametersExtracted);

        $method = self::getMethod('extractParametersFromString');
        $phpString = "('jack', [1,2,3,4])";
        $parametersExtracted = $method->invokeArgs($this->coreUpgrader, [$phpString]);

        $this->assertSame(['jack', [1, 2, 3, 4]], $parametersExtracted);

        $method = self::getMethod('extractParametersFromString');
        $phpString = "('feature_flag', 'stability', 'VARCHAR(64) DEFAULT \'beta\' NOT NULL')";
        $parametersExtracted = $method->invokeArgs($this->coreUpgrader, [$phpString]);

        $this->assertSame(['feature_flag', 'stability', 'VARCHAR(64) DEFAULT \'beta\' NOT NULL'], $parametersExtracted);
    }

    /**
     * @throws ReflectionException
     */
    public function testExtractParametersFromPhpStringParsingExceptions()
    {
        $method = self::getMethod('extractParametersFromString');
        $phpString = '($this->)';

        $this->expectException(InvalidArgumentException::class);
        $this->expectExceptionMessage('Error while parsing the parameter string.');

        $method->invokeArgs($this->coreUpgrader, [$phpString]);

        $phpString = '(return 1;)';

        $this->expectException(InvalidArgumentException::class);
        $this->expectExceptionMessage('Error while parsing the parameter string.');

        $method->invokeArgs($this->coreUpgrader, [$phpString]);
    }

    /**
     * @dataProvider provideCreateTableQueries
     *
     * @runInSeparateProcess
     * @preserveGlobalState disabled
     *
     * @throws ReflectionException
     */
    public function testRunSqlQueryDropsOnlyTheCreatedTable(string $query, string $expectedTable)
    {
        if (PHP_VERSION_ID >= 80000) {
            $this->markTestSkipped('An issue with this version of PHPUnit and PHP 8+ prevents this test to run.');
        }

        define('_DB_PREFIX_', 'pe_');

        $executedQueries = [];
        $db = $this->getMockBuilder('Db')
            ->setMethods(['execute'])
            ->getMock();
        $db->method('execute')->willReturnCallback(function ($sql) use (&$executedQueries) {
            $executedQueries[] = $sql;

            return true;
        });

        $translator = $this->createMock(Translator::class);
        $translator->method('trans')->willReturn('');
        $container = $this->createMock(UpgradeContainer::class);
        $container->method('getTranslator')->willReturn($translator);

        $class = new ReflectionClass(CoreUpgrader17::class);
        foreach (['db' => $db, 'logger' => $this->createMock(Logger::class), 'container' => $container] as $name => $value) {
            $property = $class->getProperty($name);
            $property->setAccessible(true);
            $property->setValue($this->coreUpgrader, $value);
        }

        self::getMethod('runSqlQuery')->invokeArgs($this->coreUpgrader, ['9.1.0', $query]);

        $this->assertSame(['DROP TABLE IF EXISTS `' . $expectedTable . '`;', $query], $executedQueries);
    }

    public function provideCreateTableQueries(): array
    {
        return [
            'simple' => ["CREATE TABLE `pe_mutation` (\n  `id_mutation` INT\n)", 'pe_mutation'],
            'if not exists' => ["CREATE TABLE IF NOT EXISTS `pe_mutation` (\n  `id_mutation` INT\n)", 'pe_mutation'],
            'parenthesis on the next line' => ["CREATE TABLE IF NOT EXISTS `pe_api_client`\n(\n  `id_api_client` INT\n)", 'pe_api_client'],
            'without backticks' => ["CREATE TABLE IF NOT EXISTS pe_mutation (\n  id_mutation INT\n)", 'pe_mutation'],
            'prefix found again in the table name' => ["CREATE TABLE IF NOT EXISTS `pe_cart_rule_type_lang` (\n  `id_lang` INT\n)", 'pe_cart_rule_type_lang'],
            'prefix found again in the table name, without backticks' => ["CREATE TABLE IF NOT EXISTS pe_cart_rule_type_lang (\n  id_lang INT\n)", 'pe_cart_rule_type_lang'],
        ];
    }
}
