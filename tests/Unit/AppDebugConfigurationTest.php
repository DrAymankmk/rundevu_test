<?php

namespace Tests\Unit;

use PHPUnit\Framework\TestCase;

class AppDebugConfigurationTest extends TestCase
{
    public function test_debug_output_is_disabled_outside_local_and_testing(): void
    {
        $originalServer = $_SERVER;
        $originalEnv = $_ENV;

        try {
            $_SERVER['APP_DEBUG'] = $_ENV['APP_DEBUG'] = 'true';
            foreach (['production' => false, 'staging' => false, 'local' => true, 'testing' => true] as $environment => $expected) {
                $_SERVER['APP_ENV'] = $_ENV['APP_ENV'] = $environment;
                $configuration = require __DIR__.'/../../config/app.php';
                $this->assertSame($expected, $configuration['debug'], $environment);
            }
            $_SERVER['APP_ENV'] = $_ENV['APP_ENV'] = 'local';
            $_SERVER['APP_DEBUG'] = $_ENV['APP_DEBUG'] = 'false';
            $configuration = require __DIR__.'/../../config/app.php';
            $this->assertFalse($configuration['debug']);
        } finally {
            $_SERVER = $originalServer;
            $_ENV = $originalEnv;
        }
    }
}
