<?php

namespace Tests;

use Illuminate\Foundation\Testing\TestCase as BaseTestCase;

abstract class TestCase extends BaseTestCase
{
    public function createApplication()
    {
        $app = parent::createApplication();

        // Ihinto agad kung totoong database ang naka-configure bago patakbuhin ng RefreshDatabase ang migrations.
        if (! $app->environment('testing')
            || $app['config']->get('database.default') !== 'sqlite'
            || $app['config']->get('database.connections.sqlite.database') !== ':memory:'
            || $app['config']->get('database.connections.sqlite.url')) {
            throw new \LogicException('Tests require the testing environment and SQLite :memory:. Clear the config cache and use phpunit.xml before retrying.');
        }

        return $app;
    }
}
