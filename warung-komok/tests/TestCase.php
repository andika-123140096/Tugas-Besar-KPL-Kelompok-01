<?php

namespace Tests;

use Illuminate\Foundation\Application;
use Illuminate\Foundation\Testing\TestCase as BaseTestCase;
use LogicException;

abstract class TestCase extends BaseTestCase
{
    public function createApplication(): Application
    {
        $app = parent::createApplication();
        $database = getenv('MYSQL_TEST_DATABASE');

        $app['config']->set([
            'cache.default' => 'array',
            'session.driver' => 'array',
            'queue.default' => 'sync',
            'mail.default' => 'array',
        ]);

        if ($database === false || $database === '') {
            $app['config']->set([
                'database.default' => 'sqlite',
                'database.connections.sqlite.database' => ':memory:',
                'database.connections.sqlite.url' => null,
            ]);
        } else {
            if (! preg_match('/^[a-zA-Z0-9_]+_test$/', $database)) {
                throw new LogicException('MYSQL_TEST_DATABASE harus berupa database khusus dengan akhiran _test.');
            }

            $app['config']->set([
                'database.default' => 'mysql',
                'database.connections.mysql.database' => $database,
                'database.connections.mysql.url' => null,
            ]);
        }

        return $app;
    }
}
