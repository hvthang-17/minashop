<?php

namespace Tests;

use Illuminate\Foundation\Testing\TestCase as BaseTestCase;

abstract class TestCase extends BaseTestCase
{
    public function createApplication()
    {
        $app = parent::createApplication();

        // RefreshDatabase must never operate on a cached development or production connection.
        if (! $app->environment('testing') || $app['config']['database.default'] !== 'sqlite'
            || $app['config']['database.connections.sqlite.database'] !== ':memory:'
            || $app['config']['database.connections.sqlite.url']) {
            throw new \LogicException('Tests require an isolated SQLite :memory: connection. Check the config cache.');
        }

        $app['config']->set([
            'cart.tax' => 21,
            'cart.shipping_fee' => 0,
            'cart.free_shipping_from' => 0,
        ]);

        return $app;
    }
}
