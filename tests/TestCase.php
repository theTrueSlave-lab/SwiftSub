<?php

namespace Tests;

use Illuminate\Foundation\Testing\TestCase as BaseTestCase;

abstract class TestCase extends BaseTestCase
{
    protected function setUp(): void
    {
        self::ensureWritableRuntimeDirectories();

        parent::setUp();
    }

    /**
     * A fresh clone has no runtime directories, and Laravel then fails with
     * "Please provide a valid cache path". Create everything the framework
     * writes to before the application boots.
     */
    private static function ensureWritableRuntimeDirectories(): void
    {
        $base = dirname(__DIR__);

        foreach ([
            'storage/framework/cache/data',
            'storage/framework/sessions',
            'storage/framework/testing',
            'storage/framework/views',
            'storage/logs',
            'bootstrap/cache',
        ] as $relative) {
            $path = $base.'/'.$relative;
            if (! is_dir($path)) {
                mkdir($path, 0775, true);
            }
        }
    }
}
