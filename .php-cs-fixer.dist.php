<?php

$config = new PrestaShop\CodingStandards\CsFixer\Config();

$config
    ->setUsingCache(true)
    ->getFinder()
    ->in(__DIR__)
    ->exclude('vendor')
    ->exclude('node_modules')
    ->exclude('storybook/var/cache')
    ->exclude('tests/fixtures/checksum-compare')
    // The mock must match the legacy ConfigurationTest method names.
    ->notPath('tests/fixtures/upgrade-self-check/image-directory-checks.php');

return $config;
