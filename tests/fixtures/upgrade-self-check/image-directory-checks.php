<?php

/**
 * For the full copyright and license information, please view the
 * LICENSE.md file that was distributed with this source code.
 */

// Legacy core doubles loaded only in the isolated prerequisites test.
class ConfigurationTest
{
    public static $unwritableDirectory;
    public static $directoryChecks = [];

    public static function getDefaultTests(): array
    {
        return ['img_dir' => 'img'];
    }

    public static function test_img_dir(string $directory): bool
    {
        return self::test_dir($directory, true);
    }

    public static function test_dir(string $directory, bool $recursive = false): bool
    {
        self::$directoryChecks[] = [$directory, $recursive];

        return $directory !== self::$unwritableDirectory;
    }
}

class Tools
{
    public static $directories = [];

    public static function getDirectories(string $directory): array
    {
        return self::$directories[$directory] ?? [];
    }
}
